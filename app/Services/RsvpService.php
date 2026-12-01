<?php

namespace App\Services;

use App\Enums\PaxRule;
use App\Enums\RsvpLogSource;
use App\Enums\RsvpStatus;
use App\Jobs\SyncGuestToGoogleSheetJob;
use App\Models\Event;
use App\Models\Guest;
use App\Models\RsvpLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RsvpService
{
    public const WEB_UNLIMITED_MAX_PAX = 50;

    /**
     * Catat atau perbarui status RSVP tamu secara atomik (lockForUpdate) dan simpan satu baris rsvp_logs.
     * Dipakai baik oleh form undangan publik (source='web') maupun override admin (source='manual').
     */
    public function record(
        Guest $guest,
        string $status,
        ?int $pax,
        string $source,
        ?string $note = null,
        ?int $userId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): Guest {
        $toStatus = RsvpStatus::tryFrom($status);
        if ($toStatus === null) {
            throw ValidationException::withMessages([
                'rsvp_status' => 'Status RSVP tidak valid.',
            ]);
        }

        $logSource = RsvpLogSource::tryFrom($source);
        if ($logSource === null) {
            throw ValidationException::withMessages([
                'source' => 'Sumber perubahan RSVP tidak valid.',
            ]);
        }

        $recordedGuest = DB::transaction(function () use ($guest, $toStatus, $pax, $logSource, $note, $userId, $ipAddress, $userAgent): Guest {
            /** @var Guest $lockedGuest */
            $lockedGuest = Guest::withoutGlobalScopes()
                ->whereKey($guest->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Event $event */
            $event = Event::withoutGlobalScopes()
                ->whereKey($lockedGuest->event_id)
                ->firstOrFail();

            $toPax = match ($toStatus) {
                RsvpStatus::Attending => $this->validateAttendingPax($event, $lockedGuest, $pax, $logSource),
                RsvpStatus::Declined => 0,
                RsvpStatus::Pending => null,
            };

            $fromStatus = $lockedGuest->rsvp_status;
            $fromPax = $lockedGuest->pax_confirmed;

            // Perlindungan double-submit web: jika status & pax sama persis dan baru saja dikirim (< 30 detik), hindari log ganda
            if (
                $logSource === RsvpLogSource::Web
                && $fromStatus === $toStatus
                && $fromPax === $toPax
                && $lockedGuest->responded_at !== null
                && $lockedGuest->responded_at->greaterThan(now()->subSeconds(30))
            ) {
                return $lockedGuest;
            }

            $respondedAt = $toStatus === RsvpStatus::Pending
                ? null
                : ($logSource === RsvpLogSource::Web ? now() : ($lockedGuest->responded_at ?? now()));

            $lockedGuest->forceFill([
                'rsvp_status' => $toStatus,
                'pax_confirmed' => $toPax,
                'responded_at' => $respondedAt,
                'rsvp_source' => $toStatus === RsvpStatus::Pending ? null : $logSource->value,
            ])->save();

            RsvpLog::withoutGlobalScopes()->create([
                'organization_id' => $lockedGuest->organization_id,
                'event_id' => $lockedGuest->event_id,
                'guest_id' => $lockedGuest->id,
                'user_id' => $userId,
                'source' => $logSource,
                'from_rsvp_status' => $fromStatus,
                'to_rsvp_status' => $toStatus,
                'from_pax_confirmed' => $fromPax,
                'to_pax_confirmed' => $toPax,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $lockedGuest;
        });

        try {
            $event = Event::withoutGlobalScopes()->find($recordedGuest->event_id);
            if ($event !== null && $event->sheets_enabled && filled($event->sheets_spreadsheet_id)) {
                SyncGuestToGoogleSheetJob::dispatch($recordedGuest->id)->afterCommit();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $recordedGuest;
    }

    private function validateAttendingPax(Event $event, Guest $guest, ?int $pax, RsvpLogSource $source): int
    {
        if ($pax === null || $pax < 1) {
            throw ValidationException::withMessages([
                'pax_confirmed' => 'Jumlah tamu hadir minimal 1 orang.',
            ]);
        }

        if ($event->pax_rule === PaxRule::MaxAllocation) {
            $maxAllowed = max(1, (int) $guest->pax_allocated);
            if ($pax > $maxAllowed) {
                throw ValidationException::withMessages([
                    'pax_confirmed' => "Jumlah tamu hadir maksimal {$maxAllowed} orang sesuai alokasi.",
                ]);
            }

            return $pax;
        }

        $maxUnlimited = $source === RsvpLogSource::Web ? self::WEB_UNLIMITED_MAX_PAX : 1000;
        if ($pax > $maxUnlimited) {
            throw ValidationException::withMessages([
                'pax_confirmed' => "Jumlah tamu hadir maksimal {$maxUnlimited} orang.",
            ]);
        }

        return $pax;
    }
}
