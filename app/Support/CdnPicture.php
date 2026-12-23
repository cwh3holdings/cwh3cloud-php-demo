<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The demo's picture in the public/ folder of the Site's S3 bucket, which the CDN Service serves.
 */
class CdnPicture
{
    private const FOLDER = 'public/demo';

    /**
     * Whether files have a CDN address, which setting up the CDN in the Console puts in AWS_URL.
     */
    public function isSetUp(): bool
    {
        return config('filesystems.default') === 's3' && filled(config('filesystems.disks.s3.url'));
    }

    /**
     * Saves a new picture with the time on it and deletes the ones before it.
     *
     * The CDN keeps each file for a day, so every picture gets a name of its own.
     */
    public function publish(): void
    {
        $older = $this->disk()->files(self::FOLDER);
        $path = self::FOLDER.'/picture-'.now('UTC')->format('Ymd-His').'.svg';

        $this->disk()->put($path, $this->draw(), ['ContentType' => 'image/svg+xml']);
        $this->disk()->delete(array_values(array_diff($older, [$path])));
    }

    /**
     * What the CDN Service card shows, or why the bucket couldn't be read.
     *
     * @return array{is_set_up: bool, base_url: ?string, picture_url: ?string, problem: ?string}
     */
    public function summary(): array
    {
        $summary = ['is_set_up' => $this->isSetUp(), 'base_url' => null, 'picture_url' => null, 'problem' => null];

        if (! $summary['is_set_up']) {
            return $summary;
        }

        $summary['base_url'] = config('filesystems.disks.s3.url');

        try {
            // The names hold the time, so the last one is the newest...
            $newest = collect($this->disk()->files(self::FOLDER))->sort()->last();

            return [...$summary, 'picture_url' => $newest === null ? null : $this->disk()->url($newest)];
        } catch (Throwable $e) {
            report($e);

            return [...$summary, 'problem' => "The bucket couldn't be read. The Site's log says why."];
        }
    }

    private function draw(): string
    {
        $time = now('UTC')->format('Y-m-d H:i:s T');

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="320" height="120" viewBox="0 0 320 120" font-family="sans-serif" text-anchor="middle">
                <rect width="320" height="120" fill="#14532d"/>
                <text x="160" y="54" font-size="20" font-weight="bold" fill="#ffffff">Served by the CDN</text>
                <text x="160" y="82" font-size="14" fill="#dbf5e7">Published {$time}</text>
            </svg>

            SVG;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('s3');
    }
}
