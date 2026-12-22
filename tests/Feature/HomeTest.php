<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_the_home_page_shows_the_demo(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('/favicon.svg', escape: false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Demo')
                ->where('visits', 0)
                ->where('jobs_waiting', 0)
                ->where('jobs_failed', 0)
                ->where('build', null)
                ->where('versions.php', PHP_VERSION)
                ->has('storage.lines')
                ->etc());
    }

    public function test_the_page_shows_the_build_it_runs(): void
    {
        File::partialMock()->shouldReceive('exists')->with(base_path('build.json'))->andReturn(true)
            ->shouldReceive('get')->with(base_path('build.json'))
            ->andReturn('{"commit": "abc123", "built_at": "2026-12-22T00:00:00Z", "kind": "php"}');

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('build', ['commit' => 'abc123', 'built_at' => '2026-12-22T00:00:00Z'])
                ->etc());
    }

    public function test_errors_show_the_error_page(): void
    {
        $this->get('/nothing-here')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Error')->where('error.status', 404)->etc());
    }

    public function test_an_expired_page_goes_back_instead_of_failing(): void
    {
        $this->app->make('router')->post('/expired', fn () => abort(419))->middleware('web');

        $this->from('/login')->post('/expired')->assertRedirect('/login')->assertSessionHas('status');
    }
}
