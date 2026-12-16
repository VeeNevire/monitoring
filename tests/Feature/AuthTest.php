<?php

use App\Models\ActivityLog;
use App\Models\User;

test('a user can log in with username or email', function (string $field) {
    $user = User::factory()->operator()->create(['username' => 'budi', 'email' => 'budi@pabrik.test']);

    $this->post(route('login.store'), ['username' => $user->{$field}, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect(ActivityLog::query()->where('action', 'LOGIN')->where('user_id', $user->id)->exists())->toBeTrue();
})->with(['username', 'email']);

test('a wrong password is rejected', function () {
    User::factory()->create(['username' => 'budi']);

    $this->from(route('login'))->post(route('login.store'), ['username' => 'budi', 'password' => 'salah'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('an inactive user cannot log in', function () {
    User::factory()->inactive()->create(['username' => 'budi']);

    $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('a user deactivated mid-session is logged out', function () {
    $user = User::factory()->operator()->create();
    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('login is throttled after five failed attempts', function () {
    User::factory()->create(['username' => 'budi']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'salah']);
    }

    $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();
});

test('guests are sent to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('logged in users skip the login page', function () {
    $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('dashboard'));
});

test('a user can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

    $this->assertGuest();
    expect(ActivityLog::query()->where('action', 'LOGOUT')->exists())->toBeTrue();
});

test('pages limited by role return 403 for other roles', function () {
    $operator = User::factory()->operator()->create();
    $manager = User::factory()->manager()->create();
    $supervisor = User::factory()->supervisor()->create();

    $this->actingAs($operator)->get(route('laporan.index'))->assertForbidden();
    $this->actingAs($operator)->get(route('master.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('aktivitas.index'))->assertForbidden();
    $this->actingAs($supervisor)->post(route('master.pengguna.store'), [])->assertForbidden();
});
