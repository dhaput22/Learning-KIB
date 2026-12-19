<?php

namespace App\Models\Concerns;

/**
 * Isi kolom `order` otomatis (paling akhir dalam grupnya) saat record dibuat tanpa urutan.
 * Model bisa menentukan grup lewat properti $orderScope, mis. 'unit_id'.
 */
trait HasOrder
{
    protected static function bootHasOrder(): void
    {
        static::creating(function (self $model) {
            if ($model->order) {
                return;
            }

            $query = static::query();
            if ($scope = $model->orderScope ?? null) {
                $query->where($scope, $model->{$scope});
            }

            $model->order = max(0, (int) $query->max('order')) + 1;
        });
    }
}
