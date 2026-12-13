<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'sha256', 'rows_seen', 'created_count', 'updated_count', 'skipped_count', 'errors', 'completed_at'])]
class ImportBatch extends Model
{
    protected function casts(): array
    {
        return ['errors' => 'array', 'completed_at' => 'datetime'];
    }
}
