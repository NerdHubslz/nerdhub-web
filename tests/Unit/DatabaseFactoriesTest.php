<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\News;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('user factory creates user and supports states', function () {
    $user = User::factory()->create();
    expect($user)->toBeInstanceOf(User::class)
        ->and($user->id)->toBeGreaterThan(0)
        ->and($user->email_verified_at)->not->toBeNull();

    $unverifiedUser = User::factory()->unverified()->create();
    expect($unverifiedUser->email_verified_at)->toBeNull();

    $adminUser = User::factory()->admin()->create();
    expect($adminUser->isAdmin())->toBeTrue()
        ->and($adminUser->roles)->toHaveCount(1)
        ->and($adminUser->roles->first()->name)->toBe('Admin');

    $educatorUser = User::factory()->educator()->create();
    expect($educatorUser->hasRole('Educador'))->toBeTrue()
        ->and($educatorUser->roles)->toHaveCount(1)
        ->and($educatorUser->roles->first()->name)->toBe('Educador');
});

test('role factory creates role and supports admin and educator states', function () {
    $genericRole = Role::factory()->create();
    expect($genericRole)->toBeInstanceOf(Role::class)
        ->and($genericRole->name)->not->toBeEmpty();

    $adminRole = Role::factory()->admin()->create();
    expect($adminRole->name)->toBe('Admin')
        ->and($adminRole->description)->toBe('Administrador do sistema');

    $educatorRole = Role::factory()->educator()->create();
    expect($educatorRole->name)->toBe('Educador')
        ->and($educatorRole->description)->toBe('Educador e mentor');
});

test('category factory creates category with valid name and slug', function () {
    $category = Category::factory()->create();

    expect($category)->toBeInstanceOf(Category::class)
        ->and($category->id)->toBeGreaterThan(0)
        ->and($category->name)->not->toBeEmpty()
        ->and($category->slug)->not->toBeEmpty();
});

test('news factory creates news with automatic author and category dependencies', function () {
    $news = News::factory()->create();

    expect($news)->toBeInstanceOf(News::class)
        ->and($news->id)->toBeGreaterThan(0)
        ->and($news->autor)->toBeGreaterThan(0)
        ->and($news->category_id)->toBeGreaterThan(0)
        ->and($news->author)->toBeInstanceOf(User::class)
        ->and($news->category)->toBeInstanceOf(Category::class);
});

test('event model has factory and supports upcoming and past states', function () {
    $event = Event::factory()->create();
    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->id)->toBeGreaterThan(0)
        ->and($event->title)->not->toBeEmpty()
        ->and($event->slug)->not->toBeEmpty();

    $upcomingEvent = Event::factory()->upcoming()->create();
    expect($upcomingEvent->start_time->isFuture())->toBeTrue();

    $pastEvent = Event::factory()->past()->create();
    expect($pastEvent->start_time->isPast())->toBeTrue();
});

test('project factory creates project and supports inProgress and completed states', function () {
    $project = Project::factory()->create();
    expect($project)->toBeInstanceOf(Project::class)
        ->and($project->id)->toBeGreaterThan(0)
        ->and($project->status)->toBe('Em andamento');

    $inProgressProject = Project::factory()->inProgress()->create();
    expect($inProgressProject->status)->toBe('Em andamento');

    $completedProject = Project::factory()->completed()->create();
    expect($completedProject->status)->toBe('Concluído')
        ->and($completedProject->progress)->toBe(100);
});
