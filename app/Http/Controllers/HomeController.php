<?php

namespace App\Http\Controllers;

use App\Enums\DemoEventKind;
use App\Models\DemoEvent;
use App\Support\BucketNotes;
use App\Support\CdnPicture;
use App\Support\DemoMail;
use App\Support\LiveUpdates;
use App\Support\NotesFile;
use App\Support\SchedulerStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Shows the demo page with what each feature has done so far.
     *
     * Everything is a closure, so a button and the page's regular checks read only what they ask
     * for, not the S3 bucket each time.
     */
    public function __invoke(
        Request $request,
        SchedulerStatus $scheduler,
        BucketNotes $bucket,
        CdnPicture $cdn,
        DemoMail $email,
        LiveUpdates $updates,
    ): Response {
        return Inertia::render('Demo', [
            'signed_in_as' => fn () => $request->user()?->email,
            'build' => fn () => $this->build(),
            'environment' => fn () => app()->environment(),
            'debug' => fn () => (bool) config('app.debug'),
            'app_url' => fn () => config('app.url'),
            'host' => fn () => $request->getHttpHost(),
            'versions' => fn () => ['php' => PHP_VERSION, 'laravel' => app()->version()],
            'visits' => fn () => DemoEvent::countOf(DemoEventKind::Visit),
            'last_visit_at' => fn () => $this->latestAt(DemoEventKind::Visit),
            'scheduler' => fn () => $scheduler->summary(),
            'jobs_succeeded' => fn () => DemoEvent::countOf(DemoEventKind::JobSucceeded),
            'last_job_at' => fn () => $this->latestAt(DemoEventKind::JobSucceeded),
            'jobs_waiting' => fn () => DB::table('jobs')->count(),
            'jobs_failed' => fn () => DB::table('failed_jobs')->count(),
            'storage' => fn () => (new NotesFile(Storage::disk('local')))->summary(),
            'bucket' => fn () => $bucket->summary(),
            'cdn' => fn () => $cdn->summary(),
            'email' => fn () => $email->summary(),
            'realtime' => fn () => $updates->summary(),
        ]);
    }

    private function latestAt(DemoEventKind $kind): ?string
    {
        return DemoEvent::latestOf($kind)?->created_at->toISOString();
    }

    /**
     * What build.json in the live Release says about its Build. Locally there is none.
     *
     * @return ?array{commit: ?string, built_at: ?string}
     */
    private function build(): ?array
    {
        $path = base_path('build.json');
        $build = File::exists($path) ? json_decode(File::get($path), true) : null;

        return is_array($build)
            ? ['commit' => $build['commit'] ?? null, 'built_at' => $build['built_at'] ?? null]
            : null;
    }
}
