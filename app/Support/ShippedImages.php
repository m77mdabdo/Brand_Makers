<?php

namespace App\Support;

/**
 * Photographs that ship with the site, in public/images.
 *
 * Each one is stored at several widths (images/{key}-{width}.webp) so the
 * browser downloads the smallest file that is still sharp on the
 * visitor's screen. public/images/manifest.json records, per key, the
 * widths that exist and the original aspect ratio, so every <img> gets
 * real width/height attributes and the page never jumps while it loads.
 *
 * An image an admin uploads in the dashboard always wins over these:
 * they are the site's defaults, not its only option.
 */
class ShippedImages
{
    /** @var array<string, array{width: int, height: int, widths: list<int>}>|null */
    private static ?array $manifest = null;

    /**
     * @return array{width: int, height: int, widths: list<int>, srcset: string, src: string}|null
     */
    public static function get(string $key): ?array
    {
        $entry = self::manifest()[$key] ?? null;

        if ($entry === null || $entry['widths'] === []) {
            return null;
        }

        $srcset = collect($entry['widths'])
            ->map(fn (int $width) => asset("images/{$key}-{$width}.webp")." {$width}w")
            ->implode(', ');

        // The fallback src is a mid-size file, not the largest: it is what
        // a browser without srcset support (or a crawler) fetches.
        $fallback = collect($entry['widths'])->first(fn (int $width) => $width >= 1200) ?? max($entry['widths']);

        return [
            'width' => $entry['width'],
            'height' => $entry['height'],
            'widths' => $entry['widths'],
            'srcset' => $srcset,
            'src' => asset("images/{$key}-{$fallback}.webp"),
        ];
    }

    public static function has(string $key): bool
    {
        return self::get($key) !== null;
    }

    /**
     * @return array<string, array{width: int, height: int, widths: list<int>}>
     */
    private static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        $path = public_path('images/manifest.json');

        return self::$manifest = is_file($path)
            ? (json_decode((string) file_get_contents($path), true) ?: [])
            : [];
    }

    /** For tests: forget the cached manifest. */
    public static function flush(): void
    {
        self::$manifest = null;
    }
}
