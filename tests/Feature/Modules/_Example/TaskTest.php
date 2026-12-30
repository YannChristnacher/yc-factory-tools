<?php

use App\Modules\_Example\Enums\TaskStatus;
use App\Modules\_Example\Models\Task;
use App\Modules\Auth\Models\User;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('lists tasks with their status and permissions', function () {
    $task = Task::factory()->create();

    $this->get(route('example.tasks.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/_example/Pages/Index')
            ->has('tasks', 1)
            ->where('tasks.0', [
                'id' => $task->id,
                'title' => $task->title,
                'status' => ['value' => 'todo', 'label' => 'À faire', 'color' => 'neutral'],
                'nextStatuses' => [
                    ['value' => 'in_progress', 'label' => 'En cours', 'color' => 'info'],
                    ['value' => 'done', 'label' => 'Terminée', 'color' => 'success'],
                ],
                'can' => ['update' => true, 'delete' => true],
            ]));
});

test('sends the title of the page', function () {
    $this->get(route('example.tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('page.title', 'Tâches'));
});

test('sends the breadcrumbs of the page', function () {
    $this->get(route('example.tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('page.breadcrumbs', [
            ['label' => 'Accueil', 'to' => '/'],
            ['label' => 'Tâches'],
        ]));
});

test('lists only public tasks and those of the user', function () {
    $user = User::factory()->create();
    $public = Task::factory()->create();
    $own = Task::factory()->for($user)->create();
    Task::factory()->for(User::factory())->create();

    $this->actingAs($user)->get(route('example.tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('tasks', 2)->where('tasks.0.id', $own->id)->where('tasks.1.id', $public->id));
});

test('counts the tasks that are not done', function () {
    Task::factory()->create();
    Task::factory()->create(['status' => TaskStatus::InProgress]);
    Task::factory()->done()->create();

    $this->get(route('example.tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('tasks', 3)->where('remaining', 2));
});

test('creates a task for the current user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('example.tasks.store'), ['title' => 'Écrire la doc'])
        ->assertRedirect(route('example.tasks.index'));

    $task = Task::sole();
    expect($task->title)->toBe('Écrire la doc')
        ->and($task->status)->toBe(TaskStatus::Todo)
        ->and($task->user_id)->toBe($user->id);
});

test('requires a title', function () {
    $this->post(route('example.tasks.store'), ['title' => ''])->assertSessionHasErrors('title');

    expect(Task::count())->toBe(0);
});

test('changes the status of a task', function () {
    $task = Task::factory()->create();

    $this->patch(route('example.tasks.update', $task), ['status' => 'done'])
        ->assertRedirect(route('example.tasks.index'));

    expect($task->refresh()->status)->toBe(TaskStatus::Done);
});

test('refuses to reopen a completed task', function () {
    $task = Task::factory()->done()->create();

    $this->patch(route('example.tasks.update', $task), ['status' => 'todo'])
        ->assertSessionHasErrors('status');

    expect($task->refresh()->status)->toBe(TaskStatus::Done);
});

test('rejects an unknown status', function () {
    $task = Task::factory()->create();

    $this->patch(route('example.tasks.update', $task), ['status' => 'unknown'])
        ->assertSessionHasErrors('status');
});

test('deletes a task', function () {
    $task = Task::factory()->create();

    $this->delete(route('example.tasks.destroy', $task))
        ->assertRedirect(route('example.tasks.index'));

    $this->assertModelMissing($task);
});

test('forbids changing the task of another user', function () {
    $task = Task::factory()->for(User::factory())->create();
    $this->actingAs(User::factory()->create());

    $this->patch(route('example.tasks.update', $task), ['status' => 'done'])->assertForbidden();
    $this->delete(route('example.tasks.destroy', $task))->assertForbidden();

    $this->assertModelExists($task);
});

test('is hidden in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get(route('example.tasks.index'))->assertNotFound();
});
