<?php

namespace Tests\Feature;

use App\Models\IntegrationSetting;
use App\Models\PlanEntitlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlatform();
        PlanEntitlement::where('feature_key', 'assistant.daily')->update(['enabled' => true, 'limit_value' => 5]);
    }

    public function test_unavailable_when_not_configured(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/assistant', ['question' => 'How do transfers work?'])->assertStatus(503)->assertJsonPath('code', 'integration_unavailable');
        $this->actingAs(User::factory()->create())->get('/app/assistant')->assertOk()->assertSee('not available yet');
    }

    public function test_answer_is_grounded_and_pii_is_scrubbed(): void
    {
        config(['services.ai.base_url' => 'https://ai.example.test/v1', 'services.ai.api_key' => 'k', 'services.ai.model' => 'm']);
        IntegrationSetting::updateOrCreate(['key' => 'ai'], ['enabled' => true]);
        Http::fake(['ai.example.test/*' => Http::response(['choices' => [['message' => ['content' => 'You earn 2 points per ₹150 [1]. <script>x</script>']]]])]);

        $user = User::factory()->create();
        $p = $this->productWithRule();
        $user->cards()->create(['card_product_id' => $p->id]);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/assistant', ['question' => 'Email me at me@example.com or 9876543210, what does my card earn?'])->assertOk();
        $res->assertJsonPath('data.status', 'answered');
        $this->assertStringNotContainsString('<script>', $res->json('data.answer'));
        $this->assertNotEmpty($res->json('data.sources'));

        Http::assertSent(function (Request $r) use ($user) {
            $body = json_encode($r->data());

            return ! str_contains($body, 'me@example.com') && ! str_contains($body, '9876543210') && ! str_contains($body, $user->email) && str_contains($body, '[email]');
        });
        $this->assertDatabaseHas('assistant_usage', ['user_id' => $user->id, 'status' => 'answered']);
        $this->assertDatabaseMissing('assistant_usage', ['question_chars' => 0]);
    }

    public function test_sensitive_questions_are_refused_without_calling_provider(): void
    {
        config(['services.ai.base_url' => 'https://ai.example.test/v1', 'services.ai.api_key' => 'k', 'services.ai.model' => 'm']);
        IntegrationSetting::updateOrCreate(['key' => 'ai'], ['enabled' => true]);
        Http::fake();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/assistant', ['question' => 'My card 4111 1111 1111 1111 cvv 123, is it good?'])->assertOk()->assertJsonPath('data.status', 'refused');
        Http::assertNothingSent();
    }
}
