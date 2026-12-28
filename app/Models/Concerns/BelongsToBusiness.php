<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToBusiness
{
    public static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $builder) {
            $user = Auth::user();
            if ($user && ! $user->isSuperAdmin() && $user->business_id) {
                $builder->where($builder->getModel()->getTable() . '.business_id', $user->business_id);
            }
        });

        static::creating(function ($model) {
            $user = Auth::user();
            if (empty($model->business_id) && $user && ! $user->isSuperAdmin() && $user->business_id) {
                $model->business_id = $user->business_id;
            }
        });
    }
}
