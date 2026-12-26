<?php

namespace AdamMarshall\FilamentCms\Support;

use Closure;

/**
 * Checks and compares the web addresses editors type in.
 */
class Address
{
    /**
     * Whether it's an address on this website starting with "/", or a full one.
     */
    public static function isPage(?string $address): bool
    {
        // "//" and "/\" would leave the website while looking like one of its own addresses.
        return preg_match('~^(/(?![/\\\\])|https?://[^\s/?#]+)\S*$~iD', $address ?? '') === 1;
    }

    /**
     * As above, but also anything else that's safe to put in a link.
     */
    public static function isLink(?string $address): bool
    {
        return static::isPage($address)
            || preg_match('~^(#|mailto:|tel:)\S+$~iD', $address ?? '') === 1;
    }

    public static function linkRule(): Closure
    {
        return fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (! static::isLink($value)) {
                $fail('Enter a full address starting with https://, or one on this website starting with /.');
            }
        };
    }

    /**
     * The part of an address after the domain, in a form that can be compared: "/about-us" for
     * "https://example.com/About-Us/?a=b". Null if there's nothing there.
     */
    public static function path(?string $address): ?string
    {
        $path = preg_replace('~^https?://[^/?#]*~i', '', trim($address ?? ''));
        $path = trim(rawurldecode(preg_split('/[?#]/', $path)[0]), "/ \t");

        // Text that isn't valid would be refused by some databases.
        if (! mb_check_encoding($path, 'UTF-8')) {
            return null;
        }

        return $path === '' ? null : '/'.mb_strtolower($path);
    }

    /**
     * The same, but null for addresses on other websites.
     */
    public static function localPath(?string $address): ?string
    {
        $host = parse_url($address ?? '', PHP_URL_HOST);

        if (! $host) {
            return static::path($address);
        }

        $withoutWww = fn (?string $host): string => preg_replace('/^www\./', '', strtolower($host ?? ''));

        return in_array($withoutWww($host), [
            $withoutWww(parse_url(config('app.url') ?? '', PHP_URL_HOST) ?: null),
            $withoutWww(request()->getHost()),
        ], true) ? static::path($address) : null;
    }
}
