<?php

namespace App\Observers;

use App\Enums\TaskStatusEnum;
use App\Jobs\SendTaskNotifications;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;

class TaskObserver
{
    /**
     * Handle the Task "created" event.
     */
    public function created(Task $task): void
    {
        // Send notification when task is assigned to someone
        if ($task->assigned_to_id && $task->assigned_to_id !== $task->created_by_id) {
            SendTaskNotifications::dispatch($task, 'task_assigned');
        }
    }

    /**
     * Handle the Task "updated" event.
     */
    public function updated(Task $task): void
    {
        // Check if status changed
        if ($task->wasChanged('status')) {
            $oldStatus = $task->getOriginal('status');
            $newStatus = $task->status;
            $changerId = auth()->id();

            SendTaskNotifications::dispatch($task, 'task_status_changed', [
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changer_id' => $changerId,
            ]);
        }

        // Check if assignee changed
        if ($task->wasChanged('assigned_to_id') && $task->assigned_to_id) {
            SendTaskNotifications::dispatch($task, 'task_assigned');
        }
    }

    /**
     * Handle the Task "deleted" event.
     */
    public function deleted(Task $task): void
    {
        // Handle soft delete if needed
    }

    /**
     * Handle the Task "restored" event.
     */
    public function restored(Task $task): void
    {
        // Handle restore if needed
    }

    /**
     * Handle the Task "force deleted" event.
     */
    public function forceDeleted(Task $task): void
    {
        // Handle force delete if needed
    }
} 