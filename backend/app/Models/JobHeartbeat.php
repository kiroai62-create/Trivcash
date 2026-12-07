<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'last_ran_at', 'last_status', 'last_message'])]
class JobHeartbeat extends Model
{
    protected function casts(): array
    {
        return [
            'last_ran_at' => 'datetime',
        ];
    }
}
