<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventImageService
{
    private const FULL_WIDTH = 1200;

    private const FULL_HEIGHT = 675;

    private const THUMB_WIDTH = 400;

    private const THUMB_HEIGHT = 225;

    private const MIN_WIDTH = 800;

    private const MIN_HEIGHT = 450;

    /**
     * Проверяет реальное содержимое изображения (GD), обрезает 16:9 по центру
     * и сохраняет 1200x675 и 400x225 в WebP на диск public.
     *
     * @throws ValidationException
     */
    public function storeUploadedImage(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось прочитать загруженный файл изображения.',
            ]);
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            throw ValidationException::withMessages([
                'image' => 'Файл не является корректным изображением (допускаются JPEG, PNG или WebP).',
            ]);
        }

        [$srcWidth, $srcHeight, $imageType] = $info;

        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([
                'image' => 'Поддерживаются только изображения форматов JPEG, PNG или WebP.',
            ]);
        }

        if ($srcWidth < self::MIN_WIDTH || $srcHeight < self::MIN_HEIGHT) {
            throw ValidationException::withMessages([
                'image' => 'Минимальный размер изображения — 800×450 пикселей.',
            ]);
        }

        $source = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
        };

        if ($source === false) {
            throw ValidationException::withMessages([
                'image' => 'Не удалось декодировать изображение. Проверьте целостность файла.',
            ]);
        }

        try {
            $baseName = (string) Str::uuid();
            $fullRelative = "events/{$baseName}.webp";
            $thumbRelative = "events/{$baseName}_thumb.webp";

            $fullBinary = $this->renderResizedWebp($source, $srcWidth, $srcHeight, self::FULL_WIDTH, self::FULL_HEIGHT);
            $thumbBinary = $this->renderResizedWebp($source, $srcWidth, $srcHeight, self::THUMB_WIDTH, self::THUMB_HEIGHT);

            $disk = Storage::disk('public');
            $disk->put($fullRelative, $fullBinary);
            $disk->put($thumbRelative, $thumbBinary);

            return 'storage/'.$fullRelative;
        } finally {
            imagedestroy($source);
        }
    }

    public function deleteEventImages(?string $imagePath): void
    {
        if (! $imagePath || ! str_starts_with($imagePath, 'storage/events/')) {
            return;
        }

        $disk = Storage::disk('public');
        $relativeFull = substr($imagePath, strlen('storage/'));
        $relativeThumb = preg_replace('/\.webp$/', '_thumb.webp', $relativeFull);

        if ($disk->exists($relativeFull)) {
            $disk->delete($relativeFull);
        }

        if ($relativeThumb && $disk->exists($relativeThumb)) {
            $disk->delete($relativeThumb);
        }
    }

    public static function previewUrl(Event $event): string
    {
        if ($event->image_path) {
            if (str_starts_with($event->image_path, 'storage/events/')) {
                $thumbPath = preg_replace('/\.webp$/', '_thumb.webp', $event->image_path);
                if ($thumbPath && file_exists(public_path($thumbPath))) {
                    return asset($thumbPath);
                }
            }

            return asset($event->image_path);
        }

        return asset(self::placeholderPath($event->direction?->slug));
    }

    public static function fullUrl(Event $event): string
    {
        if ($event->image_path) {
            return asset($event->image_path);
        }

        return asset(self::placeholderPath($event->direction?->slug));
    }

    public static function placeholderPath(?string $directionSlug): string
    {
        return match ($directionSlug) {
            'parks' => 'assets/images/event-park.jpg',
            'rivers' => 'assets/images/event-river.jpg',
            'streets' => 'assets/images/event-street.jpg',
            'greening' => 'assets/images/event-greening.jpg',
            default => 'assets/images/hero.jpg',
        };
    }

    private function renderResizedWebp(\GdImage $source, int $srcWidth, int $srcHeight, int $targetWidth, int $targetHeight): string
    {
        $targetRatio = $targetWidth / $targetHeight;
        $srcRatio = $srcWidth / $srcHeight;

        if ($srcRatio > $targetRatio) {
            $cropHeight = $srcHeight;
            $cropWidth = (int) round($srcHeight * $targetRatio);
            $srcX = (int) floor(($srcWidth - $cropWidth) / 2);
            $srcY = 0;
        } else {
            $cropWidth = $srcWidth;
            $cropHeight = (int) round($srcWidth / $targetRatio);
            $srcX = 0;
            $srcY = (int) floor(($srcHeight - $cropHeight) / 2);
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagealphablending($canvas, true);

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            $targetWidth,
            $targetHeight,
            $cropWidth,
            $cropHeight
        );

        ob_start();
        imagewebp($canvas, null, 85);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return $binary;
    }
}
