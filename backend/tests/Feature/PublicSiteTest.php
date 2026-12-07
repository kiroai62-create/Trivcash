<?php

namespace Tests\Feature;

use App\Models\CardProductPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return array_map(fn ($p) => [$p], ['/', '/features', '/how-it-works', '/cards', '/cards/compare', '/calculator', '/travel-rewards', '/pricing', '/faq',
            '/about', '/contact', '/privacy', '/terms', '/disclaimer', '/affiliate-disclosure', '/login', '/register', '/forgot-password']);
    }

    /** @dataProvider pages */
    #[DataProvider('pages')]
    public function test_public_pages_render(string $path): void
    {
        $this->seedPlatform();
        $this->get($path)->assertOk()->assertSee('TrivCash');
    }

    public function test_security_headers_are_set(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
    }

    public function test_unknown_page_is_404_and_card_detail_requires_published(): void
    {
        $this->get('/does-not-exist')->assertNotFound();
        $draft = $this->productWithRule([], ['status' => 'draft']);
        $this->get('/cards/'.$draft->slug)->assertNotFound();
        $pub = $this->productWithRule();
        $this->get('/cards/'.$pub->slug)->assertOk()->assertSee($pub->name)->assertSee('Verified');
    }

    public function test_robots_and_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('<urlset', false);
    }

    public function test_public_calculator_compares_published_cards_without_storing(): void
    {
        $this->seedPlatform();
        $p = $this->productWithRule();
        $this->post('/calculator', ['amount' => '10000', 'payment_method' => 'online', 'card_ids' => [$p->id]])
            ->assertOk()->assertSee('₹33.00')->assertSee('How we calculated this');
        $this->assertDatabaseCount('purchase_comparisons', 0);
    }

    public function test_contact_form_rejects_card_numbers_and_honeypot_is_silent(): void
    {
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'My card is 4111 1111 1111 1111 please help'])
            ->assertSessionHasErrors('message');
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'Hello there team', 'website' => 'spam'])
            ->assertSessionHas('success');
        $this->assertDatabaseCount('contact_messages', 0);
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'Hello there team'])->assertSessionHas('success');
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_sponsored_placement_is_labelled_and_does_not_change_order(): void
    {
        $a = $this->productWithRule([], ['name' => 'Alpha Card', 'slug' => 'alpha']);
        $z = $this->productWithRule([], ['name' => 'Zulu Card', 'slug' => 'zulu']);
        CardProductPlacement::create(['card_product_id' => $z->id, 'placement_type' => 'sponsored', 'is_active' => true]);
        $html = $this->get('/cards')->assertOk()->assertSee('Sponsored')->getContent();
        $this->assertLessThan(strpos($html, 'Zulu Card'), strpos($html, 'Alpha Card'));
    }
}
