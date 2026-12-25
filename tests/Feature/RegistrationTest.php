<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
