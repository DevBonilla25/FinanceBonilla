<?php

namespace Tests\Feature\DatabaseSeeders;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_configures_both_morfeus_companies_for_all_existing_users(): void
    {
        $existingUser = User::factory()->create();
        $legacyAdministrator = User::factory()->create();
        $legacyAdministrator->assignRole(Role::findOrCreate('super_admin', 'web'));

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('companies', [
            'code' => 'company-1',
            'morfeus_connection' => 'morfeus_company_1',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('companies', [
            'code' => 'company-2',
            'morfeus_connection' => 'morfeus_company_2',
            'is_active' => true,
        ]);
        $this->assertSame(
            ['company-1', 'company-2'],
            $existingUser->companies()->orderBy('code')->pluck('code')->all(),
        );

        $administrator = User::query()->where('email', 'admin@financebonilla.com')->firstOrFail();

        $this->assertSame(2, $administrator->companies()->count());
        $this->assertSame(
            'company-1',
            $administrator->companies()->wherePivot('is_default', true)->value('code'),
        );
        $this->assertTrue($administrator->hasRole('administrador'));
        $this->assertTrue($legacyAdministrator->fresh()->hasRole('administrador'));
        $this->assertDatabaseMissing('roles', ['name' => 'super_admin', 'guard_name' => 'web']);
        $this->assertSame(2, Company::query()->count());
    }
}
