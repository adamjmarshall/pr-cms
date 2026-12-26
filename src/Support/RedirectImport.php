<?php

namespace AdamMarshall\FilamentCms\Support;

use AdamMarshall\FilamentCms\Models\Redirect;
use Illuminate\Support\Facades\DB;

/**
 * Adds redirects from a list of old and new addresses, in CSV or copied from a spreadsheet.
 */
class RedirectImport
{
    public int $created = 0;

    public int $updated = 0;

    /** @var array<int, string> Reasons, by line number. */
    public array $skipped = [];

    public static function run(string $list): static
    {
        $import = new static;

        DB::transaction(fn () => $import->import($list));

        return $import;
    }

    protected function import(string $list): void
    {
        $saved = Redirect::query()->get()->keyBy('from');
        $targets = $saved->map(fn (Redirect $redirect): string => $redirect->to)->all();
        $pending = [];

        foreach ($this->rows($list) as $line => [$from, $to, $type]) {
            $permanent = match (strtolower($type)) {
                '', '301', '308', 'permanent' => true,
                '302', '303', '307', 'temporary' => false,
                default => null,
            };

            // Loops are left until every row is known, as they may depend on each other.
            $problem = $permanent === null
                ? "\"{$type}\" isn't a type of redirect. Use permanent or temporary."
                : Redirect::problem($from, $to, fn (): ?string => null);

            if ($problem === null && isset($pending[Address::path($from)])) {
                $problem = 'This old address is in the list more than once, so only the first was used.';
            }

            if ($problem !== null) {
                $this->skipped[$line] = $problem;

                continue;
            }

            $pending[Address::path($from)] = [$line, $to, $permanent];
        }

        // Saving one row can stop another being a loop, so keep going until nothing changes.
        do {
            $progress = false;

            foreach ($pending as $from => [$line, $to, $permanent]) {
                if (Redirect::loops($from, $to, fn (string $path): ?string => $targets[$path] ?? null)) {
                    continue;
                }

                $redirect = $saved->get($from);
                $redirect === null ? $this->created++ : $this->updated++;
                ($redirect ?? new Redirect)->fill(compact('from', 'to', 'permanent'))->save();

                $targets[$from] = $to;
                unset($pending[$from]);
                $progress = true;
            }
        } while ($progress && $pending !== []);

        foreach ($pending as $from => [$line, $to]) {
            $this->skipped[$line] = Redirect::problem($from, $to, fn (string $path): ?string => $targets[$path] ?? null);
        }

        ksort($this->skipped);
    }

    /**
     * @return array<int, array{string, string, string}> Old address, new address and type, by line number.
     */
    protected function rows(string $list): array
    {
        // Excel may save in the Windows character set, or start the file with an invisible mark.
        $list = mb_check_encoding($list, 'UTF-8') ? $list : mb_convert_encoding($list, 'UTF-8', 'Windows-1252');
        $list = preg_replace('/^\x{FEFF}/u', '', $list);

        $rows = [];

        foreach (preg_split('/\R/', $list) as $index => $text) {
            if (trim($text, " \t,;") === '') {
                continue;
            }

            $delimiter = collect(["\t", ',', ';'])->first(fn (string $delimiter): bool => str_contains($text, $delimiter), ',');
            $cells = array_map(trim(...), str_getcsv($text, $delimiter, '"', ''));
            $row = [$cells[0] ?? '', $cells[1] ?? '', $cells[2] ?? ''];

            // Column headings.
            if ($rows === [] && $this->skipped === [] && ! preg_match('~^(/|https?://)~i', $row[0]) && ! Address::isPage($row[1])) {
                continue;
            }

            $rows[$index + 1] = $row;
        }

        return $rows;
    }
}
