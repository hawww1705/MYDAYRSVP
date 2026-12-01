<?php

namespace App\Services;

class PhoneNumberNormalizer
{
    /**
     * Normalisasi nomor telepon Indonesia menjadi format 628xxxxxxxxxx.
     * Mengembalikan null jika format tidak valid.
     */
    public function normalize(mixed $raw): ?string
    {
        return $this->normalizeWithResult($raw)['normalized'];
    }

    /**
     * Normalisasi nomor beserta alasan penolakan jika tidak valid.
     *
     * @return array{valid: bool, normalized: ?string, reason: ?string}
     */
    public function normalizeWithResult(mixed $raw): array
    {
        if ($raw === null) {
            return $this->invalid('Nomor telepon wajib diisi.');
        }

        if (is_float($raw) && floor($raw) === $raw) {
            $rawString = number_format($raw, 0, '', '');
        } else {
            $rawString = (string) $raw;
        }

        $cleaned = preg_replace('/[\s\-\.\(\)\']+/', '', trim($rawString)) ?? '';

        if ($cleaned === '') {
            return $this->invalid('Nomor telepon wajib diisi.');
        }

        if (! preg_match('/^\+?[0-9]+$/', $cleaned)) {
            return $this->invalid('Nomor telepon hanya boleh berisi angka dan awalan +.');
        }

        if (str_starts_with($cleaned, '+62')) {
            $normalized = '62'.substr($cleaned, 3);
        } elseif (str_starts_with($cleaned, '0062')) {
            $normalized = '62'.substr($cleaned, 4);
        } elseif (str_starts_with($cleaned, '62')) {
            $normalized = $cleaned;
        } elseif (str_starts_with($cleaned, '0')) {
            $normalized = '62'.substr($cleaned, 1);
        } else {
            return $this->invalid('Nomor harus diawali 08, +628, atau 628.');
        }

        if (! preg_match('/^628[1-9][0-9]{7,11}$/', $normalized)) {
            return $this->invalid('Nomor telepon Indonesia tidak valid (harus 628... dengan 11–15 digit).');
        }

        return [
            'valid' => true,
            'normalized' => $normalized,
            'reason' => null,
        ];
    }

    /**
     * Samarkan nomor telepon untuk keperluan logging agar PII tidak bocor di file log.
     */
    public static function mask(?string $phone): string
    {
        $cleaned = trim((string) $phone);
        $len = strlen($cleaned);

        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($cleaned, 0, 5).str_repeat('*', max(3, $len - 9)).substr($cleaned, -4);
    }

    /**
     * Samarkan pola nomor telepon yang mungkin tertulis di dalam teks catatan log.
     */
    public static function maskPhonesInText(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        return (string) preg_replace_callback(
            '/(?:\+?62|0)8[1-9][0-9]{7,11}/',
            fn (array $m): string => self::mask($m[0]),
            $text
        );
    }

    /**
     * @return array{valid: bool, normalized: ?string, reason: string}
     */
    private function invalid(string $reason): array
    {
        return [
            'valid' => false,
            'normalized' => null,
            'reason' => $reason,
        ];
    }
}
