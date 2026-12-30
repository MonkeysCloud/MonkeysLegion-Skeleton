<?php

declare(strict_types=1);

namespace Reference;

use MonkeysLegion\Queue\Contracts\DispatchableJobInterface;

final readonly class NotifyTask implements DispatchableJobInterface
{
    public function __construct(private int $taskId, private int $teamId, private string $title) {}

    public function handle(): void
    {
        // Idempotent for repeated deliveries of the same task-created job.
        \execute(\connection()->pdo(), 'INSERT INTO notifications (team_id,task_id,title) VALUES (?,?,?) ON CONFLICT(task_id) DO NOTHING',
            [$this->teamId, $this->taskId, $this->title]);
    }
}
