<?php

namespace App\Modules\_Example\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'À faire',
            self::InProgress => 'En cours',
            self::Done => 'Terminée',
        };
    }

    /**
     * A Nuxt UI color name.
     */
    public function color(): string
    {
        return match ($this) {
            self::Todo => 'neutral',
            self::InProgress => 'info',
            self::Done => 'success',
        };
    }

    /**
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Todo => [self::InProgress, self::Done],
            self::InProgress => [self::Todo, self::Done],
            // Done is final: a completed task cannot be reopened.
            self::Done => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->nextStatuses(), true);
    }
}
