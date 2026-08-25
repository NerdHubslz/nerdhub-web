<?php

use App\Models\Role;
use App\Models\User;

test('unauthenticated users cannot access profile edit page and are redirected to login', function () {
    $response = $this->get('/profile');

    $response->assertRedirect('/login');
});

test('unauthenticated users cannot update profile and are redirected to login', function () {
    $response = $this->patch('/profile', [
        'name' => 'Hacker Name',
        'email' => 'hacker@example.com',
    ]);

    $response->assertRedirect('/login');
});

test('unauthenticated users cannot delete profile and are redirected to login', function () {
    $response = $this->delete('/profile', [
        'password' => 'password',
    ]);

    $response->assertRedirect('/login');
});

test('authenticated users can access their profile page', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('unauthenticated users cannot access filament admin panel', function () {
    $response = $this->get('/admin');

    // Filament redirects unauthenticated users to admin login or login
    $response->assertRedirect();
});

test('authenticated regular users cannot access filament admin panel and receive 403', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/admin');

    $response->assertForbidden();
});

test('authenticated users with educator role cannot access filament admin panel and receive 403', function () {
    $educator = User::factory()->educator()->create();

    $response = $this
        ->actingAs($educator)
        ->get('/admin');

    $response->assertForbidden();
});

test('authenticated admin users can access filament admin panel', function () {
    $admin = User::factory()->admin()->create();

    $response = $this
        ->actingAs($admin)
        ->get('/admin');

    $response->assertOk();
});

test('user model hasRole and isAdmin methods return correct boolean values', function () {
    $adminUser = User::factory()->admin()->create();
    $regularUser = User::factory()->create();
    $educatorUser = User::factory()->educator()->create();

    expect($adminUser->isAdmin())->toBeTrue();
    expect($adminUser->hasRole('Admin'))->toBeTrue();
    expect($adminUser->hasRole('Educador'))->toBeFalse();

    expect($regularUser->isAdmin())->toBeFalse();
    expect($regularUser->hasRole('Admin'))->toBeFalse();

    expect($educatorUser->isAdmin())->toBeFalse();
    expect($educatorUser->hasRole('Educador'))->toBeTrue();
    expect($educatorUser->hasRole('Admin'))->toBeFalse();
});
