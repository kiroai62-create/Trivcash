<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['origin', 'destination', 'trip_type', 'depart_on', 'return_on', 'travellers', 'cabin', 'kind', 'target_programme_id', 'transfer_rule_id', 'inputs', 'result', 'verdict'])]
class TravelCalculation extends Model
{
    protected function casts(): array
    {
        return [
            'inputs' => 'array',
            'result' => 'array',
            'depart_on' => 'date',
            'return_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetProgramme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'target_programme_id');
    }

    public function transferRule(): BelongsTo
    {
        return $this->belongsTo(TransferRule::class);
    }
}
