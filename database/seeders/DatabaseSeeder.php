<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $primaryCompany = Company::query()->updateOrCreate(
            ['code' => 'company-1'],
            ['name' => 'Empresa principal', 'morfeus_connection' => 'morfeus_company_1', 'is_active' => true],
        );
        $secondaryCompany = Company::query()->updateOrCreate(
            ['code' => 'company-2'],
            ['name' => 'Empresa secundaria', 'morfeus_connection' => 'morfeus_company_2', 'is_active' => true],
        );

        $administrator = User::query()->firstOrCreate(
            ['email' => 'admin@financebonilla.com'],
            ['name' => 'Franklin Enriquez', 'password' => 'Fr@nkl1n'],
        );

        $administrator->assignRole('administrador');
        User::query()->eachById(function (User $user) use ($primaryCompany, $secondaryCompany): void {
            $user->companies()->syncWithoutDetaching([
                $primaryCompany->getKey(),
                $secondaryCompany->getKey(),
            ]);
        });

        $administrator->companies()->updateExistingPivot($primaryCompany->getKey(), ['is_default' => true]);
    }
}
