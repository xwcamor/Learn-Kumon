<?php

namespace App\Support;

use App\Models\GameRoom;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RoomLifecycle
{
    public const LOBBY_TTL_HOURS = 2;
    public const IDLE_TTL_MINUTES = 30;
    public const MAX_RUNNING_HOURS = 12;

    public function expireAbandonedRooms(): int
    {
        $now = now('UTC');
        $lobbyCutoff = $now->copy()->subHours(self::LOBBY_TTL_HOURS);
        $runningCutoff = $now->copy()->subMinutes(self::IDLE_TTL_MINUTES);
        $expiredCount = 0;

        GameRoom::query()
            ->whereNull('archived_at')
            ->where('mode', 'game')
            ->where(function ($query) use ($lobbyCutoff, $runningCutoff): void {
                $query->where(function ($lobby) use ($lobbyCutoff): void {
                    $lobby->where('status', 'lobby')->where('created_at', '<=', $lobbyCutoff);
                })->orWhere(function ($running) use ($runningCutoff): void {
                    $running->where('status', 'running')
                        ->whereNotNull('started_at')
                        ->where('started_at', '<=', $runningCutoff);
                });
            })
            ->orderBy('id')
            ->chunkById(100, function ($rooms) use (&$expiredCount, $now): void {
                foreach ($rooms as $room) {
                    if ($this->expireIfAbandoned($room, $now)) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }

    public function closeOverdueExams(): int
    {
        $now = now('UTC');
        $closedCount = 0;

        GameRoom::query()
            ->whereNull('archived_at')
            ->where('mode', 'exam')
            ->where('status', '!=', 'finished')
            ->whereNotNull('exam_closes_at')
            ->where('exam_closes_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($rooms) use (&$closedCount, $now): void {
                foreach ($rooms as $room) {
                    $closed = DB::transaction(function () use ($room, $now): bool {
                        $locked = GameRoom::query()->whereKey($room->id)->lockForUpdate()->first();

                        if (
                            ! $locked
                            || $locked->mode !== 'exam'
                            || $locked->status === 'finished'
                            || ! $locked->exam_closes_at
                            || $locked->exam_closes_at->gt($now)
                        ) {
                            return false;
                        }

                        $locked->forceFill([
                            'status' => 'finished',
                            'question_phase' => 'finished',
                            'question_closed_at' => $now,
                        ])->save();

                        AuditTrail::record(
                            'exam.closed',
                            'exam',
                            (int) $locked->id,
                            $locked->title . ' (' . $locked->code . ')',
                            'Examen cerrado automáticamente al alcanzar su fecha y hora de finalización.',
                            'Se cumplió el horario de cierre configurado.',
                            ['code' => $locked->code, 'exam_closes_at' => $locked->exam_closes_at->toIso8601String()]
                        );

                        return true;
                    });

                    if ($closed) {
                        $closedCount++;
                    }
                }
            });

        return $closedCount;
    }

    public function expireIfAbandoned(GameRoom $room, ?Carbon $now = null): bool
    {
        $now ??= now('UTC');

        if (! $this->isOldEnoughToExpire($room, $now)) {
            return false;
        }

        return DB::transaction(function () use ($room, $now): bool {
            $lockedRoom = GameRoom::query()->whereKey($room->id)->lockForUpdate()->first();

            if (! $lockedRoom || ! $this->shouldExpire($lockedRoom, $now)) {
                return false;
            }

            $previousStatus = $lockedRoom->status;
            $reason = $previousStatus === 'lobby'
                ? 'Sala de espera sin actividad del anfitrión ni participantes durante 2 horas.'
                : 'Partida sin actividad durante 30 minutos o con más de 12 horas de duración.';

            $lockedRoom->forceFill([
                'status' => 'expired',
                'question_phase' => 'finished',
                'question_closed_at' => $now,
                'expired_at' => $now,
            ])->save();

            AuditTrail::record(
                'room.expired',
                'room',
                (int) $lockedRoom->id,
                $lockedRoom->title . ' (' . $lockedRoom->code . ')',
                'La sala se cerró automáticamente por inactividad. Sus resultados se conservaron.',
                $reason,
                [
                    'code' => $lockedRoom->code,
                    'previous_status' => $previousStatus,
                    'mode' => $lockedRoom->mode,
                    'expired_at' => $now->toIso8601String(),
                ]
            );

            return true;
        });
    }

    private function isOldEnoughToExpire(GameRoom $room, Carbon $now): bool
    {
        if ($room->mode !== 'game' || $room->archived_at) {
            return false;
        }

        if ($room->status === 'lobby') {
            return $room->created_at
                && $room->created_at->lte($now->copy()->subHours(self::LOBBY_TTL_HOURS));
        }

        if ($room->status === 'running' && $room->started_at) {
            return $room->started_at->lte($now->copy()->subMinutes(self::IDLE_TTL_MINUTES));
        }

        return false;
    }

    private function shouldExpire(GameRoom $room, Carbon $now): bool
    {
        if (! $this->isOldEnoughToExpire($room, $now)) {
            return false;
        }

        $idleCutoff = $now->copy()->subMinutes(self::IDLE_TTL_MINUTES);

        // updated_at is periodically touched while the host watches a live game.
        if ($room->updated_at && $room->updated_at->gt($idleCutoff)) {
            $maximumAgeReached = $room->status === 'running'
                && $room->started_at
                && $room->started_at->lte($now->copy()->subHours(self::MAX_RUNNING_HOURS));

            if (! $maximumAgeReached) {
                return false;
            }
        }

        $hasRecentParticipant = $room->participants()
            ->where(function ($query) use ($idleCutoff): void {
                $query->where('last_seen_at', '>=', $idleCutoff)
                    ->orWhere(function ($neverPolled) use ($idleCutoff): void {
                        $neverPolled->whereNull('last_seen_at')
                            ->where('joined_at', '>=', $idleCutoff);
                    });
            })
            ->exists();

        if ($room->status === 'lobby') {
            return ! $hasRecentParticipant;
        }

        if ($room->status === 'running') {
            $maximumAgeReached = $room->started_at
                && $room->started_at->lte($now->copy()->subHours(self::MAX_RUNNING_HOURS));

            return $maximumAgeReached || ! $hasRecentParticipant;
        }

        return false;
    }
}
