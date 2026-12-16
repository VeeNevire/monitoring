<?php

use App\Models\DowntimeLog;
use App\Models\Notification;
use App\Models\User;

test('a user marks their own notification as read', function () {
    $user = User::factory()->create();
    $notification = Notification::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->post(route('notifikasi.read', $notification))->assertRedirect();

    expect($notification->refresh()->is_read)->toBeTrue();
});

test('a user cannot read someone else\'s notification', function () {
    $notification = Notification::factory()->create(['user_id' => User::factory()->create()->id]);

    $this->actingAs(User::factory()->create())->post(route('notifikasi.read', $notification))->assertNotFound();

    expect($notification->refresh()->is_read)->toBeFalse();
});

test('read all marks visible notifications and leaves others untouched', function () {
    $user = User::factory()->create();
    $own = Notification::factory()->create(['user_id' => $user->id]);
    $broadcast = Notification::factory()->create();
    $other = Notification::factory()->create(['user_id' => User::factory()->create()->id]);

    $this->actingAs($user)->post(route('notifikasi.read-all'), ['kunci' => ['d1', 'bukan-kunci']]);

    expect($own->refresh()->is_read)->toBeTrue()
        ->and($broadcast->refresh()->is_read)->toBeTrue()
        ->and($other->refresh()->is_read)->toBeFalse()
        ->and(session('notifikasi_dibaca'))->toBe(['d1']);
});

test('a dismissed machine alert disappears from the bell', function () {
    $user = User::factory()->operator()->create();
    $downtime = DowntimeLog::factory()->create();
    $judul = "{$downtime->mesin->name} berhenti";

    $this->actingAs($user)->get(route('dashboard'))->assertSee($judul);

    $this->actingAs($user)->post(route('notifikasi.dismiss'), ['kunci' => "d{$downtime->id}"]);

    $this->actingAs($user)->get(route('produksi.index'))->assertDontSee($judul);
});
