<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['city', 'notification_preferences', 'privacy_preferences'])]
class UserProfile extends Model
{
    protected function casts(): array
    {
        return [
            'notification_preferences' => 'array',
            'privacy_preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
