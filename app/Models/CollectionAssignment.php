<?php

namespace App\Models;

use Database\Factories\CollectionAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['portfolio_cutoff_id', 'collector_id', 'assigned_by', 'priority', 'assigned_at', 'due_date', 'completed_at', 'status', 'notes'])]
class CollectionAssignment extends Model
{
    /** @use HasFactory<CollectionAssignmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'due_date' => 'date', 'completed_at' => 'datetime'];
    }
}
