<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private const PASSWORD = 'a long enough password';

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/api/version')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Login'));
    }

    /** @return list<array{string}> */
    public static function buttons(): array
    {
        return [
            ['/demo/visits'], ['/demo/log-entries'], ['/demo/jobs'], ['/demo/jobs/failing'],
            ['/demo/storage-notes'], ['/demo/bucket-notes'], ['/demo/cdn-pictures'],
            ['/demo/emails'], ['/demo/live-updates'], ['/demo/failures'],
        ];
    }

    #[DataProvider('buttons')]
    public function test_guests_cant_use_any_button(string $button): void
    {
        Queue::fake();

        $this->post($button)->assertRedirect('/login');
        $this->postJson($button)->assertUnauthorized();

        $this->assertDatabaseCount('demo_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_the_health_check_stays_public(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_nobody_can_register(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_users_can_sign_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'carl@example.com', 'password' => self::PASSWORD]);

        $this->signIn('CARL@example.com', self::PASSWORD)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('signed_in_as', 'carl@example.com')->etc());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }

    public function test_wrong_passwords_are_refused_then_limited(): void
    {
        User::factory()->create(['email' => 'carl@example.com', 'password' => self::PASSWORD]);

        foreach (range(1, 5) as $ignored) {
            $this->signIn('carl@example.com', 'wrong')->assertRedirect('/login')->assertSessionHasErrors('email');
        }

        $this->signIn('carl@example.com', self::PASSWORD)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertGuest();
    }

    public function test_an_invited_user_chooses_a_password_once(): void
    {
        [$email, $token] = $this->invite('CARL@example.com');
        $this->assertSame('carl@example.com', $email);
        $this->get('/set-password')->assertOk()->assertInertia(fn (Assert $page) => $page->component('SetPassword'));

        $this->choosePassword($email, $token, self::PASSWORD)->assertRedirect('/');
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->signIn($email, self::PASSWORD);
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->choosePassword($email, $token, 'another long password')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_only_the_newest_link_works_and_only_for_its_own_account(): void
    {
        [$carl, $replaced] = $this->invite('carl@example.com');
        [, $newest] = $this->invite('carl@example.com');
        [, $someoneElses] = $this->invite('sam@example.com');
        $this->assertDatabaseCount('users', 2);

        foreach ([$replaced, $someoneElses, 'guess'] as $token) {
            $this->choosePassword($carl, $token, self::PASSWORD)->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->choosePassword($carl, $newest, self::PASSWORD);
        $this->assertAuthenticated();
    }

    public function test_links_expire_and_short_passwords_are_refused(): void
    {
        [$email, $token] = $this->invite('carl@example.com');

        $this->choosePassword($email, $token, 'too short')->assertSessionHasErrors('password');

        $this->travel(31)->minutes();
        $this->choosePassword($email, $token, self::PASSWORD)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inviting_something_that_isnt_an_email_fails(): void
    {
        $this->artisan('users:invite', ['email' => 'carl'])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    private function signIn(string $email, string $password)
    {
        return $this->from('/login')->post('/login', ['email' => $email, 'password' => $password]);
    }

    private function choosePassword(string $email, string $token, string $password)
    {
        return $this->from('/set-password')->post('/set-password', [
            'email' => $email,
            'token' => $token,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    /**
     * Runs users:invite and returns the email and token in the link it prints.
     *
     * @return array{string, string}
     */
    private function invite(string $email): array
    {
        $this->assertSame(0, Artisan::call('users:invite', ['email' => $email]));
        $this->assertSame(1, preg_match('~/set-password#(\S+)~', Artisan::output(), $match));
        parse_str($match[1], $values);

        return [$values['email'], $values['token']];
    }
}
