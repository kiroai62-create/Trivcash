<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'enabled', 'last_checked_at', 'last_status', 'last_error', 'updated_by_admin_id'])]
class IntegrationSetting extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }
}
