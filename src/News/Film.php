<?php

namespace AdamMarshall\FilamentCms\News;

/**
 * A film on another website. YouTube and Vimeo films can be played on the page, and anything
 * else can only be linked to.
 */
class Film
{
    protected function __construct(
        public readonly string $url,
        protected readonly ?string $player = null,
    ) {}

    /**
     * Null if there isn't one, or it isn't a web address.
     */
    public static function from(?string $url): ?self
    {
        $url = trim($url ?? '');

        return preg_match('~^https?://[^\s/?#]+\S*$~iD', $url)
            ? new self($url, static::youTubePlayer($url) ?? static::vimeoPlayer($url))
            : null;
    }

    /**
     * The address for an iframe, or null if it can't be played on the page.
     */
    public function embedUrl(): ?string
    {
        return $this->player;
    }

    protected static function youTubePlayer(string $url): ?string
    {
        [$host, $path, $query] = static::parts($url);

        $id = match ($host) {
            'youtu.be' => preg_match('~^/([\w-]{11})(?:/|$)~', $path, $match) ? $match[1] : null,
            'youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com' => match (true) {
                rtrim($path, '/') === '/watch' => $query['v'] ?? null,
                preg_match('~^/(?:embed|shorts|live|v)/([\w-]{11})(?:/|$)~', $path, $match) === 1 => $match[1],
                default => null,
            },
            default => null,
        };

        if (! is_string($id) || ! preg_match('/^[\w-]{11}$/D', $id)) {
            return null;
        }

        $start = static::seconds($query['t'] ?? $query['start'] ?? null);

        // This address doesn't set cookies until the film is played.
        return "https://www.youtube-nocookie.com/embed/{$id}".($start ? "?start={$start}" : '');
    }

    protected static function vimeoPlayer(string $url): ?string
    {
        [$host, $path, $query] = static::parts($url);

        if (! in_array($host, ['vimeo.com', 'player.vimeo.com'], true)
            || ! preg_match('~^/(?:video/|channels/[^/]+/|groups/[^/]+/videos/)?(\d+)(?:/([0-9a-f]+))?/?$~', $path, $match)) {
            return null;
        }

        // Unlisted films can only be played with the code from their address.
        $code = $match[2] ?? $query['h'] ?? null;
        $code = is_string($code) && ctype_xdigit($code) ? "&h={$code}" : '';

        return "https://player.vimeo.com/video/{$match[1]}?dnt=1{$code}";
    }

    /**
     * @return array{string, string, array<string, mixed>}
     */
    protected static function parts(string $url): array
    {
        $parts = parse_url($url) ?: [];
        parse_str($parts['query'] ?? '', $query);

        return [preg_replace('/^www\./', '', strtolower($parts['host'] ?? '')), $parts['path'] ?? '', $query];
    }

    /**
     * Start times are shared as "90", "90s" or "1h2m3s".
     */
    protected static function seconds(mixed $time): int
    {
        if (! is_string($time) || ! preg_match('/^(?:(\d{1,3})h)?(?:(\d{1,4})m)?(?:(\d{1,6})s?)?$/D', $time, $match)) {
            return 0;
        }

        return (int) ($match[1] ?? 0) * 3600 + (int) ($match[2] ?? 0) * 60 + (int) ($match[3] ?? 0);
    }
}
