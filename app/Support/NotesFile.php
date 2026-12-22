<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * The small text file the demo keeps on a disk: the Site's own folder or its S3 bucket.
 */
class NotesFile
{
    public const PATH = 'demo/notes.txt';

    /** How many lines the demo keeps in the file. */
    private const KEEP_LINES = 50;

    public function __construct(private Filesystem $disk) {}

    /**
     * Adds a line with the time.
     */
    public function append(): bool
    {
        $lines = array_slice([...$this->lines(), 'Written at '.now('UTC')->format('Y-m-d H:i:s T')], -self::KEEP_LINES);

        return $this->disk->put(self::PATH, implode("\n", $lines)."\n");
    }

    /**
     * @return array{lines: int, last_line: ?string}
     */
    public function summary(): array
    {
        $lines = $this->lines();

        return ['lines' => count($lines), 'last_line' => $lines === [] ? null : end($lines)];
    }

    /**
     * @return list<string>
     */
    private function lines(): array
    {
        if (! $this->disk->exists(self::PATH)) {
            return [];
        }

        return array_values(array_filter(explode("\n", (string) $this->disk->get(self::PATH))));
    }
}
