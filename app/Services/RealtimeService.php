<?php

namespace App\Services;

use App\Events\HadKifayahRecalculationProgress;
use App\Events\RealtimeResourceChanged;
use Illuminate\Support\Facades\Auth;

class RealtimeService
{
    public static function resource(
        string $resource,
        string $action,
        int|string|null $id = null,
        ?int $portalUserId = null,
        array $data = [],
        ?string $message = null,
    ): void {
        [$actorId, $actorGuard] = self::actor();

        RealtimeResourceChanged::dispatch(
            $resource,
            $action,
            $id,
            $portalUserId,
            $actorId,
            $actorGuard,
            $data,
            $message,
        );
    }

    public static function application(
        string $action,
        int|string $id,
        ?int $portalUserId = null,
        array $data = [],
    ): void {
        self::resource('application', $action, $id, $portalUserId, $data);
    }

    public static function profile(string $action, int|string $id): void
    {
        self::resource('profile', $action, $id);
    }

    public static function dashboard(): void
    {
        self::resource('dashboard', 'updated');
    }

    public static function hadKifayah(string $action = 'updated', array $data = []): void
    {
        self::resource('hadkifayah', $action, null, null, $data);
    }

    public static function recalculationProgress(array $progress, ?int $actorId = null): void
    {
        HadKifayahRecalculationProgress::dispatch($progress, $actorId);
    }

    /**
     * @return array{0: ?int, 1: ?string}
     */
    private static function actor(): array
    {
        if (Auth::guard('web')->check()) {
            return [(int) Auth::guard('web')->id(), 'admin'];
        }

        if (Auth::guard('portal')->check()) {
            return [(int) Auth::guard('portal')->id(), 'portal'];
        }

        return [null, null];
    }
}
