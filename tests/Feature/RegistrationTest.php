<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\NotPwnedVerifier;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_registrations_from_the_same_address_are_limited(): void
    {
        foreach (range(1, 10) as $number) {
            $this->register("user{$number}@example.com")->assertSessionHasNoErrors();
            auth()->logout();
        }

        $this->register('user11@example.com')->assertSessionHasErrors('email');

        $this->assertSame(10, User::query()->count());
    }

    public function test_repeated_login_failures_show_how_long_to_wait(): void
    {
        $credentials = ['email' => 'nobody@example.com', 'password' => 'wrong-password'];

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), $credentials);
        }

        $this->from(route('login'))
            ->post(route('login.store'), $credentials)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => '回数の上限に達しました。1分ほど待ってから、もう一度お試しください。']);
    }

    public function test_leaked_password_is_rejected_without_sending_it_outside(): void
    {
        $hash = strtoupper(sha1('NewPassword123!'));
        Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($hash, 5).':42')]);
        $this->useRealVerifier();

        $this->register('user@example.com')
            ->assertSessionHasErrors(['password' => 'このパスワードは過去に流出したものと一致しました。別のものにしてください。']);

        $this->assertSame(0, User::query()->count());
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/range/'.substr($hash, 0, 5))
            && $request->body() === '');
    }

    public function test_registration_works_while_the_leak_check_is_unavailable(): void
    {
        Http::fake(['api.pwnedpasswords.com/*' => Http::failedConnection()]);
        $this->useRealVerifier();

        $this->register('user@example.com')->assertSessionHasNoErrors();

        $this->assertSame(1, User::query()->count());
    }

    private function useRealVerifier(): void
    {
        $this->app->instance(UncompromisedVerifier::class, new NotPwnedVerifier($this->app->make(Factory::class)));
    }

    private function register(string $email)
    {
        return $this->post(route('register.store'), [
            'name' => '山田 太郎',
            'email' => $email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);
    }
}
