<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditObserver
{
    // Kolom yang tidak ikut dicatat di changes
    private const IGNORED = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', $this->allColumns($model, oldIsNull: true));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $column => $new) {
            if (in_array($column, self::IGNORED, true)) {
                continue;
            }

            $changes[$column] = [
                'old' => $model->getOriginal($column),
                'new' => $model->getAttribute($column),
            ];
        }

        // restore() memicu updated untuk deleted_at sekaligus restored; setelah deleted_at
        // dibuang, changes kosong dan hanya baris restored yang ditulis.
        if ($changes !== []) {
            $this->write($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', $this->allColumns($model, oldIsNull: false));
    }

    public function restored(Model $model): void
    {
        $this->write($model, 'restored', $this->allColumns($model, oldIsNull: true));
    }

    private function write(Model $model, string $action, array $changes): void
    {
        Log::channel('audit')->info(
            strtolower(class_basename($model)).'.'.$action,
            [
                'user_id' => auth('api')->id(),
                'id' => $model->getKey(),
                'changes' => $changes,
            ],
        );
    }

    // Semua kolom selain IGNORED; created/restored: old null, deleted: new null
    private function allColumns(Model $model, bool $oldIsNull): array
    {
        $changes = [];

        foreach (array_keys($model->getAttributes()) as $column) {
            if (in_array($column, self::IGNORED, true)) {
                continue;
            }

            $value = $model->getAttribute($column);

            $changes[$column] = $oldIsNull
                ? ['old' => null, 'new' => $value]
                : ['old' => $value, 'new' => null];
        }

        return $changes;
    }
}
