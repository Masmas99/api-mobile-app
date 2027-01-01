<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_guests_cannot_manage_ads_but_can_view_active_ads(): void
    {
        $ad = Ad::factory()->create();

        $this->getJson('/api/ads')->assertUnauthorized();
        $this->postJson('/api/ads', [])->assertUnauthorized();
        $this->getJson('/api/ads/active')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.image', asset('storage/'.$ad->image));
    }

    public function test_regular_user_cannot_manage_ads(): void
    {
        $ad = Ad::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/ads')->assertForbidden();
        $this->postJson('/api/ads', [])->assertForbidden();
        $this->getJson("/api/ads/{$ad->id}")->assertForbidden();
        $this->patchJson("/api/ads/{$ad->id}", ['title' => 'Blocked'])->assertForbidden();
        $this->deleteJson("/api/ads/{$ad->id}")->assertForbidden();

        $this->assertDatabaseHas('ads', ['id' => $ad->id, 'title' => $ad->title]);
    }

    public function test_active_ads_endpoint_only_returns_active_ads_ordered_by_id(): void
    {
        $first = Ad::factory()->create(['title' => 'Pertama']);
        Ad::factory()->inactive()->create(['title' => 'Nonaktif']);
        $second = Ad::factory()->create(['title' => 'Kedua']);
        Ad::factory()->inactive()->create(['title' => 'Nonaktif Lagi']);

        $this->getJson('/api/ads/active')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'category',
                    'title',
                    'summary',
                    'image',
                    'link',
                    'is_active',
                    'date',
                ]],
            ]);
    }

    public function test_ad_date_label_matches_mobile_carousel_format(): void
    {
        $today = Ad::factory()->create();
        $other = Ad::factory()->create();
        $other->forceFill(['created_at' => '2027-12-31 10:00:00'])->save();

        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->getJson("/api/ads/{$today->id}")
            ->assertOk()
            ->assertJsonPath('data.date', 'Hari ini');

        $this->getJson("/api/ads/{$other->id}")
            ->assertOk()
            ->assertJsonPath('data.date', '31 Des 2027');
    }

    public function test_superadmin_can_list_ads_with_filters(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        Ad::factory()->create(['title' => 'Promo Tahun Baru', 'category' => 'Promo']);
        Ad::factory()->inactive()->create(['title' => 'Promo Lama', 'category' => 'Promo']);
        Ad::factory()->create(['title' => 'Info Server', 'category' => 'Info Terbaru']);

        $this->getJson('/api/ads')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'category', 'title', 'summary', 'image', 'is_active', 'date']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);

        $this->getJson('/api/ads?search=Promo')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/ads?search=Promo&is_active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Promo Tahun Baru');

        $this->getJson('/api/ads?is_active=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Promo Lama');
    }

    public function test_superadmin_can_create_an_ad_with_uploaded_image(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->post('/api/ads', [
            'category' => 'Promo',
            'title' => 'Diskon Akhir Tahun',
            'summary' => 'Diskon hingga 50% untuk semua layanan.',
            'image' => UploadedFile::fake()->image('banner.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.category', 'Promo')
            ->assertJsonPath('data.title', 'Diskon Akhir Tahun')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.link', null);

        $ad = Ad::query()->firstOrFail();

        $this->assertStringStartsWith('ads/', $ad->image);
        Storage::disk('public')->assertExists($ad->image);
    }

    public function test_superadmin_can_create_an_ad_with_link_and_inactive_status(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->post('/api/ads', [
            'category' => 'Promo',
            'title' => 'Promo Nonaktif',
            'summary' => 'Belum ditayangkan.',
            'image' => UploadedFile::fake()->image('banner.png'),
            'link' => 'https://example.com/promo',
            'is_active' => 'false',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.link', 'https://example.com/promo');
    }

    public function test_create_ad_validates_input_and_image_file(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());

        $this->post('/api/ads', [
            'category' => '',
            'title' => '',
            'summary' => '',
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            'link' => 'not-a-url',
            'is_active' => 'maybe',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'category',
                'title',
                'summary',
                'image',
                'link',
                'is_active',
            ]);

        $this->post('/api/ads', [
            'category' => 'Promo',
            'title' => 'Tanpa Gambar',
            'summary' => 'Ringkasan.',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_superadmin_can_view_and_update_an_ad_without_replacing_image(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $ad = Ad::factory()->create(['image' => 'ads/original.jpg']);

        $this->getJson("/api/ads/{$ad->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ad->id)
            ->assertJsonPath('data.image', asset('storage/ads/original.jpg'));

        $this->patchJson("/api/ads/{$ad->id}", [
            'title' => 'Judul Baru',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Judul Baru')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.image', asset('storage/ads/original.jpg'));

        $ad->refresh();
        $this->assertSame('Judul Baru', $ad->title);
        $this->assertFalse($ad->is_active);
        $this->assertSame('ads/original.jpg', $ad->image);
    }

    public function test_superadmin_can_replace_ad_image_and_old_file_is_deleted(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $ad = Ad::factory()->create(['image' => 'ads/old.jpg']);
        Storage::disk('public')->put('ads/old.jpg', 'old-image');

        $this->post("/api/ads/{$ad->id}", [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->image('new.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.image', asset('storage/'.$ad->refresh()->image));

        $this->assertNotSame('ads/old.jpg', $ad->image);
        Storage::disk('public')->assertMissing('ads/old.jpg');
        Storage::disk('public')->assertExists($ad->image);
    }

    public function test_update_ad_validates_replacement_image(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $ad = Ad::factory()->create(['image' => 'ads/original.jpg']);

        $this->post("/api/ads/{$ad->id}", [
            '_method' => 'PATCH',
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertSame('ads/original.jpg', $ad->refresh()->image);
    }

    public function test_superadmin_can_delete_an_ad_and_its_image(): void
    {
        Sanctum::actingAs(User::factory()->superadmin()->create());
        $ad = Ad::factory()->create(['image' => 'ads/to-delete.jpg']);
        Storage::disk('public')->put('ads/to-delete.jpg', 'image');

        $this->deleteJson("/api/ads/{$ad->id}")->assertNoContent();

        $this->assertDatabaseMissing('ads', ['id' => $ad->id]);
        Storage::disk('public')->assertMissing('ads/to-delete.jpg');
        $this->getJson("/api/ads/{$ad->id}")->assertNotFound();
    }
}
