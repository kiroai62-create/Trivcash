<?php

namespace App\Services\Assistant;

use App\Integrations\Ai\AiProvider;
use App\Integrations\IntegrationRegistry;
use App\Integrations\IntegrationUnavailable;
use App\Models\AssistantUsage;
use App\Models\CardProduct;
use App\Models\Faq;
use App\Models\RewardProgramme;
use App\Models\TransferRule;
use App\Models\User;
use App\Services\Security\SensitiveDataDetector;
use Illuminate\Support\Str;

/**
 * Retrieval-grounded rewards assistant.
 *
 *  - Only catalogue data (published rules, programmes, transfer rules, FAQs) is sent
 *    to the provider. Balances, names, emails and other personal data are not.
 *  - Citations are built server-side from the retrieved records, not from model output.
 *  - Prompt and answer text are not stored; only usage metadata is logged.
 */
class AssistantService
{
    public const MAX_QUESTION_CHARS = 800;

    public function __construct(
        private readonly IntegrationRegistry $integrations,
        private readonly AiProvider $provider,
    ) {}

    public function available(): bool
    {
        return $this->integrations->isAvailable('ai');
    }

    /** @return array{status:string, answer:?string, sources:list<array{label:string,url:?string,verified_at:?string}>, notice:string} */
    public function ask(User $user, string $question): array
    {
        $notice = 'Answers use TrivCash\'s verified card data where available and can still be wrong. Check the linked sources before acting.';
        $question = trim($question);

        if ($problems = SensitiveDataDetector::problems($question)) {
            $this->logUsage($user, 'refused', mb_strlen($question), null);

            return ['status' => 'refused', 'answer' => implode(' ', $problems), 'sources' => [], 'notice' => $notice];
        }
        if (! $this->available()) {
            throw new IntegrationUnavailable('ai', 'The assistant is not available yet.');
        }

        $clean = $this->scrub($question);
        [$context, $sources] = $this->retrieve($user, $clean);

        $system = <<<'TXT'
You are the TrivCash rewards assistant for credit card users in India.
Rules you must follow:
1. Use ONLY the facts in the CONTEXT section. If the answer is not in the context, say you do not have verified information and suggest checking the issuer's official terms.
2. Never invent reward rates, offers, fees, eligibility, transfer ratios, award availability or account balances.
3. Refer to sources by their number in square brackets, e.g. [1].
4. Do not give personalised credit, lending or investment advice. Do not encourage spending or applying for credit to earn rewards.
5. Never ask for card numbers, CVV, OTP, PIN or passwords.
6. Answer in plain English in under 200 words. No HTML.
TXT;

        $messages = [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => "CONTEXT:\n".($context ?: '(no matching verified records)')."\n\nQUESTION:\n".$clean],
        ];

        $started = microtime(true);
        try {
            $answer = $this->provider->complete($messages);
        } catch (IntegrationUnavailable $e) {
            $this->logUsage($user, 'error', mb_strlen($question), (int) ((microtime(true) - $started) * 1000));
            throw $e;
        }
        $this->logUsage($user, 'answered', mb_strlen($question), (int) ((microtime(true) - $started) * 1000));

        return [
            'status' => $context === '' ? 'answered_without_sources' : 'answered',
            'answer' => $this->sanitiseAnswer($answer),
            'sources' => $sources,
            'notice' => $context === '' ? 'No verified TrivCash records matched this question, so treat the answer as general information only.' : $notice,
        ];
    }

    /** Remove contact details and card-like numbers before anything leaves the server. */
    public function scrub(string $text): string
    {
        $text = SensitiveDataDetector::mask($text);
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $text);
        $text = preg_replace('/(?<!\d)(?:\+?91[\s-]?)?[6-9]\d{9}(?!\d)/', '[phone]', $text);

        return mb_substr($text, 0, self::MAX_QUESTION_CHARS);
    }

    private function sanitiseAnswer(string $answer): string
    {
        $answer = strip_tags($answer);
        $answer = SensitiveDataDetector::mask($answer);

        return Str::limit(trim($answer), 2500);
    }

    /** @return array{0:string, 1:list<array{label:string,url:?string,verified_at:?string}>} */
    private function retrieve(User $user, string $question): array
    {
        $terms = collect(preg_split('/[^\p{L}\p{N}]+/u', Str::lower($question)))
            ->filter(fn ($t) => mb_strlen($t) >= 3)->unique()->take(12)->values();

        $sources = [];
        $chunks = [];
        $add = function (string $label, string $text, ?string $url, $verifiedAt) use (&$sources, &$chunks) {
            if (count($sources) >= 8) {
                return;
            }
            $n = count($sources) + 1;
            $sources[] = ['label' => $label, 'url' => $url, 'verified_at' => $verifiedAt?->toDateString()];
            $chunks[] = "[{$n}] {$label}".($verifiedAt ? ' (verified '.$verifiedAt->toDateString().')' : '').": {$text}";
        };

        // The user's own card products are used only to choose which catalogue records to include.
        $userProductIds = $user->cards()->pluck('card_product_id');
        $products = CardProduct::published()
            ->with(['issuer', 'programme', 'rules.publishedVersion.category', 'rules.publishedVersion.merchant'])
            ->where(function ($q) use ($terms, $userProductIds) {
                $q->whereIn('id', $userProductIds);
                foreach ($terms as $t) {
                    $q->orWhere('name', 'like', '%'.addcslashes($t, '%_').'%');
                }
            })->limit(5)->get();

        foreach ($products as $p) {
            $lines = [];
            foreach ($p->rules as $rule) {
                $v = $rule->publishedVersion;
                if (! $v || $v->isTooStale()) {
                    continue;
                }
                $scope = $v->category?->name ?? $v->merchant?->name ?? 'all eligible spends';
                $lines[] = "{$rule->name}: {$v->describe()} on {$scope}".($v->cap_points ? ", capped at {$v->cap_points} points per ".str_replace('_', ' ', $v->cap_period) : '');
            }
            $fees = 'annual fee '.($p->annual_fee_paise === null ? 'unknown' : '₹'.number_format($p->annual_fee_paise / 100));
            $add("{$p->issuer->name} {$p->name}", implode('; ', $lines ?: ['no verified reward rules']).'; '.$fees, $p->official_url, $p->last_verified_at);
        }

        $programmes = RewardProgramme::where('is_active', true)->where(function ($q) use ($terms) {
            foreach ($terms as $t) {
                $q->orWhere('name', 'like', '%'.addcslashes($t, '%_').'%');
            }
        })->limit(3)->get();
        foreach ($programmes as $prog) {
            $routes = TransferRule::active()->with('toProgramme')->where('from_programme_id', $prog->id)->limit(5)->get()
                ->map(fn ($t) => "to {$t->toProgramme->name} at {$t->ratio_from}:{$t->ratio_to}".($t->fee_paise !== null ? ', fee ₹'.number_format($t->fee_paise / 100, 2) : ', fee unknown'))
                ->implode('; ');
            $add($prog->name, ($prog->expiry_policy ?: 'expiry policy not recorded').($routes ? '. Transfers: '.$routes : ''), $prog->website_url, $prog->value_verified_at);
        }

        $faqs = Faq::where('is_published', true)->where(function ($q) use ($terms) {
            foreach ($terms as $t) {
                $q->orWhere('question', 'like', '%'.addcslashes($t, '%_').'%');
            }
        })->limit(3)->get();
        foreach ($faqs as $faq) {
            $add('TrivCash help: '.$faq->question, Str::limit(strip_tags($faq->answer), 600), route('faq'), null);
        }

        return [implode("\n", $chunks), $sources];
    }

    private function logUsage(User $user, string $status, int $chars, ?int $latency): void
    {
        $usage = new AssistantUsage(['provider' => $this->provider->key(), 'status' => $status, 'question_chars' => $chars, 'latency_ms' => $latency]);
        $usage->user_id = $user->id;
        $usage->save();
    }
}
