<?php

namespace Tests\Feature;

use App\Enums\DemoEventKind;
use App\Events\DemoUpdateSent;
use App\Jobs\DemoJob;
use App\Mail\DemoEmail;
use App\Models\DemoEvent;
use App\Models\User;
use App\Support\NotesFile;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class DemoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->actingAs(User::factory()->create())->from('/');
    }

    public function test_adding_a_row_saves_it_and_shows_it(): void
    {
        $this->post('/demo/visits')->assertRedirect('/');

        $this->assertDatabaseCount('demo_events', 1);
        $this->assertPage(fn (Assert $page) => $page
            ->where('visits', 1)
            ->where('status', 'Added a row to the database.'));
    }

    public function test_the_queue_buttons_queue_a_job(): void
    {
        Queue::fake();

        $this->post('/demo/jobs')->assertRedirect('/');
        $this->post('/demo/jobs/failing')->assertRedirect('/');

        Queue::assertPushedTimes(DemoJob::class, 2);
        Queue::assertPushed(DemoJob::class, fn (DemoJob $job) => ! $job->shouldFail);
        Queue::assertPushed(DemoJob::class, fn (DemoJob $job) => $job->shouldFail);
    }

    public function test_the_worker_runs_both_jobs_and_the_page_counts_them(): void
    {
        Sleep::fake();
        config(['queue.default' => 'database']);

        $this->post('/demo/jobs');
        $this->post('/demo/jobs/failing');
        $this->assertPage(fn (Assert $page) => $page->where('jobs_waiting', 2));

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();

        $this->assertPage(fn (Assert $page) => $page
            ->where('jobs_waiting', 0)
            ->where('jobs_succeeded', 1)
            ->where('jobs_failed', 1)
            ->whereNot('last_job_at', null));
    }

    public function test_the_failing_demo_job_fails(): void
    {
        $this->assertThrows(fn () => DemoJob::dispatchSync(shouldFail: true), RuntimeException::class);

        $this->assertDatabaseCount('demo_events', 0);
    }

    public function test_the_error_button_answers_with_a_server_error(): void
    {
        config(['app.debug' => false]);

        $this->post('/demo/failures')
            ->assertServerError()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('error.status', 500)->etc());
    }

    public function test_the_log_button_comes_back_to_the_page(): void
    {
        $this->post('/demo/log-entries')->assertRedirect('/');
    }

    public function test_the_page_says_the_scheduler_is_running_after_a_recent_run(): void
    {
        $this->runScheduledTask('record-heartbeat');

        // One late or missed run isn't reported as stopped.
        $this->travel(110)->seconds();

        $this->assertPage(fn (Assert $page) => $page
            ->where('scheduler.state', 'running')
            ->where('scheduler.runs', 1));
    }

    public function test_the_page_says_the_scheduler_stopped_when_runs_are_missing(): void
    {
        $this->freezeSecond();
        $lastRunAt = now()->toISOString();
        $this->runScheduledTask('record-heartbeat');

        $this->travel(3)->minutes();
        $this->assertPage(fn (Assert $page) => $page
            ->where('scheduler.state', 'stopped')
            ->where('scheduler.last_run_at', $lastRunAt)
            ->where('scheduler.seconds_since_last_run', 180));

        $this->runScheduledTask('record-heartbeat');
        $this->assertPage(fn (Assert $page) => $page->where('scheduler.state', 'running'));
    }

    public function test_the_page_says_the_scheduler_never_ran(): void
    {
        $this->assertPage(fn (Assert $page) => $page
            ->where('scheduler.state', 'never_run')
            ->where('scheduler.runs', 0)
            ->where('scheduler.last_run_at', null));
    }

    public function test_pruning_deletes_only_rows_older_than_a_week(): void
    {
        $this->travel(-8)->days();
        DemoEvent::record(DemoEventKind::Visit);
        $this->travelBack();
        $recent = DemoEvent::record(DemoEventKind::Heartbeat);

        $this->runScheduledTask('prune-demo-events');

        $this->assertDatabaseCount('demo_events', 1);
        $this->assertModelExists($recent);
    }

    public function test_the_storage_button_writes_a_readable_time(): void
    {
        $this->post('/demo/storage-notes')->assertRedirect('/');

        $summary = (new NotesFile(Storage::disk('local')))->summary();
        $this->assertSame(1, $summary['lines']);
        $this->assertMatchesRegularExpression('/^Written at \d{4}-\d\d-\d\d \d\d:\d\d:\d\d UTC$/', $summary['last_line']);
    }

    public function test_the_storage_file_keeps_only_its_last_lines(): void
    {
        $disk = Storage::disk('local');
        $disk->put(NotesFile::PATH, implode("\n", range(1, 50))."\n");

        (new NotesFile($disk))->append();

        $this->assertSame(50, (new NotesFile($disk))->summary()['lines']);
        $this->assertStringStartsWith("2\n", $disk->get(NotesFile::PATH));
    }

    public function test_the_bucket_card_says_storage_is_not_set_up(): void
    {
        $s3 = Storage::fake('s3');

        $this->assertPage(fn (Assert $page) => $page->where('bucket.is_set_up', false));
        $this->post('/demo/bucket-notes')->assertRedirect('/');

        $s3->assertMissing(NotesFile::PATH);
    }

    public function test_the_bucket_button_writes_to_the_s3_disk(): void
    {
        $s3 = Storage::fake('s3');
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.bucket' => 'demo-bucket']);

        $this->post('/demo/bucket-notes')->assertRedirect('/');

        $s3->assertExists(NotesFile::PATH);
        Storage::disk('local')->assertMissing(NotesFile::PATH);
        $this->assertPage(fn (Assert $page) => $page
            ->where('bucket.is_set_up', true)
            ->where('bucket.bucket', 'demo-bucket')
            ->where('bucket.lines', 1)
            ->where('bucket.problem', null));
    }

    public function test_the_page_still_works_when_the_bucket_cant_be_read(): void
    {
        config(['filesystems.default' => 's3']);
        $s3 = Mockery::mock(Filesystem::class);
        $s3->shouldReceive('exists')->andThrow(new RuntimeException('Access denied'));
        Storage::set('s3', $s3);

        $this->post('/demo/bucket-notes')
            ->assertRedirect('/')
            ->assertSessionHas('status', "Couldn't write to the S3 bucket. The Site's log says why.");
        $this->assertPage(fn (Assert $page) => $page
            ->where('bucket.problem', "The bucket couldn't be read. The Site's log says why."));
    }

    public function test_the_cdn_card_says_the_cdn_is_not_set_up(): void
    {
        $s3 = Storage::fake('s3');
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.url' => null]);

        $this->assertPage(fn (Assert $page) => $page->where('cdn.is_set_up', false));
        $this->post('/demo/cdn-pictures')->assertRedirect('/');

        $this->assertSame([], $s3->allFiles());
    }

    public function test_the_cdn_button_replaces_the_picture_with_one_under_a_new_name(): void
    {
        $s3 = Storage::fake('s3', ['url' => 'https://cdn.example.com']);
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.url' => 'https://cdn.example.com']);
        $this->assertPage(fn (Assert $page) => $page->where('cdn.picture_url', null));

        $this->travelTo('2026-12-23 10:00:00');
        $this->post('/demo/cdn-pictures')->assertRedirect('/');
        $this->travelTo('2026-12-23 10:00:05');
        $this->post('/demo/cdn-pictures')->assertRedirect('/');

        $this->assertSame(['public/demo/picture-20261223-100005.svg'], $s3->allFiles());
        $this->assertPage(fn (Assert $page) => $page
            ->where('cdn.is_set_up', true)
            ->where('cdn.base_url', 'https://cdn.example.com')
            ->where('cdn.picture_url', 'https://cdn.example.com/public/demo/picture-20261223-100005.svg'));
    }

    public function test_the_page_still_works_when_the_cdn_folder_cant_be_read(): void
    {
        config(['filesystems.default' => 's3', 'filesystems.disks.s3.url' => 'https://cdn.example.com']);
        $s3 = Mockery::mock(Filesystem::class);
        $s3->shouldReceive('exists', 'files')->andThrow(new RuntimeException('Access denied'));
        Storage::set('s3', $s3);

        $this->post('/demo/cdn-pictures')
            ->assertRedirect('/')
            ->assertSessionHas('status', "Couldn't publish the picture. The Site's log says why.");
        $this->assertPage(fn (Assert $page) => $page
            ->where('cdn.problem', "The bucket couldn't be read. The Site's log says why."));
    }

    public function test_the_email_button_sends_nothing_until_email_is_set_up(): void
    {
        Mail::fake();

        $this->assertPage(fn (Assert $page) => $page->where('email.is_set_up', false));
        $this->post('/demo/emails')->assertRedirect('/');

        Mail::assertNothingOutgoing();
        $this->assertDatabaseCount('demo_events', 0);
    }

    public function test_the_email_button_emails_only_the_signed_in_person(): void
    {
        Mail::fake();
        config(['mail.default' => 'ses', 'mail.from.address' => 'noreply@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/demo/emails', ['email' => 'stranger@example.com'])->assertRedirect('/');

        Mail::assertSentCount(1);
        Mail::assertSent(DemoEmail::class, fn (DemoEmail $mail) => $mail->hasTo($user->email) && count($mail->to) === 1);
        $this->assertPage(fn (Assert $page) => $page
            ->where('email.is_set_up', true)
            ->where('email.from', 'noreply@example.com')
            ->where('email.sent', 1)
            ->whereNot('email.last_sent_at', null));
    }

    public function test_the_demo_email_renders(): void
    {
        (new DemoEmail)->assertSeeInHtml('The Email Service works')->assertSeeInText('Open the demo');
    }

    public function test_a_refused_email_is_explained_and_not_counted(): void
    {
        config(['mail.default' => 'ses']);
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Email address is not verified'));

        $this->post('/demo/emails')
            ->assertRedirect('/')
            ->assertSessionHas('status', "Couldn't send the email. The Site's log says why.");
        $this->assertDatabaseCount('demo_events', 0);
    }

    public function test_the_page_says_ses_is_in_its_sandbox_until_an_email_gets_through(): void
    {
        config(['mail.default' => 'ses']);
        $user = User::factory()->create(['email' => 'carl@example.com']);
        $this->actingAs($user);
        $refusal = 'Email address is not verified. The following identities failed the check in region US-EAST-1: Carl@example.com';
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException($refusal));

        $this->post('/demo/emails')
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Amazon SES refused the email, because your AWS account is still in its sandbox.');
        $this->assertPage(fn (Assert $page) => $page
            ->where('email.refused_by_sandbox', true)
            ->where('email.sent', 0));

        DemoEvent::record(DemoEventKind::EmailSent);
        $this->assertPage(fn (Assert $page) => $page->where('email.refused_by_sandbox', false));
    }

    public function test_an_unverified_sender_isnt_blamed_on_the_sandbox(): void
    {
        config(['mail.default' => 'ses']);
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException(
            'Email address is not verified. The following identities failed the check in region US-EAST-1: noreply@example.net'
        ));

        $this->post('/demo/emails')->assertSessionHas('status', "Couldn't send the email. The Site's log says why.");
        $this->assertPage(fn (Assert $page) => $page->where('email.refused_by_sandbox', false));
    }

    public function test_the_realtime_button_sends_nothing_until_realtime_is_on(): void
    {
        Event::fake([DemoUpdateSent::class]);

        $this->assertPage(fn (Assert $page) => $page->where('realtime.is_set_up', false));
        $this->post('/demo/live-updates')->assertRedirect('/');

        Event::assertNotDispatched(DemoUpdateSent::class);
    }

    public function test_the_realtime_button_sends_an_update_on_the_private_channel(): void
    {
        $this->turnOnRealtime();
        Event::fake([DemoUpdateSent::class]);

        $this->post('/demo/live-updates')
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Sent a live update to every open demo page.');

        Event::assertDispatched(DemoUpdateSent::class, fn (DemoUpdateSent $event) => $event->broadcastOn()->name === 'private-demo-updates');
    }

    public function test_the_page_gives_the_browser_the_reverb_key_but_never_the_secret(): void
    {
        $this->turnOnRealtime();

        $this->get('/')
            ->assertDontSee('demo-reverb-secret')
            ->assertInertia(fn (Assert $page) => $page
                ->where('realtime', [
                    'is_set_up' => true,
                    'key' => 'demo-reverb-key',
                    'endpoint' => 'https://demo.example.com:443',
                ])
                ->etc());
    }

    public function test_an_update_reverb_doesnt_take_is_explained(): void
    {
        // Nothing listens on this port.
        $this->turnOnRealtime(['host' => '127.0.0.1', 'port' => 9, 'scheme' => 'http', 'useTLS' => false]);

        $this->post('/demo/live-updates')
            ->assertRedirect('/')
            ->assertSessionHas('status', "Couldn't send the live update. The Site's log says why.");
    }

    public function test_only_signed_in_people_can_listen_to_live_updates(): void
    {
        $this->turnOnRealtime();
        // Channels are registered on the connection that was the default when the app started.
        require base_path('routes/channels.php');
        $listen = ['channel_name' => 'private-demo-updates', 'socket_id' => '123.456'];

        $this->post('/broadcasting/auth', $listen)->assertOk()->assertJsonStructure(['auth']);

        Auth::logout();
        $this->post('/broadcasting/auth', $listen)->assertForbidden();
    }

    public function test_the_buttons_are_limited(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->post('/demo/visits')->assertRedirect('/');
        }

        $this->post('/demo/visits')->assertTooManyRequests()->assertHeader('Retry-After');
        $this->withHeader('X-Inertia', 'true')
            ->post('/demo/visits')
            ->assertRedirect('/')
            ->assertSessionHas('status', 'That was a lot of button presses. Wait a minute, then try again.');
        $this->assertDatabaseCount('demo_events', 10);
    }

    /**
     * @param  array{host?: string, port?: int, scheme?: string, useTLS?: bool}  $options
     */
    private function turnOnRealtime(array $options = []): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb',
                'key' => 'demo-reverb-key',
                'secret' => 'demo-reverb-secret',
                'app_id' => '123456',
                'options' => $options + ['host' => 'demo.example.com', 'port' => 443, 'scheme' => 'https', 'useTLS' => true],
            ],
        ]);
    }

    private function assertPage(callable $check): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $check($page)->etc());
    }

    private function runScheduledTask(string $name): void
    {
        $task = collect($this->app->make(Schedule::class)->events())
            ->sole(fn ($event) => $event->description === $name);
        $task->run($this->app);
    }
}
