<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\RedirectFactory;
use AdamMarshall\FilamentCms\Support\Address;
use Closure;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    protected $table = 'cms_redirects';

    protected $fillable = [
        'from',
        'to',
        'permanent',
    ];

    protected $attributes = [
        'permanent' => true,
    ];

    protected function casts(): array
    {
        return [
            'permanent' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Always stored in the same form, so visitors' addresses can be looked up directly.
        static::saving(function (self $redirect): void {
            $redirect->from = Address::path($redirect->from);
            $redirect->to = trim($redirect->to);
        });
    }

    public static function findFor(string $address): ?static
    {
        $path = Address::path($address);

        return $path === null ? null : static::query()->where('from', $path)->first();
    }

    /**
     * What's wrong with a redirect, in words for an editor, or null if it's fine to save.
     *
     * @param  Closure(string): ?string  $lookup  Finds where a path already redirects to.
     */
    public static function problem(?string $from, ?string $to, Closure $lookup): ?string
    {
        $path = Address::path($from);

        return match (true) {
            str_contains($from ?? '', '?') => 'Addresses with a question mark can\'t be redirected.',
            $path === null => 'The home page can\'t be redirected.',
            mb_strlen($path) > 255 => 'The old address is too long.',
            ! Address::isPage($to) => 'The new address must start with https://, or with / if it\'s on this website.',
            mb_strlen($to) > 2048 => 'The new address is too long.',
            static::loops($path, $to, $lookup) => 'This would send visitors round in a loop, because the new address leads back to the old one.',
            default => null,
        };
    }

    /**
     * Whether following redirects from the new address ever comes back to somewhere it has been.
     *
     * @param  Closure(string): ?string  $lookup
     */
    public static function loops(string $from, string $to, Closure $lookup): bool
    {
        $seen = [$from => true];

        while (($path = Address::localPath($to)) !== null) {
            if (isset($seen[$path])) {
                return true;
            }

            $seen[$path] = true;
            $to = $lookup($path);

            if ($to === null) {
                return false;
            }
        }

        return false;
    }

    /**
     * @return Closure(string): ?string
     */
    public static function savedLookup(?self $except = null): Closure
    {
        return fn (string $path): ?string => static::query()
            ->where('from', $path)
            ->when($except?->exists, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->value('to');
    }

    /**
     * Keeps a page's old address working after it moves.
     */
    public static function pageMoved(string $oldUrl, string $newUrl): void
    {
        $old = Address::path($oldUrl);
        $new = Address::path($newUrl);

        if ($old === $new || $old === null || mb_strlen($old) > 255) {
            return;
        }

        // The page is there now, so a redirect away from it could only cause a loop.
        static::query()->where('from', $new)->delete();

        $new ??= '/';

        // Anything already sent to the old address goes straight to the new one.
        static::query()->where('to', 'like', "%{$old}%")->get()
            ->filter(fn (self $redirect): bool => Address::localPath($redirect->to) === $old)
            ->each(function (self $redirect) use ($new): void {
                preg_match('/[?#].*$/', $redirect->to, $suffix);
                $redirect->update(['to' => $new.($suffix[0] ?? '')]);
            });

        static::query()->updateOrCreate(['from' => $old], ['to' => $new, 'permanent' => true]);
    }

    protected static function newFactory(): RedirectFactory
    {
        return RedirectFactory::new();
    }
}
