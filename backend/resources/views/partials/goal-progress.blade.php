@php use App\Domain\Support\Money; @endphp
<div>
    <div class="flex items-end justify-between gap-3"><p class="text-2xl font-semibold tabular-nums">{{ $progress['progress_percent'] }}%</p><p class="text-sm text-muted">{{ Money::formatPoints($progress['available_points']) }} / {{ Money::formatPoints($progress['target_points']) }} {{ $progress['target_programme'] }} points</p></div>
    <x-ui.progress :value="$progress['progress_percent']" :label="'Goal progress'" />
    <p class="mt-2 text-sm">{{ $progress['reached'] ? 'You have enough points on paper. Confirm award availability before transferring.' : Money::formatPoints($progress['missing_points']).' points to go.' }}</p>
</div>
