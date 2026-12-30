<?php

use App\Modules\_Example\Enums\TaskStatus;

test('allows only the expected transitions', function (TaskStatus $from, TaskStatus $to, bool $allowed) {
    expect($from->canBecome($to))->toBe($allowed);
})->with([
    'start' => [TaskStatus::Todo, TaskStatus::InProgress, true],
    'finish directly' => [TaskStatus::Todo, TaskStatus::Done, true],
    'pause' => [TaskStatus::InProgress, TaskStatus::Todo, true],
    'finish' => [TaskStatus::InProgress, TaskStatus::Done, true],
    'reopen' => [TaskStatus::Done, TaskStatus::Todo, false],
    'restart' => [TaskStatus::Done, TaskStatus::InProgress, false],
    'no change' => [TaskStatus::Todo, TaskStatus::Todo, false],
]);
