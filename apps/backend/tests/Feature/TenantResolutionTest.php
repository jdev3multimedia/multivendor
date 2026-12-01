<?php

namespace Tests\Feature;

use App\Domain\Tenants\Models\Tenant;
use App\Domain\Tenants\Models\TenantDomain;
use App\Domain\Tenants\Models\TenantMembership;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_does_not_require_a_tenant_host(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'database' => 'ok',
            ]);
    }

    public function test_unknown_host_is_not_found(): void
    {
        $this->getJson('http://missing.test/api/v1/context')
            ->assertNotFound();
    }

    public function test_host_resolves_the_tenant_and_ignores_a_client_tenant_id(): void
    {
        [$alpha, $beta] = $this->twoTenants();

        $this->getJson('http://alpha.test/api/v1/context', [
            'X-Tenant-Id' => (string) $beta->id,
        ])->assertOk()->assertJson([
            'tenant_id' => $alpha->id,
            'slug' => 'alpha',
            'host' => 'alpha.test',
        ]);
    }

    public function test_a_member_sees_only_their_membership_on_that_host(): void
    {
        [$alpha, $beta] = $this->twoTenants();
        $user = User::factory()->create();

        TenantMembership::query()->create([
            'tenant_id' => $alpha->id,
            'user_id' => $user->id,
            'role' => 'tenant_admin',
        ]);
        TenantMembership::query()->create([
            'tenant_id' => $beta->id,
            'user_id' => $user->id,
            'role' => 'vendor',
        ]);

        $this->actingAs($user)
            ->getJson('http://alpha.test/api/v1/memberships')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'tenant_admin')
            ->assertJsonPath('data.0.tenant_id', $alpha->id);
    }

    public function test_a_user_without_membership_on_the_resolved_host_is_forbidden(): void
    {
        [, $beta] = $this->twoTenants();
        $user = User::factory()->create();

        TenantMembership::query()->create([
            'tenant_id' => $beta->id,
            'user_id' => $user->id,
            'role' => 'vendor',
        ]);

        $this->actingAs($user)
            ->getJson('http://alpha.test/api/v1/memberships')
            ->assertForbidden();
    }

    /**
     * @return array{0: Tenant, 1: Tenant}
     */
    private function twoTenants(): array
    {
        $alpha = Tenant::query()->create([
            'name' => 'Alpha Market',
            'slug' => 'alpha',
            'status' => 'active',
        ]);
        $beta = Tenant::query()->create([
            'name' => 'Beta Market',
            'slug' => 'beta',
            'status' => 'active',
        ]);

        TenantDomain::query()->create([
            'tenant_id' => $alpha->id,
            'host' => 'alpha.test',
            'type' => 'subdomain',
            'status' => 'active',
        ]);
        TenantDomain::query()->create([
            'tenant_id' => $beta->id,
            'host' => 'beta.test',
            'type' => 'subdomain',
            'status' => 'active',
        ]);

        return [$alpha, $beta];
    }
}
