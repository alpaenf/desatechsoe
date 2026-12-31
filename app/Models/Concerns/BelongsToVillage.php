<?php

namespace App\Models\Concerns;

use App\Models\Village;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToVillage
{
    public static function bootBelongsToVillage(): void
    {
        static::addGlobalScope('village', function (Builder $builder) {
            $tenantId = app(TenantContext::class)->id();

            if ($tenantId !== null) {
                $builder->where($builder->getModel()->getTable().'.village_id', $tenantId);
            }
        });

        static::creating(function (Model $model) {
            if ($model->getAttribute('village_id') !== null) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();

            if ($tenantId !== null) {
                $model->setAttribute('village_id', $tenantId);
            }
        });
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function scopeForVillage(Builder $query, int|Village $village): Builder
    {
        $villageId = $village instanceof Village ? $village->id : $village;

        return $query->withoutGlobalScope('village')
            ->where($this->getTable().'.village_id', $villageId);
    }
}
