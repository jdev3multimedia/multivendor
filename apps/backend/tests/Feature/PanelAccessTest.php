<?php

namespace Tests\Feature;

use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Users\Models\User;
use App\Domain\Stores\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_platform_admin_can_add_a_marketplace_and_tenant_admin_cannot(): void
    {
        $platform = User::factory()->create(['is_platform_admin' => true]);
        $alpha = $this->marketplace('alpha');
        $owner = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $alpha->id,
            'user_id' => $owner->id,
            'role' => 'tenant_admin',
        ]);

        $this->actingAs($platform)->post('/admin/tenants', [
            'name' => 'Gamma',
            'slug' => 'gamma',
            'host' => 'gamma.test',
        ])->assertRedirect('/admin/tenants');

        $this->assertDatabaseHas('tenants', ['slug' => 'gamma']);

        $this->actingAs($owner)->get('/admin/tenants')->assertForbidden();
        $this->actingAs($owner)->post('/admin/tenants', [
            'name' => 'Delta',
            'slug' => 'delta',
            'host' => 'delta.test',
        ])->assertForbidden();
    }

    public function test_tenant_admin_store_list_stays_inside_their_marketplace(): void
    {
        $alpha = $this->marketplace('alpha');
        $beta = $this->marketplace('beta');
        Vendor::query()->create(['tenant_id' => $alpha->id, 'name' => 'Alpha Store', 'slug' => 'alpha-store', 'status' => 'active']);
        Vendor::query()->create(['tenant_id' => $beta->id, 'name' => 'Beta Store', 'slug' => 'beta-store', 'status' => 'active']);

        $owner = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $alpha->id,
            'user_id' => $owner->id,
            'role' => 'tenant_admin',
        ]);

        $this->actingAs($owner)->withSession(['acting_module_id' => 1])->get('/admin/stores')
            ->assertOk()
            ->assertSee('Alpha Store')
            ->assertDontSee('Beta Store');
    }

    public function test_vendor_sees_their_store_and_cannot_open_admin(): void
    {
        $alpha = $this->marketplace('alpha');
        $store = Vendor::query()->create([
            'tenant_id' => $alpha->id,
            'name' => 'Fresh Basket',
            'slug' => 'fresh-basket',
            'status' => 'active',
        ]);
        $seller = User::factory()->create();
        TenantMembership::query()->create([
            'tenant_id' => $alpha->id,
            'user_id' => $seller->id,
            'role' => 'vendor',
            'vendor_id' => $store->id,
        ]);

        $this->actingAs($seller)->get('/vendor/store')->assertOk()->assertSee('Fresh Basket');
        $this->actingAs($seller)->get('/admin')->assertForbidden();
    }

    public function test_login_sends_each_actor_to_their_panel(): void
    {
        $seller = User::factory()->create(['email' => 'seller@alpha.test']);
        $alpha = $this->marketplace('alpha');
        $store = Vendor::query()->create([
            'tenant_id' => $alpha->id,
            'name' => 'Fresh Basket',
            'slug' => 'fresh-basket',
            'status' => 'active',
        ]);
        TenantMembership::query()->create([
            'tenant_id' => $alpha->id,
            'user_id' => $seller->id,
            'role' => 'vendor',
            'vendor_id' => $store->id,
        ]);

        $this->post('/login', [
            'email' => 'seller@alpha.test',
            'password' => 'password',
        ])->assertRedirect('/vendor');
    }

    private function marketplace(string $slug): Tenant
    {
        $tenant = Tenant::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'status' => 'active',
        ]);
        TenantDomain::query()->create([
            'tenant_id' => $tenant->id,
            'host' => $slug.'.test',
            'type' => 'subdomain',
            'status' => 'active',
        ]);

        return $tenant;
    }

    public function test_signed_in_user_updates_their_own_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Platform Admin',
            'email' => 'platform@vendora.test',
            'is_platform_admin' => true,
        ]);

        $this->actingAs($user)->get('/admin/profile')
            ->assertOk()
            ->assertSee('Basic information')
            ->assertSee('Update your password to keep your account secure.')
            ->assertSee('Profile')
            ->assertSee('Joined');

        $this->actingAs($user)->post('/admin/profile', [
            'section' => 'details',
            'first_name' => 'Ada',
            'last_name' => 'Admin',
            'email' => 'ada@vendora.test',
            'country' => 'IN',
            'phone' => '8683470186',
        ])->assertRedirect('/admin/profile');

        $this->actingAs($user)->post('/admin/profile', [
            'section' => 'password',
            'password' => 'New-password1!',
            'password_confirmation' => 'New-password1!',
        ])->assertRedirect('/admin/profile');

        $user->refresh();
        $this->assertSame('Ada Admin', $user->name);
        $this->assertSame('ada@vendora.test', $user->email);
        $this->assertSame('+918683470186', $user->phone);
        $this->assertTrue(Hash::check('New-password1!', $user->password));

        $this->actingAs($user)->from('/admin/profile')->post('/admin/profile', [
            'section' => 'details',
            'first_name' => '55345353',
            'last_name' => 'Admin',
            'email' => 'ada@vendora.test',
        ])->assertSessionHasErrors('first_name');

        $this->assertSame('Ada Admin', $user->fresh()->name);

        $this->actingAs($user)->from('/admin/profile')->post('/admin/profile', [
            'section' => 'details',
            'first_name' => 'Ada',
            'last_name' => 'Admin',
            'email' => 'ada@vendora.test',
            'phone' => 'call-me',
        ])->assertSessionHasErrors('phone');

        $this->assertSame('+918683470186', $user->fresh()->phone);
    }

    public function test_platform_admin_previews_map_search_responses(): void
    {
        Http::fake([
            'maps.googleapis.com/maps/api/geocode/json*' => Http::response([
                'status' => 'REQUEST_DENIED',
                'error_message' => 'The key AIzaSyTESTKEY1234567890 is not authorized.',
            ], 200),
            'places.googleapis.com/*' => Http::response([
                'places' => [
                    [
                        'displayName' => ['text' => 'Connaught Place'],
                        'formattedAddress' => 'New Delhi, Delhi, India',
                    ],
                ],
            ], 200),
        ]);

        $platform = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($platform)->postJson('/admin/third-party/map-test', [
            'map_key' => '',
        ])->assertStatus(422);

        $response = $this->actingAs($platform)->postJson('/admin/third-party/map-test', [
            'map_key' => 'AIzaSyTESTKEY1234567890',
        ]);

        $response->assertOk();
        $response->assertJsonPath('geocode.ok', false);
        $response->assertJsonPath('geocode.message', 'This key is not allowed to search addresses.');
        $response->assertJsonPath('places.ok', true);
        $this->assertStringContainsString('not authorized', $response->json('geocode.response'));
        $this->assertStringContainsString('key=[key]', $response->json('geocode.request'));
        $this->assertStringNotContainsString('AIzaSyTESTKEY1234567890', $response->getContent());
        $this->assertStringContainsString('Place search works.', $response->json('places.message'));
        $this->assertStringContainsString('Connaught Place', $response->json('places.message'));

        $this->actingAs($platform)->get('/admin/third-party?tab=map')
            ->assertOk()
            ->assertSee('Polygon')
            ->assertSee('Place details')
            ->assertSee('Address search');
    }

    public function test_map_autocomplete_returns_place_suggestions(): void
    {
        Http::fake([
            'places.googleapis.com/v1/places:autocomplete' => Http::response([
                'suggestions' => [
                    ['placePrediction' => ['placeId' => 'ChIJludhiana', 'text' => ['text' => 'Ludhiana, Punjab, India']]],
                ],
            ], 200),
        ]);

        $platform = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($platform)->postJson('/admin/third-party/map-autocomplete', [
            'map_key' => 'AIzaSyTESTKEY1234567890',
            'input' => 'ludhiana',
        ])->assertOk()->assertJsonPath('suggestions.0.label', 'Ludhiana, Punjab, India');
    }

    public function test_last_map_test_is_kept_for_the_next_visit(): void
    {
        $platform = User::factory()->create(['is_platform_admin' => true]);

        $this->actingAs($platform)->postJson('/admin/third-party/map-test-record', [
            'checks' => [
                'map' => ['ok' => true, 'message' => 'The map loaded.', 'request' => 'GET https://maps.googleapis.com/maps/api/js?key=AIzaSyTESTKEY1234567890', 'response' => '{"status":"OK"}'],
                'polygon' => ['ok' => true, 'message' => 'A sample area was drawn on the map.', 'request' => 'Polygon path', 'response' => '{"status":"OK"}'],
                'geocode' => ['ok' => false, 'message' => 'This key is not allowed to search addresses.', 'request' => '', 'response' => '{"status":"REQUEST_DENIED"}'],
                'places' => ['ok' => true, 'message' => 'Place search works.', 'request' => '', 'response' => '{"status":"OK"}'],
            ],
        ])->assertOk()->assertJsonStructure(['tested_at', 'map_loaded_at']);

        $this->actingAs($platform)->get('/admin/third-party?tab=map')
            ->assertOk()
            ->assertSee('Working')
            ->assertSee('Failed')
            ->assertSee('This key is not allowed to search addresses.')
            ->assertSee('data-tested=', false)
            ->assertDontSee('AIzaSyTESTKEY1234567890');
    }
}
