<?php

namespace App\Models\Concerns;

use App\Models\User;
use App\Services\History\ActivityHistoryService;

trait LogsMasterDataChanges
{
    protected static function bootLogsMasterDataChanges(): void
    {
        static::created(function ($model): void {
            static::logMasterDataChange($model, 'created', [], $model->getAttributes());
        });

        static::updated(function ($model): void {
            static::logMasterDataChange($model, 'updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function ($model): void {
            static::logMasterDataChange($model, 'deleted', $model->getOriginal(), []);
        });
    }

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    protected static function logMasterDataChange($model, string $event, array $oldValues, array $newValues): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        app(ActivityHistoryService::class)->log(
            actor: $actor,
            action: 'master_data.' . class_basename($model) . '.' . $event,
            entity: $model,
            oldValues: $oldValues,
            newValues: $newValues,
            description: class_basename($model) . " {$event} oleh {$actor->name}."
        );
    }
}
