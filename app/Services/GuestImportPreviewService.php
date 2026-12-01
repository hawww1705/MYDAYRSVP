<?php

namespace App\Services;

use App\Enums\RsvpStatus;
use App\Imports\GuestSheetImport;
use App\Models\Event;
use App\Models\Guest;
use App\Models\ImportBatch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class GuestImportPreviewService
{
    public const MAX_IMPORT_ROWS = 5000;

    public function __construct(
        private readonly PhoneNumberNormalizer $normalizer,
    ) {}

    /**
     * Parse file Excel dan hasilkan preview validasi per baris.
     * no_wa bersifat opsional: jika diisi, wajib valid & unik per event; jika kosong, tetap diimpor dengan kode akses unik.
     *
     * @return array<string, mixed>
     */
    public function buildPreview(Event $event, UploadedFile $file, int $userId): array
    {
        $sheets = Excel::toArray(new GuestSheetImport, $file);
        $rawRows = $sheets[0] ?? [];

        if (count($rawRows) === 0) {
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak berisi baris data tamu.',
            ]);
        }

        if (count($rawRows) > self::MAX_IMPORT_ROWS) {
            throw ValidationException::withMessages([
                'file' => 'Jumlah baris melebihi batas maksimal '.number_format(self::MAX_IMPORT_ROWS, 0, ',', '.').' tamu per import.',
            ]);
        }

        $existingPhones = Guest::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->whereNotNull('phone')
            ->pluck('phone')
            ->flip()
            ->all();

        $seenInFile = [];
        $rows = [];
        $validRows = [];
        $failedRows = [];

        foreach ($rawRows as $index => $rawRow) {
            $rowNumber = $index + 2; // Baris 1 adalah header Excel
            $name = trim((string) ($rawRow['nama'] ?? $rawRow['name'] ?? ''));
            $rawPhone = $rawRow['no_wa']
                ?? $rawRow['nomor_wa']
                ?? $rawRow['whatsapp']
                ?? $rawRow['no_hp']
                ?? $rawRow['nomor_hp']
                ?? $rawRow['phone']
                ?? $rawRow['telepon']
                ?? '';
            $rawPax = $rawRow['pax'] ?? $rawRow['jumlah_pax'] ?? $rawRow['jumlah'] ?? '';
            $category = trim((string) ($rawRow['kategori'] ?? $rawRow['category'] ?? ''));
            $category = $category !== '' ? $category : null;

            $errors = [];

            if ($name === '') {
                $errors[] = 'Nama tamu wajib diisi.';
            } elseif (mb_strlen($name) > 255) {
                $errors[] = 'Nama maksimal 255 karakter.';
            }

            $rawPhoneDisplay = is_float($rawPhone) && floor($rawPhone) === $rawPhone
                ? number_format($rawPhone, 0, '', '')
                : trim((string) $rawPhone);

            $normalizedPhone = null;
            if ($rawPhoneDisplay !== '') {
                $phoneResult = $this->normalizer->normalizeWithResult($rawPhone);
                $normalizedPhone = $phoneResult['normalized'];

                if (! $phoneResult['valid'] || $normalizedPhone === null) {
                    $errors[] = $phoneResult['reason'] ?? 'Nomor WhatsApp tidak valid.';
                } elseif (isset($existingPhones[$normalizedPhone])) {
                    $errors[] = "Nomor {$normalizedPhone} sudah terdaftar pada event ini.";
                } elseif (isset($seenInFile[$normalizedPhone])) {
                    $errors[] = "Nomor {$normalizedPhone} duplikat di file (sudah muncul di baris {$seenInFile[$normalizedPhone]}).";
                }
            }

            $paxValue = $this->parsePositiveInteger($rawPax);
            if ($paxValue === null) {
                $errors[] = 'Pax harus berupa angka bulat minimal 1.';
            } elseif ($paxValue > 1000) {
                $errors[] = 'Pax maksimal 1000 per tamu.';
            }

            if ($category !== null && mb_strlen($category) > 100) {
                $errors[] = 'Kategori maksimal 100 karakter.';
            }

            $isValid = count($errors) === 0 && $paxValue !== null;

            if ($isValid && $normalizedPhone !== null) {
                $seenInFile[$normalizedPhone] = $rowNumber;
            }

            $rowEntry = [
                'row' => $rowNumber,
                'name' => $name,
                'raw_phone' => $rawPhoneDisplay,
                'normalized_phone' => $normalizedPhone,
                'pax' => $paxValue ?? $rawPax,
                'category' => $category,
                'valid' => $isValid,
                'reason' => $isValid ? null : implode(' ', $errors),
            ];

            $rows[] = $rowEntry;

            if ($isValid) {
                $validRows[] = $rowEntry;
            } else {
                $failedRows[] = $rowEntry;
            }
        }

        $token = (string) Str::uuid();
        $preview = [
            'token' => $token,
            'event_id' => $event->id,
            'organization_id' => $event->organization_id,
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => count($rows),
            'valid_count' => count($validRows),
            'failed_count' => count($failedRows),
            'rows' => $rows,
            'valid_rows' => $validRows,
            'failed_rows' => $failedRows,
        ];

        Cache::put($this->cacheKey($token, $event->id, $userId), $preview, now()->addMinutes(30));

        return $preview;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreview(string $token, int $eventId, int $userId): ?array
    {
        $preview = Cache::get($this->cacheKey($token, $eventId, $userId));

        return is_array($preview) ? $preview : null;
    }

    /**
     * Simpan tamu valid ke database dan catat ringkasan pada import_batches.
     */
    public function confirmPreview(Event $event, string $token, int $userId): ImportBatch
    {
        $preview = $this->getPreview($token, $event->id, $userId);

        if ($preview === null) {
            throw ValidationException::withMessages([
                'preview_token' => 'Sesi preview import sudah kedaluwarsa. Silakan unggah ulang file Excel.',
            ]);
        }

        if (($preview['valid_count'] ?? 0) === 0) {
            throw ValidationException::withMessages([
                'preview_token' => 'Tidak ada baris valid untuk diimpor.',
            ]);
        }

        $batch = DB::transaction(function () use ($event, $preview): ImportBatch {
            $existingRows = Guest::withoutGlobalScopes()
                ->where('event_id', $event->id)
                ->lockForUpdate()
                ->get(['phone', 'access_code']);

            $existingPhones = $existingRows->pluck('phone')->filter()->flip()->all();
            $usedAccessCodes = $existingRows->pluck('access_code')->filter()->flip()->all();

            $failedRows = $preview['failed_rows'];
            $guestsToCreate = [];

            foreach ($preview['valid_rows'] as $row) {
                $phone = $row['normalized_phone'];

                if ($phone !== null && isset($existingPhones[$phone])) {
                    $failedRows[] = [
                        ...$row,
                        'valid' => false,
                        'reason' => "Nomor {$phone} sudah terdaftar pada event ini sebelum konfirmasi.",
                    ];

                    continue;
                }

                if ($phone !== null) {
                    $existingPhones[$phone] = true;
                }
                $guestsToCreate[] = $row;
            }

            $batch = ImportBatch::create([
                'organization_id' => $event->organization_id,
                'event_id' => $event->id,
                'file_name' => $preview['file_name'],
                'total_rows' => $preview['total_rows'],
                'success_rows' => count($guestsToCreate),
                'failed_rows' => count($failedRows),
                'errors' => array_values($failedRows),
            ]);

            $now = now();
            $insertPayload = [];

            foreach ($guestsToCreate as $row) {
                do {
                    $accessCode = strtoupper(Str::random(12));
                } while (isset($usedAccessCodes[$accessCode]));
                $usedAccessCodes[$accessCode] = true;

                $insertPayload[] = [
                    'organization_id' => $event->organization_id,
                    'event_id' => $event->id,
                    'import_batch_id' => $batch->id,
                    'name' => $row['name'],
                    'phone' => $row['normalized_phone'],
                    'access_code' => $accessCode,
                    'pax_allocated' => (int) $row['pax'],
                    'pax_confirmed' => null,
                    'category' => $row['category'],
                    'rsvp_status' => RsvpStatus::Pending->value,
                    'open_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (count($insertPayload) > 0) {
                foreach (array_chunk($insertPayload, 500) as $chunk) {
                    Guest::insert($chunk);
                }
            }

            return $batch;
        });

        Cache::forget($this->cacheKey($token, $event->id, $userId));

        return $batch;
    }

    private function parsePositiveInteger(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 1 ? $value : null;
        }

        if (is_float($value)) {
            return (floor($value) === $value && $value >= 1) ? (int) $value : null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || ! preg_match('/^[0-9]+$/', $trimmed)) {
            return null;
        }

        $intVal = (int) $trimmed;

        return $intVal >= 1 ? $intVal : null;
    }

    private function cacheKey(string $token, int $eventId, int $userId): string
    {
        return "import_preview:{$userId}:{$eventId}:{$token}";
    }
}
