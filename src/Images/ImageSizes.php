<?php

namespace AdamMarshall\FilamentCms\Images;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Measures an uploaded image and makes smaller WebP copies of it, so phones don't have to
 * download the original. If the server can't, the image still works without them.
 */
class ImageSizes
{
    public const WIDTHS = [400, 800, 1200, 1600, 2400];

    /** Large enough for a 48 megapixel phone photo. More would need too much of the server's memory. */
    public const MAX_MEGAPIXELS = 60;

    protected const QUALITY = 80;

    /**
     * @return array{width: ?int, height: ?int, sizes: array<array{width: int, file: string}>}
     */
    public static function make(string $file): array
    {
        $result = ['width' => null, 'height' => null, 'sizes' => []];
        $contents = Storage::disk(config('filament-cms.disk'))->get($file);
        $info = $contents ? @getimagesizefromstring($contents) : false;

        if (! $info) {
            return $result;
        }

        [$width, $height, $type] = $info;
        $orientation = $type === IMAGETYPE_JPEG ? static::orientation($contents) : 1;

        // Photos taken on their side are turned upright by browsers, so the size they're shown at swaps.
        [$result['width'], $result['height']] = $orientation >= 5 ? [$height, $width] : [$width, $height];

        if (! static::canResize($width, $height, $type)) {
            return $result;
        }

        $memoryLimit = ini_get('memory_limit');

        try {
            if (static::allowMemoryFor($width, $height)) {
                $result['sizes'] = static::copies($contents, $file, $orientation);
            }
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            @ini_set('memory_limit', $memoryLimit);
        }

        return $result;
    }

    /**
     * @return array<array{width: int, file: string}>
     */
    protected static function copies(string $contents, string $file, int $orientation): array
    {
        $image = @imagecreatefromstring($contents);

        if (! $image) {
            return []; // Such as an animated WebP, which GD can't read.
        }

        $isSideways = $orientation >= 5;
        $fullWidth = $isSideways ? imagesy($image) : imagesx($image);
        $fullHeight = $isSideways ? imagesx($image) : imagesy($image);

        // An image between two sizes also gets a copy at its own width, so no detail is lost.
        $widths = array_unique([
            min($fullWidth, max(self::WIDTHS)),
            ...array_reverse(array_filter(self::WIDTHS, fn (int $width): bool => $width < $fullWidth)),
        ]);

        $disk = Storage::disk(config('filament-cms.disk'));
        $directory = trim(dirname($file), './').'/sizes/'.Str::random(20);
        $sizes = [];

        foreach ($widths as $index => $width) {
            $height = max(1, (int) round($fullHeight * $width / $fullWidth));

            // Each copy is made from the one before, which is much quicker than from the original.
            // The first is turned upright once it's smaller, to save memory.
            $image = $index === 0
                ? static::turnUpright($isSideways ? static::resize($image, $height, $width) : static::resize($image, $width, $height), $orientation)
                : static::resize($image, $width, $height);

            ob_start();

            try {
                $isMade = imagewebp($image, null, self::QUALITY);
            } finally {
                $webp = ob_get_clean();
            }

            $path = ltrim("{$directory}-{$width}.webp", '/');

            if ($isMade && $webp && $disk->put($path, $webp, 'public')) {
                $sizes[] = ['width' => $width, 'file' => $path];
            }
        }

        return $sizes;
    }

    protected static function resize(GdImage $image, int $width, int $height): GdImage
    {
        $copy = imagecreatetruecolor($width, $height);

        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $copy;
    }

    protected static function turnUpright(GdImage $image, int $orientation): GdImage
    {
        $image = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, -90, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        return $image;
    }

    /**
     * The EXIF orientation, from 1 (upright) to 8. Copies lose this, so have to be turned.
     */
    protected static function orientation(string $contents): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, $contents);
        rewind($stream);

        $orientation = (int) ((@exif_read_data($stream) ?: [])['Orientation'] ?? 1);
        fclose($stream);

        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    protected static function canResize(int $width, int $height, int $type): bool
    {
        return function_exists('imagewebp')
            // Without this, photos taken on their side would have copies the wrong way round.
            && ($type !== IMAGETYPE_JPEG || function_exists('exif_read_data'))
            && $width * $height <= self::MAX_MEGAPIXELS * 1_000_000;
    }

    /**
     * Running out of memory can't be caught, so make sure there's room before starting.
     */
    protected static function allowMemoryFor(int $width, int $height): bool
    {
        $largestCopy = max(self::WIDTHS) ** 2 * max(1, $height / $width, $width / $height);
        $needed = (int) (memory_get_usage(true) + 6 * $width * $height + 10 * min($largestCopy, $width * $height) + 32 * 1024 ** 2);
        $limit = ini_parse_quantity(ini_get('memory_limit'));

        return $limit < 0 || $limit >= $needed || @ini_set('memory_limit', (string) $needed) !== false;
    }
}
