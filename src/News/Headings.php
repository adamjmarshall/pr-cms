<?php

namespace AdamMarshall\FilamentCms\News;

use Illuminate\Support\Str;

/**
 * Finds the main headings in a post and gives each an ID, so a list can link to them. They can
 * be heading blocks or typed into text. Subheadings are left out.
 */
class Headings
{
    /** @var array<array{type: string, data: array<string, mixed>}> The blocks, with an ID on each heading. */
    public readonly array $blocks;

    /** @var array<array{id: string, text: string}> */
    protected array $headings = [];

    /**
     * @param  array<array{type: string, data: array<string, mixed>}>  $blocks
     */
    public function __construct(array $blocks)
    {
        $this->blocks = array_map(fn (array $block): array => match ($block['type'] ?? null) {
            'heading' => $this->headingBlock($block),
            'rich_text' => $this->textBlock($block),
            default => $block,
        }, array_values($blocks));
    }

    /**
     * @return array<array{id: string, text: string}>
     */
    public function all(): array
    {
        return $this->headings;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    protected function headingBlock(array $block): array
    {
        if (($block['data']['level'] ?? 'h2') === 'h2' && filled($text = $block['data']['text'] ?? null)) {
            $block['data']['id'] = $this->add($text);
        }

        return $block;
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    protected function textBlock(array $block): array
    {
        if (is_string($body = $block['data']['body'] ?? null)) {
            $block['data']['body'] = preg_replace_callback('~<h2(\s[^>]*)?>(.*?)</h2>~is', function (array $match): string {
                $text = Str::squish(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5));

                if ($text === '') {
                    return $match[0];
                }

                $attributes = preg_replace('~\sid\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $match[1] ?? '');

                return '<h2 id="'.$this->add($text).'"'.$attributes.'>'.$match[2].'</h2>';
            }, $body) ?? $body;
        }

        return $block;
    }

    protected function add(string $text): string
    {
        $base = Str::slug($text) ?: 'section';
        $id = $base;

        for ($number = 2; in_array($id, array_column($this->headings, 'id'), true); $number++) {
            $id = "{$base}-{$number}";
        }

        $this->headings[] = ['id' => $id, 'text' => $text];

        return $id;
    }
}
