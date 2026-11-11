<?php

namespace App\Providers;

use Filament\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table->modifyUngroupedRecordActionsUsing(
                fn (Action $action): Action => $action
                    ->iconButton()
                    ->tooltip(fn () => $action->getLabel()),
            );
        });
    }
}
