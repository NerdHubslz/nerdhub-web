<?php

use App\Models\User;

test('public pages display all six main navigation links in header', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee(route('home'));
    $response->assertSee(route('news.index'));
    $response->assertSee(route('ltd'));
    $response->assertSee(route('podpink'));
    $response->assertSee(route('events.index'));
    $response->assertSee(route('educators.index'));

    $response->assertSee('Home');
    $response->assertSee('Notícias');
    $response->assertSee('LTD');
    $response->assertSee('PodPink');
    $response->assertSee('Eventos');
    $response->assertSee('Educadores');
});

test('navigation bar does not contain nested interactive anchor tags', function () {
    $response = $this->get('/');

    $response->assertOk();
    $content = $response->getContent();

    // Ensure there is no <a ...> inside another <a ...>
    // Pattern matches <a [^>]*> that contains another <a before reaching </a>
    $hasNestedAnchors = preg_match('/<a\b[^>]*>(?:(?!<\/a>).)*<a\b/is', $content);

    expect($hasNestedAnchors)->toBe(0);
});

test('unauthenticated visitors see sign in and registration options in navigation', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('Sign In');
    $response->assertSee(route('login'));
    $response->assertSee(route('register'));
    $response->assertDontSee(route('profile.edit'));
});

test('authenticated users see profile options and their name in navigation', function () {
    $user = User::factory()->create([
        'name' => 'Bruno Senior Dev',
    ]);

    $response = $this
        ->actingAs($user)
        ->get('/');

    $response->assertOk();
    $response->assertSee('Bruno Senior Dev');
    $response->assertSee(route('profile.edit'));
    $response->assertSee(route('logout'));
    $response->assertDontSee(route('login'));
});
