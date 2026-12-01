<?php

namespace App\Models\Plugins\EOffice\Traits;

use App\Models\Plugins\EOffice\WaNotification;

trait HasWaNotifications
{
    public static function bootHasWaNotifications()
    {
        static::deleting(function ($model) {
            $force = method_exists($model, 'isForceDeleting') ? $model->isForceDeleting() : true;
            if ($force) {
                $model->waNotifications()->delete();
            }
        });
    }

    public function waNotifications()
    {
        return $this->morphMany(WaNotification::class, 'notifiable');
    }

    /**
     * Notifikasi WA terakhir untuk tahap (context) tertentu.
     */
    public function waNotif(?string $context = null): ?WaNotification
    {
        $items = $this->relationLoaded('waNotifications')
            ? $this->waNotifications
            : $this->waNotifications()->get();

        return $items
            ->when($context, fn($c) => $c->where('context', $context))
            ->sortByDesc('id')
            ->first();
    }
}
