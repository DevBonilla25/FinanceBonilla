<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'morfeus_connection', 'is_active', 'last_synced_at'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_default');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function receivableDocuments(): HasMany
    {
        return $this->hasMany(ReceivableDocument::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'portfolio_cutoff_sequence' => 'integer',
            'last_synced_at' => 'datetime',
        ];
    }
}
