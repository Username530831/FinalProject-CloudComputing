<?php

namespace Tests\Feature;

use App\Models\LinkClick;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ShortLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok_with_connected_database(): void
    {
        $response = $this->getJson('/health');

        $response->assertOk()
            ->assertJson([
                'status' => 'ok',
                'service' => 'pendekin',
                'database' => 'connected',
                'cache_driver' => 'array',
                'cache' => 'ok',
            ]);
    }

    public function test_can_create_short_link_with_random_code_and_redirect_302(): void
    {
        $storeResponse = $this->post('/short-links', [
            'original_url' => 'https://example.com/produk-umkm',
            'custom_alias' => '',
        ]);

        $storeResponse->assertRedirect(route('short-links.index'))
            ->assertSessionHas('created_link');

        $shortLink = ShortLink::firstOrFail();
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{6}$/', $shortLink->code);

        $redirectResponse = $this->get("/{$shortLink->code}");
        $redirectResponse->assertStatus(302)
            ->assertRedirect('https://example.com/produk-umkm');

        $this->assertDatabaseCount('link_clicks', 1);
        $this->assertSame(1, $shortLink->clicks()->count());

        $cached = Cache::get("shortlink:{$shortLink->code}");
        $this->assertIsArray($cached);
        $this->assertSame('https://example.com/produk-umkm', $cached['original_url']);
        $this->assertTrue($cached['is_active']);
    }

    public function test_can_create_short_link_with_custom_alias(): void
    {
        $response = $this->post('/short-links', [
            'original_url' => 'https://example.com/katalog-spesial',
            'custom_alias' => 'promo-umkm-2026',
        ]);

        $response->assertRedirect(route('short-links.index'));

        $this->assertDatabaseHas('short_links', [
            'code' => 'promo-umkm-2026',
            'original_url' => 'https://example.com/katalog-spesial',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('promo-umkm-2026');
    }

    public function test_rejects_invalid_url_scheme_and_invalid_or_duplicate_alias(): void
    {
        ShortLink::create([
            'code' => 'promo-kembar',
            'original_url' => 'https://example.com/awal',
            'is_active' => true,
        ]);

        $this->post('/short-links', [
            'original_url' => 'ftp://contoh.com/katalog',
        ])->assertSessionHasErrors('original_url');

        $this->post('/short-links', [
            'original_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('original_url');

        $this->post('/short-links', [
            'original_url' => 'https://example.com/valid',
            'custom_alias' => 'promo baru!',
        ])->assertSessionHasErrors('custom_alias');

        $this->post('/short-links', [
            'original_url' => 'https://example.com/valid',
            'custom_alias' => 'health',
        ])->assertSessionHasErrors('custom_alias');

        $this->post('/short-links', [
            'original_url' => 'https://example.com/duplikat',
            'custom_alias' => 'promo-kembar',
        ])->assertSessionHasErrors('custom_alias');

        $this->assertDatabaseCount('short_links', 1);
    }

    public function test_inactive_short_link_returns_410_and_clears_cache(): void
    {
        $shortLink = ShortLink::create([
            'code' => 'promo-aktif',
            'original_url' => 'https://example.com/promo',
            'is_active' => true,
        ]);

        $this->get('/promo-aktif')->assertStatus(302);
        $this->assertTrue(Cache::has('shortlink:promo-aktif'));

        $this->patch(route('short-links.deactivate', $shortLink))
            ->assertRedirect(route('short-links.index'));

        $this->assertFalse($shortLink->fresh()->is_active);
        $this->assertFalse(Cache::has('shortlink:promo-aktif'));

        $this->get('/promo-aktif')
            ->assertStatus(410)
            ->assertSee('Link ini sudah dinonaktifkan.');

        $this->assertFalse(Cache::has('shortlink:promo-aktif'));
        $this->assertSame(1, $shortLink->clicks()->count());
    }

    public function test_expired_short_link_returns_410_and_clears_cache(): void
    {
        $shortLink = ShortLink::create([
            'code' => 'promo-lewat',
            'original_url' => 'https://example.com/lewat',
            'is_active' => true,
            'expires_at' => now()->subMinute(),
        ]);

        $this->get('/promo-lewat')
            ->assertStatus(410)
            ->assertSee('Link ini sudah kedaluwarsa.');

        $this->assertFalse(Cache::has('shortlink:promo-lewat'));
        $this->assertSame(0, $shortLink->clicks()->count());
    }

    public function test_delete_short_link_removes_record_and_clears_cache(): void
    {
        $shortLink = ShortLink::create([
            'code' => 'link-hapus',
            'original_url' => 'https://example.com/hapus',
            'is_active' => true,
        ]);

        $this->get('/link-hapus')->assertStatus(302);
        $this->assertTrue(Cache::has('shortlink:link-hapus'));

        $this->delete(route('short-links.destroy', $shortLink))
            ->assertRedirect(route('short-links.index'));

        $this->assertDatabaseMissing('short_links', ['id' => $shortLink->id]);
        $this->assertDatabaseMissing('link_clicks', ['short_link_id' => $shortLink->id]);
        $this->assertFalse(Cache::has('shortlink:link-hapus'));

        $this->get('/link-hapus')->assertNotFound();
    }

    public function test_unknown_short_link_returns_404(): void
    {
        $this->get('/tidak-ada-999')->assertNotFound();
    }

    public function test_index_displays_daily_click_statistics(): void
    {
        $shortLink = ShortLink::create([
            'code' => 'stat-uji',
            'original_url' => 'https://example.com/statistik',
            'is_active' => true,
        ]);

        $today = now();
        $yesterday = now()->subDay();

        LinkClick::create(['short_link_id' => $shortLink->id, 'clicked_at' => $today]);
        LinkClick::create(['short_link_id' => $shortLink->id, 'clicked_at' => $today]);
        LinkClick::create(['short_link_id' => $shortLink->id, 'clicked_at' => $yesterday]);

        $this->get('/')
            ->assertOk()
            ->assertSee($today->format('Y-m-d'))
            ->assertSee($yesterday->format('Y-m-d'))
            ->assertSee('/stat-uji: 2')
            ->assertSee('/stat-uji: 1');
    }

    public function test_seeder_is_idempotent_and_provides_smoke_and_410_fixtures(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('short_links', 3);

        $umkm = ShortLink::where('code', 'umkm01')->firstOrFail();
        $this->assertSame(1, $umkm->clicks()->count());

        $this->get('/umkm01')
            ->assertStatus(302)
            ->assertRedirect('https://example.com/katalog-umkm');

        $this->get('/promo-off')->assertStatus(410);
        $this->get('/promo-expired')->assertStatus(410);
    }
}