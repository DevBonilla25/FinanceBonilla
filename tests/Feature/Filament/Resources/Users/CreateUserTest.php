<?php

namespace Tests\Feature\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreateUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorized_user_can_create_a_user_with_a_role_and_all_active_companies(): void
    {
        $administrator = User::factory()->create();
        $permission = Permission::findOrCreate('manage_users');
        $administrator->givePermissionTo($permission);
        $role = Role::findOrCreate('gestor');
        $companies = Company::factory()->count(2)->create(['is_active' => true]);
        $this->actingAs($administrator);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Gestor de prueba',
                'email' => 'gestor@example.com',
                'password' => 'ClaveSegura123!',
                'roles' => [$role->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $createdUser = User::query()->where('email', 'gestor@example.com')->firstOrFail();

        $this->assertTrue($createdUser->hasRole('gestor'));
        $this->assertSame(
            $companies->modelKeys(),
            $createdUser->companies()->orderBy('companies.id')->pluck('companies.id')->all(),
        );
    }

    public function test_user_without_manage_users_permission_cannot_access_the_resource(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertFalse(UserResource::canViewAny());
        $this->assertFalse(UserResource::canCreate());
    }
}
