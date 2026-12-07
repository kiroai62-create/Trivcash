<?php

namespace App\Models;

use App\Domain\Travel\TransferRuleData;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['from_programme_id', 'to_programme_id', 'ratio_from', 'ratio_to', 'minimum_source_points', 'source_multiple', 'fee_paise', 'estimated_time', 'irreversible', 'max_source_points_per_period', 'limit_period', 'status', 'source_url', 'last_verified_at', 'notes', 'is_demo'])]
class TransferRule extends Model
{
    protected function casts(): array
    {
        return [
            'irreversible' => 'boolean',
            'last_verified_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function fromProgramme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'from_programme_id');
    }

    public function toProgramme(): BelongsTo
    {
        return $this->belongsTo(RewardProgramme::class, 'to_programme_id');
    }

    public function toData(): TransferRuleData
    {
        return new TransferRuleData(
            id: $this->id,
            fromProgramme: $this->fromProgramme->name,
            toProgramme: $this->toProgramme->name,
            ratioFrom: $this->ratio_from,
            ratioTo: $this->ratio_to,
            minimumSourcePoints: (int) $this->minimum_source_points,
            sourceMultiple: max(1, (int) $this->source_multiple),
            feePaise: $this->fee_paise === null ? null : (int) $this->fee_paise,
            estimatedTime: $this->estimated_time,
            irreversible: $this->irreversible,
            sourceUrl: $this->source_url,
            lastVerifiedAt: $this->last_verified_at?->toDateTimeImmutable(),
            maxSourcePointsPerPeriod: $this->max_source_points_per_period,
            limitPeriod: $this->limit_period,
        );
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
