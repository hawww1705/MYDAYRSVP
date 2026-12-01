<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organization;
use App\Support\SpreadsheetSafety;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SensitiveParameter;

class GoogleSheetsSyncService
{
    private const SHEETS_SCOPE = 'https://www.googleapis.com/auth/spreadsheets';

    private const HEADER_ROW = [
        'guest_id',
        'nama',
        'no_wa',
        'kategori',
        'pax_alokasi',
        'status_rsvp',
        'pax_konfirmasi',
        'waktu_respons',
        'status_link',
    ];

    public function getServiceAccountEmail(?Organization $organization): ?string
    {
        $raw = $organization?->google_sheets_credentials;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || empty($decoded['client_email'])) {
            return null;
        }

        return (string) $decoded['client_email'];
    }

    /**
     * Samarkan potensi private_key, JWT, atau bearer token dari pesan error sebelum disimpan/di-log.
     */
    public static function redactSecrets(string $message): string
    {
        $redacted = preg_replace(
            [
                '/-----BEGIN [A-Z ]+-----[\s\S]*?-----END [A-Z ]+-----/',
                '/ya29\.[A-Za-z0-9\-_]+/',
                '/eyJ[A-Za-z0-9\-_]+\.eyJ[A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+/',
                '/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i',
            ],
            '[REDACTED]',
            $message
        );

        return mb_substr(trim((string) $redacted), 0, 500);
    }

    /**
     * @return array{ok: bool, title: ?string, message: string}
     */
    public function testConnection(Event $event): array
    {
        if (blank($event->sheets_spreadsheet_id)) {
            return [
                'ok' => false,
                'title' => null,
                'message' => 'Spreadsheet ID belum diisi.',
            ];
        }

        try {
            $token = $this->fetchAccessToken($event->organization);
            $spreadsheetId = urlencode((string) $event->sheets_spreadsheet_id);

            $response = Http::withToken($token)
                ->timeout(15)
                ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}", [
                    'fields' => 'properties.title,sheets.properties.title',
                ]);

            if (! $response->successful()) {
                $errorMsg = self::redactSecrets((string) ($response->json('error.message') ?? ('HTTP '.$response->status())));

                return [
                    'ok' => false,
                    'title' => null,
                    'message' => "Gagal terhubung ke Google Sheets: {$errorMsg}",
                ];
            }

            $title = (string) ($response->json('properties.title') ?? 'Spreadsheet');

            return [
                'ok' => true,
                'title' => $title,
                'message' => "Koneksi berhasil ke spreadsheet \"{$title}\".",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'title' => null,
                'message' => self::redactSecrets($e->getMessage()),
            ];
        }
    }

    public function syncGuest(Event $event, Guest $guest): void
    {
        $event->loadMissing('organization');

        if (! $event->sheets_enabled || blank($event->sheets_spreadsheet_id)) {
            return;
        }

        $token = $this->fetchAccessToken($event->organization);
        $spreadsheetId = urlencode((string) $event->sheets_spreadsheet_id);
        $tabPrefix = $this->tabPrefix($event);

        $this->ensureHeaderRow($token, $spreadsheetId, $tabPrefix);

        $idColumn = Http::withToken($token)
            ->timeout(15)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/".urlencode("{$tabPrefix}A:A"));

        if (! $idColumn->successful()) {
            throw new RuntimeException('Gagal membaca kolom guest_id di Google Sheets: '.self::redactSecrets((string) ($idColumn->json('error.message') ?? $idColumn->status())));
        }

        $values = $idColumn->json('values') ?? [];
        $targetRowNumber = $this->findGuestRowNumber($values, (string) $guest->id);
        $rowPayload = $this->mapGuestRow($guest);

        if ($targetRowNumber !== null) {
            $range = urlencode("{$tabPrefix}A{$targetRowNumber}:I{$targetRowNumber}");
            $updateResp = Http::withToken($token)
                ->timeout(15)
                ->put("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}?valueInputOption=RAW", [
                    'values' => [$rowPayload],
                ]);

            if (! $updateResp->successful()) {
                throw new RuntimeException('Gagal memperbarui baris di Google Sheets: '.self::redactSecrets((string) ($updateResp->json('error.message') ?? $updateResp->status())));
            }
        } else {
            $range = urlencode("{$tabPrefix}A:I");
            $appendResp = Http::withToken($token)
                ->timeout(15)
                ->post("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}:append?valueInputOption=RAW", [
                    'values' => [$rowPayload],
                ]);

            if (! $appendResp->successful()) {
                throw new RuntimeException('Gagal menambah baris baru ke Google Sheets: '.self::redactSecrets((string) ($appendResp->json('error.message') ?? $appendResp->status())));
            }
        }

        $this->recordSuccess($event);
    }

    public function syncAllGuests(Event $event): int
    {
        $event->loadMissing('organization');

        if (! $event->sheets_enabled || blank($event->sheets_spreadsheet_id)) {
            return 0;
        }

        $token = $this->fetchAccessToken($event->organization);
        $spreadsheetId = urlencode((string) $event->sheets_spreadsheet_id);
        $tabPrefix = $this->tabPrefix($event);

        $this->ensureHeaderRow($token, $spreadsheetId, $tabPrefix);

        $idColumn = Http::withToken($token)
            ->timeout(15)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/".urlencode("{$tabPrefix}A:A"));

        if (! $idColumn->successful()) {
            throw new RuntimeException('Gagal membaca spreadsheet: '.self::redactSecrets((string) ($idColumn->json('error.message') ?? $idColumn->status())));
        }

        $values = $idColumn->json('values') ?? [];
        $guests = Guest::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $updates = [];
        $appends = [];

        foreach ($guests as $guest) {
            $rowNumber = $this->findGuestRowNumber($values, (string) $guest->id);
            $rowPayload = $this->mapGuestRow($guest);

            if ($rowNumber !== null) {
                $updates[] = [
                    'range' => "{$tabPrefix}A{$rowNumber}:I{$rowNumber}",
                    'values' => [$rowPayload],
                ];
            } else {
                $appends[] = $rowPayload;
            }
        }

        if (count($updates) > 0) {
            $batchResp = Http::withToken($token)
                ->timeout(20)
                ->post("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values:batchUpdate", [
                    'valueInputOption' => 'RAW',
                    'data' => $updates,
                ]);

            if (! $batchResp->successful()) {
                throw new RuntimeException('Gagal batch update Google Sheets: '.self::redactSecrets((string) ($batchResp->json('error.message') ?? $batchResp->status())));
            }
        }

        if (count($appends) > 0) {
            $range = urlencode("{$tabPrefix}A:I");
            $appendResp = Http::withToken($token)
                ->timeout(20)
                ->post("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}:append?valueInputOption=RAW", [
                    'values' => $appends,
                ]);

            if (! $appendResp->successful()) {
                throw new RuntimeException('Gagal menambah tamu ke Google Sheets: '.self::redactSecrets((string) ($appendResp->json('error.message') ?? $appendResp->status())));
            }
        }

        $this->recordSuccess($event);

        return $guests->count();
    }

    public function recordFailure(Event $event, string $errorMessage): void
    {
        $content = is_array($event->content) ? $event->content : [];
        $content['last_sheet_error'] = self::redactSecrets($errorMessage);
        $content['last_sheet_error_at'] = now()->format('Y-m-d H:i:s');

        $event->forceFill(['content' => $content])->save();
    }

    private function recordSuccess(Event $event): void
    {
        $content = is_array($event->content) ? $event->content : [];
        unset($content['last_sheet_error'], $content['last_sheet_error_at']);

        $event->forceFill([
            'content' => $content,
            'last_sheet_synced_at' => now(),
        ])->save();
    }

    private function ensureHeaderRow(
        #[SensitiveParameter] string $token,
        string $spreadsheetId,
        string $tabPrefix,
    ): void {
        $headerCheck = Http::withToken($token)
            ->timeout(15)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/".urlencode("{$tabPrefix}A1:I1"));

        if (! $headerCheck->successful()) {
            throw new RuntimeException('Tidak dapat mengakses sheet tujuan: '.self::redactSecrets((string) ($headerCheck->json('error.message') ?? $headerCheck->status())));
        }

        $firstRow = $headerCheck->json('values.0') ?? [];
        if (count($firstRow) === 0) {
            $range = urlencode("{$tabPrefix}A1:I1");
            Http::withToken($token)
                ->timeout(15)
                ->put("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values/{$range}?valueInputOption=RAW", [
                    'values' => [self::HEADER_ROW],
                ])
                ->throw();
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $columnValues
     */
    private function findGuestRowNumber(array $columnValues, string $guestId): ?int
    {
        foreach ($columnValues as $index => $row) {
            if ($index === 0) {
                continue;
            }
            if (isset($row[0]) && (string) $row[0] === $guestId) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * @return list<mixed>
     */
    private function mapGuestRow(Guest $guest): array
    {
        return [
            (string) $guest->id,
            SpreadsheetSafety::escapeCell($guest->name),
            SpreadsheetSafety::escapeCell($guest->phone ?? '-'),
            SpreadsheetSafety::escapeCell($guest->category ?? '-'),
            $guest->pax_allocated,
            $guest->rsvp_status->label(),
            $guest->pax_confirmed ?? '',
            $guest->responded_at?->format('Y-m-d H:i:s') ?? '-',
            $guest->linkStatusLabel(),
        ];
    }

    private function tabPrefix(Event $event): string
    {
        $tab = trim((string) ($event->google_sheet_tab ?? ''));

        return $tab !== '' ? "'{$tab}'!" : '';
    }

    private function fetchAccessToken(?Organization $organization): string
    {
        $rawJson = $organization?->google_sheets_credentials;
        if (! is_string($rawJson) || trim($rawJson) === '') {
            throw new RuntimeException('Kredensial Google Service Account organisasi belum diatur.');
        }

        $creds = json_decode($rawJson, true);
        if (! is_array($creds) || empty($creds['client_email']) || empty($creds['private_key'])) {
            throw new RuntimeException('Format JSON Service Account Google tidak valid (butuh client_email & private_key).');
        }

        $tokenUri = (string) ($creds['token_uri'] ?? 'https://oauth2.googleapis.com/token');
        $now = time();

        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $creds['client_email'],
            'scope' => self::SHEETS_SCOPE,
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $signature = '';
        $signed = @openssl_sign("{$header}.{$claims}", $signature, (string) $creds['private_key'], OPENSSL_ALGO_SHA256);
        if (! $signed) {
            throw new RuntimeException('Gagal menandatangani token JWT menggunakan private_key Service Account.');
        }

        $jwt = "{$header}.{$claims}.".$this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(15)
            ->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw new RuntimeException('Gagal mendapatkan akses token Google OAuth: '.self::redactSecrets((string) ($response->json('error_description') ?? $response->status())));
        }

        return (string) $response->json('access_token');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
