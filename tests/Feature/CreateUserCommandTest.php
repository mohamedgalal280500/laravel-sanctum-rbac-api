<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_first_administrator(): void
    {
        $this->artisan('user:create', ['name' => 'Ada', 'email' => 'ada@example.com'])
            ->expectsQuestion('Password', 'correct-horse-9')
            ->assertSuccessful();

        $user = User::query()->where('email', 'ada@example.com')->sole();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue(Hash::check('correct-horse-9', $user->password));
    }

    public function test_it_explains_what_is_wrong(): void
    {
        $this->artisan('user:create', ['name' => 'Ada', 'email' => 'not-an-email', '--role' => 'made-up'])
            ->expectsQuestion('Password', 'short')
            ->expectsOutputToContain('email')
            ->expectsOutputToContain('db:seed')
            ->expectsOutputToContain('at least 10')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
