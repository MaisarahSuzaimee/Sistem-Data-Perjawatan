<?php

namespace App\Filament\Support;

use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class BlockedForeignKeyDelete
{
    public static function matches(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        if ($sqlState !== '23000') {
            return str_contains($message, 'FOREIGN KEY constraint failed')
                || str_contains($message, 'Cannot delete or update a parent row');
        }

        return in_array($driverCode, [1451, 19, '1451', '19'], true)
            || str_contains($message, 'FOREIGN KEY constraint failed')
            || str_contains($message, 'Cannot delete or update a parent row');
    }

    public static function notify(): void
    {
        Notification::make()
            ->title('Rekod tidak boleh dipadam')
            ->danger()
            ->send();
    }

    public static function halt(QueryException $exception): never
    {
        if (! static::matches($exception)) {
            throw $exception;
        }

        static::notify();

        throw (new Halt)->rollBackDatabaseTransaction();
    }

    public static function delete(Model $record, bool $force = false): bool
    {
        try {
            return (bool) ($force ? $record->forceDelete() : $record->delete());
        } catch (QueryException $exception) {
            if (! static::matches($exception)) {
                throw $exception;
            }

            static::notify();

            return false;
        }
    }
}
