<?php

namespace App\Models\Concerns;

use App\Services\BusinessContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->business_id)) {
                $bizId = BusinessContext::activeBusinessId();
                if ($bizId !== null) {
                    $model->business_id = $bizId;
                }
            }
        });

        static::addGlobalScope('business', function (Builder $builder) {
            $bizId = BusinessContext::activeBusinessId();
            if ($bizId !== null) {
                $builder->where($builder->getModel()->getTable().'.business_id', $bizId);
            }
        });
    }
}
