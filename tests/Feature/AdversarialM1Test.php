<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\News;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| ADVERSARIAL CHALLENGE: AUTHENTICATION & ROUTE SHIELDING
|--------------------------------------------------------------------------
*/

test('adversarial: unauthenticated guest cannot tamper with profile via any HTTP verb', function () {
    // Attempt GET
    $this->get('/profile')->assertRedirect('/login');

    // Attempt PATCH
    $this->patch('/profile', [
        'name' => 'Adversary Exploiter',
        'email' => 'exploit@nerdhub.com',
    ])->assertRedirect('/login');

    // Attempt DELETE
    $this->delete('/profile', [
        'password' => 'password123',
    ])->assertRedirect('/login');

    // Attempt GET /dashboard
    $this->get('/dashboard')->assertRedirect('/login');
});

test('adversarial: authenticated user cannot set duplicate email in profile update', function () {
    $existingUser = User::factory()->create(['email' => 'victim@nerdhub.com']);
    $attacker = User::factory()->create(['email' => 'attacker@nerdhub.com']);

    $response = $this
        ->actingAs($attacker)
        ->patch('/profile', [
            'name' => 'Attacker Updated',
            'email' => 'victim@nerdhub.com', // Colisão intencional de email
        ]);

    $response->assertSessionHasErrors('email');
    expect($attacker->fresh()->email)->toBe('attacker@nerdhub.com');
});

test('adversarial: profile update does not permit mass assignment of unauthorized attributes', function () {
    $user = User::factory()->create([
        'bio' => 'Original Bio',
        'position' => 'Original Position',
    ]);

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Legit Name',
            'email' => 'legit@nerdhub.com',
            'bio' => 'Hacked Bio',
            'position' => 'Superadmin',
        ]);

    $response->assertSessionHasNoErrors();
    $user->refresh();

    expect($user->name)->toBe('Legit Name')
        ->and($user->email)->toBe('legit@nerdhub.com')
        ->and($user->bio)->toBe('Original Bio') // Bio mantida intacta
        ->and($user->position)->toBe('Original Position'); // Position mantida intacta
});

/*
|--------------------------------------------------------------------------
| ADVERSARIAL CHALLENGE: FILAMENT PANEL AUTHORIZATION & ROLE BOUNDARIES
|--------------------------------------------------------------------------
*/

test('adversarial: user with non-admin roles is strictly forbidden from filament panel', function (string $roleName) {
    $role = Role::factory()->create(['name' => $roleName]);
    $user = User::factory()->create();
    $user->roles()->attach($role);

    expect($user->isAdmin())->toBeFalse()
        ->and($user->canAccessPanel(filament()->getCurrentPanel() ?? filament()->getPanel('admin')))->toBeFalse();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
})->with([
    'Educador',
    'Student',
    'Moderator',
    'Guest',
    'Editor',
    'Contributor',
    'admin', // Case-sensitive verification
    'ADMIN',
]);

test('adversarial: user with multiple roles including Admin retains panel access', function () {
    $adminRole = Role::factory()->admin()->create();
    $educatorRole = Role::factory()->educator()->create();
    $otherRole = Role::factory()->create(['name' => 'Contributor']);

    $multiRoleUser = User::factory()->create();
    $multiRoleUser->roles()->attach([$adminRole->id, $educatorRole->id, $otherRole->id]);

    expect($multiRoleUser->isAdmin())->toBeTrue()
        ->and($multiRoleUser->hasRole('Admin'))->toBeTrue()
        ->and($multiRoleUser->hasRole('Educador'))->toBeTrue()
        ->and($multiRoleUser->hasRole('Contributor'))->toBeTrue();

    $this->actingAs($multiRoleUser)
        ->get('/admin')
        ->assertOk();
});

test('adversarial: revoking Admin role dynamically revokes panel access immediately', function () {
    $admin = User::factory()->admin()->create();

    // 1. Initial access is OK
    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();

    // 2. Dynamically detach Admin role
    $adminRole = Role::where('name', 'Admin')->first();
    $admin->roles()->detach($adminRole->id);
    $admin->refresh();

    expect($admin->isAdmin())->toBeFalse();

    // 3. Subsequent access must be forbidden (403)
    $this->actingAs($admin)
        ->get('/admin')
        ->assertForbidden();
});

/*
|--------------------------------------------------------------------------
| ADVERSARIAL CHALLENGE: FACTORIES INTEGRITY & RELATIONAL STRESS
|--------------------------------------------------------------------------
*/

test('adversarial: bulk user creation with admin state preserves role deduplication', function () {
    // Create 15 admin users concurrently
    $admins = User::factory()->count(15)->admin()->create();

    expect($admins)->toHaveCount(15);
    // Role 'Admin' must have only 1 row in roles table
    expect(Role::where('name', 'Admin')->count())->toBe(1);
    // Pivot table must have exactly 15 relations
    expect(\Illuminate\Support\Facades\DB::table('role_user')->count())->toBe(15);

    foreach ($admins as $admin) {
        expect($admin->isAdmin())->toBeTrue();
    }
});

test('adversarial: news factory cascades author deletion and nullifies category deletion', function () {
    $news = News::factory()->create();

    $authorId = $news->autor;
    $categoryId = $news->category_id;
    $newsId = $news->id;

    expect(User::find($authorId))->not->toBeNull()
        ->and(Category::find($categoryId))->not->toBeNull();

    // 1. Deleting Category -> Category_id should become NULL (nullOnDelete)
    Category::find($categoryId)->delete();
    $news->refresh();
    expect($news->category_id)->toBeNull();

    // 2. Deleting Author (User) -> News record should be cascaded and deleted (cascade onDelete)
    User::find($authorId)->delete();
    expect(News::find($newsId))->toBeNull();
});

test('adversarial: event factory maintains strict date-time bounds under heavy batch creation', function () {
    $upcomingEvents = Event::factory()->count(10)->upcoming()->create();
    foreach ($upcomingEvents as $event) {
        expect($event->start_time->isFuture())->toBeTrue()
            ->and($event->end_time->isAfter($event->start_time))->toBeTrue();
    }

    $pastEvents = Event::factory()->count(10)->past()->create();
    foreach ($pastEvents as $event) {
        expect($event->start_time->isPast())->toBeTrue()
            ->and($event->end_time->isAfter($event->start_time))->toBeTrue();
    }
});

test('adversarial: project factory preserves many-to-many integrity with multiple users', function () {
    $project = Project::factory()->completed()->create();
    $users = User::factory()->count(5)->create();

    $project->users()->attach($users->pluck('id'));

    expect($project->users)->toHaveCount(5)
        ->and($project->status)->toBe('Concluído')
        ->and($project->progress)->toBe(100);

    // Deleting project should cleanly delete pivot records
    $projectId = $project->id;
    $project->delete();

    expect(\Illuminate\Support\Facades\DB::table('project_user')->where('project_id', $projectId)->count())->toBe(0);
    // Users must still exist
    expect(User::whereIn('id', $users->pluck('id'))->count())->toBe(5);
});
