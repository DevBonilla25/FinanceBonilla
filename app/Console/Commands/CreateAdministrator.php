<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

#[Signature('finance:create-admin {email} {--name=} {--company=company-1}')]
#[Description('Crea o actualiza el administrador inicial y lo vincula a todas las empresas activas')]
class CreateAdministrator extends Command
{
    public function handle(): int
    {
        $company = Company::query()->where('code', $this->option('company'))->first();

        if (! $company) {
            $this->error('La empresa indicada no existe. Ejecute primero php artisan db:seed.');

            return self::FAILURE;
        }

        $password = $this->secret('Contrasena (minimo 12 caracteres)');
        $passwordConfirmation = $this->secret('Confirme la contrasena');

        try {
            $validated = Validator::make([
                'email' => $this->argument('email'),
                'name' => $this->option('name') ?: 'Administrador',
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ], [
                'email' => ['required', 'email'],
                'name' => ['required', 'string', 'max:255'],
                'password' => ['required', 'string', 'min:12', 'confirmed'],
            ])->validate();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $this->error($message);
                }
            }

            return self::FAILURE;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $validated['email']],
            ['name' => $validated['name'], 'password' => $validated['password'], 'email_verified_at' => now()],
        );
        $user->companies()->syncWithoutDetaching(Company::query()->where('is_active', true)->pluck('id')->all());
        $user->companies()->updateExistingPivot($company->id, ['is_default' => true]);
        $user->syncRoles(['administrador']);

        $this->info('Administrador creado y vinculado a todas las empresas activas. Empresa predeterminada: '.$company->name.'.');

        return self::SUCCESS;
    }
}
