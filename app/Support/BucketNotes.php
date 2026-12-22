<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The demo's file in the Site's S3 bucket, which the Storage Service sets up.
 */
class BucketNotes
{
    /**
     * Whether FILESYSTEM_DISK is s3, which setting up Storage in the Console does.
     */
    public function isSetUp(): bool
    {
        return config('filesystems.default') === 's3';
    }

    public function append(): void
    {
        $this->file()->append();
    }

    /**
     * What the Storage Service card shows, or why the bucket couldn't be read.
     *
     * @return array{is_set_up: bool, bucket: ?string, lines: int, last_line: ?string, problem: ?string}
     */
    public function summary(): array
    {
        $summary = [
            'is_set_up' => $this->isSetUp(),
            'bucket' => config('filesystems.disks.s3.bucket') ?: null,
            'lines' => 0,
            'last_line' => null,
            'problem' => null,
        ];

        if (! $summary['is_set_up']) {
            return $summary;
        }

        try {
            return [...$summary, ...$this->file()->summary()];
        } catch (Throwable $e) {
            report($e);

            return [...$summary, 'problem' => "The bucket couldn't be read. The Site's log says why."];
        }
    }

    private function file(): NotesFile
    {
        return new NotesFile(Storage::disk('s3'));
    }
}
