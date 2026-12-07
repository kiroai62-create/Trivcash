<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'enabled', 'description', 'updated_by_admin_id'])]
class FeatureFlag extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }
}
