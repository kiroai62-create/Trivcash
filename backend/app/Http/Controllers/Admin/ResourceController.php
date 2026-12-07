<?php

namespace App\Http\Controllers\Admin;

use App\Admin\ResourceRegistry;
use App\Domain\Support\Money;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\SourceVerification;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Generic CRUD for catalogue and content resources defined in ResourceRegistry.
 * The registry's field list is the mass-assignment whitelist; nothing else from
 * the request is written.
 */
class ResourceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    private function resource(Request $request, string $key, bool $manage): array
    {
        $r = ResourceRegistry::get($key);
        $perm = $manage ? $r['manage'] : $r['view'];
        abort_unless($request->user('admin')->hasPermission($perm), 403);

        return $r;
    }

    public function index(Request $request, string $resource): View
    {
        $r = $this->resource($request, $resource, false);
        $query = $r['model']::query()->with($r['with'] ?? []);
        if ($term = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($r, $term) {
                foreach ($r['search'] ?? [] as $col) {
                    $q->orWhere($col, 'like', '%'.addcslashes(mb_substr($term, 0, 80), '%_').'%');
                }
            });
        }
        $order = $r['order'] ?? 'id';
        $query->orderBy(ltrim($order, '-'), str_starts_with($order, '-') ? 'desc' : 'asc');

        return view('admin.resources.index', [
            'r' => $r,
            'items' => $query->paginate(30)->withQueryString(),
            'canManage' => $request->user('admin')->hasPermission($r['manage']),
        ]);
    }

    public function create(Request $request, string $resource): View
    {
        $r = $this->resource($request, $resource, true);

        return view('admin.resources.form', ['r' => $r, 'item' => new $r['model'], 'options' => $this->options($r)]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $r = $this->resource($request, $resource, true);
        $item = new $r['model'];
        $this->save($request, $r, $item);
        $this->audit->log('admin.'.$resource.'.created', $item, ['fields' => array_keys($r['fields'])]);

        return redirect()->route('admin.resources.index', $resource)->with('success', ucfirst($r['singular']).' created.');
    }

    public function edit(Request $request, string $resource, int $id): View
    {
        $r = $this->resource($request, $resource, true);
        $item = $r['model']::findOrFail($id);

        return view('admin.resources.form', ['r' => $r, 'item' => $item, 'options' => $this->options($r)]);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->resource($request, $resource, true);
        $item = $r['model']::findOrFail($id);
        $before = $item->getAttributes();
        $this->save($request, $r, $item);
        $changed = array_keys(array_diff_assoc(array_map('strval', array_filter($item->getAttributes(), 'is_scalar')), array_map('strval', array_filter($before, 'is_scalar'))));
        $this->audit->log('admin.'.$resource.'.updated', $item, ['changed' => array_values(array_diff($changed, ['updated_at']))]);

        return redirect()->route('admin.resources.index', $resource)->with('success', ucfirst($r['singular']).' saved.');
    }

    public function destroy(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->resource($request, $resource, true);
        $item = $r['model']::findOrFail($id);
        try {
            $item->delete();
        } catch (QueryException) {
            return back()->with('error', 'This '.$r['singular'].' is in use and cannot be deleted. Disable or archive it instead.');
        }
        $this->audit->log('admin.'.$resource.'.deleted', $item, []);
        $this->forgetCache($r, $item);

        return redirect()->route('admin.resources.index', $resource)->with('success', ucfirst($r['singular']).' deleted.');
    }

    /** Record that someone re-checked the official source today. */
    public function verify(Request $request, string $resource, int $id): RedirectResponse
    {
        $r = $this->resource($request, $resource, true);
        abort_unless(isset($r['verifiable']), 404);
        $data = $request->validate(['outcome' => ['required', 'in:confirmed,changed,unreachable'], 'notes' => ['nullable', 'string', 'max:1000']]);
        $item = $r['model']::findOrFail($id);

        DB::transaction(function () use ($request, $r, $item, $data) {
            SourceVerification::create([
                'verifiable_type' => $item::class,
                'verifiable_id' => $item->id,
                'source_url' => $item->source_url ?? $item->official_url ?? $item->value_source_url ?? null,
                'outcome' => $data['outcome'],
                'notes' => $data['notes'] ?? null,
                'verified_by_admin_id' => $request->user('admin')->id,
                'verified_at' => now(),
            ]);
            if ($data['outcome'] === 'confirmed') {
                $item->forceFill([$r['verifiable'] => now()])->save();
            }
        });
        $this->audit->log('admin.'.$r['key'].'.verified', $item, $data);

        return back()->with('success', $data['outcome'] === 'confirmed'
            ? 'Marked as verified today.'
            : 'Verification recorded. The verification date was not changed; update the record to match the source.');
    }

    private function save(Request $request, array $r, Model $item): void
    {
        $rules = [];
        foreach ($r['fields'] as $name => $f) {
            $rule = str_replace('{id}', (string) ($item->getKey() ?? 'NULL'), $f['rules'] ?? 'nullable');
            $rules[$name] = match ($f['type']) {
                'money' => ['nullable', 'string', 'max:16'],
                'bps' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'checkbox' => ['nullable', 'boolean'],
                'many', 'tags', 'multi_enum' => ['nullable', 'array'],
                'bool_nullable' => ['nullable', 'in:,0,1'],
                default => $rule,
            };
            if (in_array($f['type'], ['many', 'tags', 'multi_enum'], true)) {
                $rules[$name.'.*'] = $f['type'] === 'many' ? ['integer', 'exists:'.(new $f['model'])->getTable().',id'] : ['in:'.implode(',', array_keys($f['options']))];
            }
            if ($f['type'] === 'money' && str_contains($f['rules'] ?? '', 'required')) {
                $rules[$name][0] = 'required';
            }
        }
        $data = $request->validate($rules);

        $attributes = [];
        $relations = [];
        foreach ($r['fields'] as $name => $f) {
            $value = $data[$name] ?? null;
            switch ($f['type']) {
                case 'money':
                    $paise = ($value === null || $value === '') ? null : Money::parseRupees($value);
                    if ($value !== null && $value !== '' && $paise === null) {
                        throw ValidationException::withMessages([$name => 'Enter an amount in rupees with up to 2 decimals.']);
                    }
                    $attributes[$name] = $paise ?? (in_array($name, ['flat_benefit_paise', 'min_spend_paise'], true) ? 0 : null);
                    break;
                case 'bps':
                    $attributes[$name] = ($value === null || $value === '') ? ($name === 'discount_bps' ? 0 : null) : (int) round(((float) $value) * 100);
                    break;
                case 'checkbox':
                    $attributes[$name] = $request->boolean($name);
                    break;
                case 'bool_nullable':
                    $attributes[$name] = ($value === null || $value === '') ? null : (bool) (int) $value;
                    break;
                case 'number':
                    $attributes[$name] = ($value === null || $value === '') ? (in_array($name, ['minimum_source_points', 'bonus_points', 'trial_days', 'sort'], true) ? 0 : ($name === 'source_multiple' ? 1 : null)) : (int) $value;
                    break;
                case 'multi_enum':
                    $attributes[$name] = $value ? array_values($value) : null;
                    break;
                case 'many':
                case 'tags':
                    $relations[$name] = array_values($value ?? []);
                    break;
                default:
                    $attributes[$name] = $value === '' ? null : $value;
            }
        }

        if (($r['model'] === Plan::class) && ! empty($attributes['is_purchasable'])
            && (empty($attributes['price_paise']) || $attributes['tax_bps'] === null || $attributes['interval'] === 'none')) {
            throw ValidationException::withMessages(['is_purchasable' => 'A plan can only be opened for purchase once it has a price, a GST rate and a billing interval.']);
        }

        DB::transaction(function () use ($item, $attributes, $relations, $r) {
            if ($r['model'] === Plan::class && ! empty($attributes['is_default'])) {
                Plan::where('id', '!=', $item->id ?? 0)->update(['is_default' => false]);
            }
            $item->forceFill($attributes)->save();
            foreach ($relations as $rel => $ids) {
                if ($r['fields'][$rel]['type'] === 'tags') {
                    $item->tags()->delete();
                    foreach ($ids as $tag) {
                        $item->tags()->create(['tag' => $tag]);
                    }
                } else {
                    $item->{$rel}()->sync($ids);
                }
            }
        });
        $this->forgetCache($r, $item);
    }

    private function forgetCache(array $r, Model $item): void
    {
        if (! empty($r['cache_forget'])) {
            Cache::forget(str_replace('{slug}', (string) ($item->slug ?? ''), $r['cache_forget']));
        }
        Cache::forget('sitemap.xml');
    }

    private function options(array $r): array
    {
        $out = [];
        foreach ($r['fields'] as $name => $f) {
            if (in_array($f['type'], ['belongs_to', 'many'], true)) {
                $q = $f['model']::query()->orderBy($f['display']);
                if (isset($f['scope'])) {
                    ($f['scope'])($q);
                }
                $out[$name] = $q->limit(2000)->pluck($f['display'], 'id')->all();
            }
        }

        return $out;
    }

    public static function displayValue(Model $item, string $column): string
    {
        if ($column === 'ratio') {
            return $item->ratio_from.' : '.$item->ratio_to;
        }
        if ($column === 'price') {
            return $item->price_paise === null ? 'Not priced' : Money::format($item->price_paise, false).($item->interval !== 'none' ? ' / '.$item->interval : '');
        }
        $value = data_get($item, $column);

        return match (true) {
            is_bool($value) => $value ? 'Yes' : 'No',
            $value instanceof \DateTimeInterface => $value->format('j M Y'),
            $value === null => '—',
            is_array($value) => implode(', ', Arr::flatten($value)),
            default => (string) $value,
        };
    }
}
