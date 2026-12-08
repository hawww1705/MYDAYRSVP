<?php

namespace App\Services;

use App\Enums\MediaCollection;
use App\Models\Event;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaUploadService
{
    public const MAX_MUSIC_TRACKS = 5;

    public const MAX_IMAGE_KB = 15360;

    public const MAX_AUDIO_KB = 10240;

    public const MAX_VIDEO_KB = 30720;

    public const MAX_IMAGE_DIMENSION = 6000;

    /**
     * Unggah gambar (JPEG/PNG/WebP saja; tolak SVG & decompression bomb) lalu konversi menjadi WebP + varian responsif.
     */
    public function uploadImage(
        Event $event,
        UploadedFile $file,
        MediaCollection $collection,
        ?string $sectionKey = null,
        ?string $title = null,
        ?string $caption = null,
    ): Media {
        if ($collection === MediaCollection::Music) {
            throw ValidationException::withMessages([
                'file' => 'Koleksi musik hanya menerima file audio MP3.',
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: '');
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();

        if (str_contains($originalName, '..') || $ext === 'svg' || str_contains($mime, 'svg')) {
            throw ValidationException::withMessages([
                'file' => 'File SVG atau nama file tidak valid ditolak demi keamanan. Gunakan JPG, PNG, atau WebP.',
            ]);
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format gambar tidak didukung. Gunakan JPG, PNG, atau WebP.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || $realPath === '') {
            throw ValidationException::withMessages([
                'file' => 'Gagal membaca lokasi sementara file gambar.',
            ]);
        }

        $imageInfo = @getimagesize($realPath);
        if (! is_array($imageInfo) || $imageInfo[0] < 1 || $imageInfo[1] < 1) {
            throw ValidationException::withMessages([
                'file' => 'File gambar rusak atau bukan gambar raster yang valid.',
            ]);
        }

        if ($imageInfo[0] > self::MAX_IMAGE_DIMENSION || $imageInfo[1] > self::MAX_IMAGE_DIMENSION) {
            throw ValidationException::withMessages([
                'file' => 'Resolusi gambar terlalu besar (maksimal '.self::MAX_IMAGE_DIMENSION.'x'.self::MAX_IMAGE_DIMENSION.' piksel).',
            ]);
        }

        $rawBytes = @file_get_contents($realPath);
        if ($rawBytes === false) {
            throw ValidationException::withMessages([
                'file' => 'Gagal membaca file gambar yang diunggah.',
            ]);
        }

        $sourceImage = @imagecreatefromstring($rawBytes);
        if ($sourceImage === false) {
            throw ValidationException::withMessages([
                'file' => 'File gambar rusak atau bukan gambar raster yang valid.',
            ]);
        }

        try {
            $disk = 'public';
            $safeSection = $sectionKey !== null ? preg_replace('/[^a-z0-9_-]/i', '', $sectionKey) : null;
            $baseDir = "events/{$event->id}/{$collection->value}";
            $uuid = (string) Str::uuid();
            $mainPath = "{$baseDir}/{$uuid}.webp";
            $mdPath = "{$baseDir}/{$uuid}-md.webp";

            $mainBinary = $this->encodeResizedWebp($sourceImage, 1600, 82);
            $mdBinary = $this->encodeResizedWebp($sourceImage, 768, 78);

            Storage::disk($disk)->put($mainPath, $mainBinary);
            Storage::disk($disk)->put($mdPath, $mdBinary);

            // Untuk koleksi tunggal (cover, groom, bride, qris), ganti media sebelumnya
            if (in_array($collection, [MediaCollection::Cover, MediaCollection::Groom, MediaCollection::Bride, MediaCollection::Qris], true)) {
                $existingSingle = Media::withoutGlobalScopes()
                    ->where('event_id', $event->id)
                    ->where('collection', $collection)
                    ->get();
                foreach ($existingSingle as $old) {
                    $this->deleteMedia($old);
                }
            } elseif ($collection === MediaCollection::Background && $safeSection !== null) {
                $existingBg = Media::withoutGlobalScopes()
                    ->where('event_id', $event->id)
                    ->where('collection', MediaCollection::Background)
                    ->where('section_key', $safeSection)
                    ->get();
                foreach ($existingBg as $old) {
                    $this->deleteMedia($old);
                }
            }

            $nextOrder = (int) Media::withoutGlobalScopes()
                ->where('event_id', $event->id)
                ->where('collection', $collection)
                ->max('sort_order') + 1;

            return Media::create([
                'organization_id' => $event->organization_id,
                'event_id' => $event->id,
                'type' => 'image',
                'collection' => $collection,
                'section_key' => $safeSection,
                'file_path' => $mainPath,
                'responsive_paths' => ['md' => $mdPath],
                'disk' => $disk,
                'mime_type' => 'image/webp',
                'file_size' => strlen($mainBinary),
                'title' => $title,
                'caption' => $caption,
                'sort_order' => $nextOrder,
            ]);
        } finally {
            imagedestroy($sourceImage);
        }
    }

    /**
     * Unggah video latar (MP4/WebM) untuk sampul atau section undangan dengan verifikasi signature kontainer.
     */
    public function uploadVideo(
        Event $event,
        UploadedFile $file,
        MediaCollection $collection,
        ?string $sectionKey = null,
        ?string $title = null,
        ?string $caption = null,
    ): Media {
        if (! in_array($collection, [MediaCollection::Cover, MediaCollection::Background], true)) {
            throw ValidationException::withMessages([
                'file' => 'Upload video hanya didukung untuk Foto/Video Sampul dan Latar Belakang Section.',
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: '');
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();

        if (str_contains($originalName, '..') || ! in_array($ext, ['mp4', 'webm'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format video harus berupa MP4 atau WebM yang valid.',
            ]);
        }

        $allowedMimes = ['video/mp4', 'application/mp4', 'video/webm', 'video/x-matroska', 'application/octet-stream'];
        if ($mime !== '' && ! in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => 'Tipe MIME video tidak didukung. Gunakan file MP4 atau WebM.',
            ]);
        }

        $realPath = $file->getRealPath();
        $head = is_string($realPath) && $realPath !== '' ? (string) @file_get_contents($realPath, false, null, 0, 512) : '';

        if (! $this->isValidVideoHeader($head, $ext)) {
            throw ValidationException::withMessages([
                'file' => 'Header file video MP4/WebM tidak valid atau mengandung konten berbahaya.',
            ]);
        }

        $disk = 'public';
        $safeSection = $sectionKey !== null ? preg_replace('/[^a-z0-9_-]/i', '', $sectionKey) : null;
        $baseDir = "events/{$event->id}/{$collection->value}";
        $filename = Str::uuid().'.'.$ext;
        $path = $file->storeAs($baseDir, $filename, $disk);

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'file' => 'Gagal menyimpan file video latar.',
            ]);
        }

        if ($collection === MediaCollection::Cover) {
            $existingSingle = Media::withoutGlobalScopes()
                ->where('event_id', $event->id)
                ->where('collection', MediaCollection::Cover)
                ->get();
            foreach ($existingSingle as $old) {
                $this->deleteMedia($old);
            }
        } elseif ($collection === MediaCollection::Background && $safeSection !== null) {
            $existingBg = Media::withoutGlobalScopes()
                ->where('event_id', $event->id)
                ->where('collection', MediaCollection::Background)
                ->where('section_key', $safeSection)
                ->get();
            foreach ($existingBg as $old) {
                $this->deleteMedia($old);
            }
        }

        $nextOrder = (int) Media::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->where('collection', $collection)
            ->max('sort_order') + 1;

        return Media::create([
            'organization_id' => $event->organization_id,
            'event_id' => $event->id,
            'type' => 'video',
            'collection' => $collection,
            'section_key' => $safeSection,
            'file_path' => $path,
            'responsive_paths' => null,
            'disk' => $disk,
            'mime_type' => $ext === 'webm' ? 'video/webm' : 'video/mp4',
            'file_size' => (int) $file->getSize(),
            'title' => $title,
            'caption' => $caption,
            'sort_order' => $nextOrder,
        ]);
    }

    /**
     * Unggah lagu MP3 untuk pemutar musik undangan dengan verifikasi magic bytes & anti-polyglot.
     */
    public function uploadMusic(Event $event, UploadedFile $file, string $title): Media
    {
        $currentCount = Media::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->where('collection', MediaCollection::Music)
            ->count();

        if ($currentCount >= self::MAX_MUSIC_TRACKS) {
            throw ValidationException::withMessages([
                'file' => 'Maksimal '.self::MAX_MUSIC_TRACKS.' lagu per event.',
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: '');
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();

        if (str_contains($originalName, '..') || $ext !== 'mp3' || ! in_array($mime, ['audio/mpeg', 'audio/mp3', 'application/octet-stream'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format musik harus berupa file MP3 yang valid.',
            ]);
        }

        $realPath = $file->getRealPath();
        $head = is_string($realPath) && $realPath !== '' ? (string) @file_get_contents($realPath, false, null, 0, 4096) : '';

        if (! $this->isValidMp3Header($head)) {
            throw ValidationException::withMessages([
                'file' => 'Header file audio MP3 tidak valid atau mengandung konten berbahaya.',
            ]);
        }

        $disk = 'public';
        $filename = Str::uuid().'.mp3';
        $path = $file->storeAs("events/{$event->id}/music", $filename, $disk);

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'file' => 'Gagal menyimpan file audio.',
            ]);
        }

        $nextOrder = (int) Media::withoutGlobalScopes()
            ->where('event_id', $event->id)
            ->where('collection', MediaCollection::Music)
            ->max('sort_order') + 1;

        return Media::create([
            'organization_id' => $event->organization_id,
            'event_id' => $event->id,
            'type' => 'audio',
            'collection' => MediaCollection::Music,
            'section_key' => null,
            'file_path' => $path,
            'responsive_paths' => null,
            'disk' => $disk,
            'mime_type' => 'audio/mpeg',
            'file_size' => (int) $file->getSize(),
            'title' => trim($title),
            'caption' => null,
            'sort_order' => $nextOrder,
        ]);
    }

    public function deleteMedia(Media $media): void
    {
        $disk = Storage::disk($media->disk ?: 'public');

        if ($media->file_path !== '' && ! str_starts_with($media->file_path, 'demo/') && $disk->exists($media->file_path)) {
            $disk->delete($media->file_path);
        }

        $variants = is_array($media->responsive_paths) ? $media->responsive_paths : [];
        foreach ($variants as $variantPath) {
            if (is_string($variantPath) && $variantPath !== '' && $disk->exists($variantPath)) {
                $disk->delete($variantPath);
            }
        }

        $media->delete();
    }

    private function isValidMp3Header(string $head): bool
    {
        if (strlen($head) < 4) {
            return false;
        }

        if ($this->containsForbiddenScriptSignature($head)) {
            return false;
        }

        if (str_starts_with($head, 'ID3')) {
            return true;
        }

        $b0 = ord($head[0]);
        $b1 = ord($head[1]);

        return $b0 === 0xFF && (($b1 & 0xE0) === 0xE0);
    }

    private function isValidVideoHeader(string $head, string $ext): bool
    {
        if (strlen($head) < 8 || $this->containsForbiddenScriptSignature($head)) {
            return false;
        }

        if ($ext === 'mp4') {
            return substr($head, 4, 4) === 'ftyp';
        }

        if ($ext === 'webm') {
            return str_starts_with($head, "\x1A\x45\xDF\xA3");
        }

        return false;
    }

    private function containsForbiddenScriptSignature(string $head): bool
    {
        $lower = strtolower($head);
        foreach (['<?php', '<script', '<svg', '<html', '<!doctype'] as $forbidden) {
            if (str_contains($lower, $forbidden)) {
                return true;
            }
        }

        return false;
    }

    private function encodeResizedWebp(\GdImage $source, int $maxWidth, int $quality): string
    {
        $origW = imagesx($source);
        $origH = imagesy($source);

        if ($origW > $maxWidth && $origW > 0) {
            $targetW = $maxWidth;
            $targetH = max(1, (int) round(($origH / $origW) * $targetW));
        } else {
            $targetW = max(1, $origW);
            $targetH = max(1, $origH);
        }

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        ob_start();
        imagewebp($canvas, null, $quality);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return $binary;
    }
}
