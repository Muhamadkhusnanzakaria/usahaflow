<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Belum dikerjakan',
            self::InProgress => 'Dikerjakan',
            self::Review => 'Ditinjau',
            self::Done => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Todo => 'neutral',
            self::InProgress => 'brand',
            self::Review => 'warning',
            self::Done => 'success',
        };
    }

    public function isDone(): bool
    {
        return $this === self::Done;
    }
}
