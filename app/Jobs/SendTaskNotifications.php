<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskStatusChanged;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendTaskNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Task $task,
        public string $notificationType,
        public array $data = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            switch ($this->notificationType) {
                case 'task_assigned':
                    $this->sendTaskAssignedNotification();
                    break;
                case 'task_status_changed':
                    $this->sendTaskStatusChangedNotification();
                    break;
                default:
                    Log::warning("Unknown notification type: {$this->notificationType}");
            }
        } catch (\Exception $e) {
            Log::error("Failed to send task notification: " . $e->getMessage(), [
                'task_id' => $this->task->getKey(),
                'notification_type' => $this->notificationType,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Send task assigned notification.
     */
    private function sendTaskAssignedNotification(): void
    {
        if (!$this->task->assigned_to_id) {
            return;
        }

        $assignee = User::find($this->task->assigned_to_id);
        if (!$assignee) {
            return;
        }

        $assigner = User::find($this->task->created_by_id);
        
        $assignee->notify(new TaskAssigned($this->task, $assigner));
        
        Log::info("Task assigned notification sent", [
            'task_id' => $this->task->getKey(),
            'assignee_id' => $assignee->getKey(),
            'assigner_id' => $assigner->getKey(),
        ]);
    }

    /**
     * Send task status changed notification.
     */
    private function sendTaskStatusChangedNotification(): void
    {
        $oldStatus = $this->data['old_status'] ?? null;
        $newStatus = $this->data['new_status'] ?? null;
        $changerId = $this->data['changer_id'] ?? null;

        if (!$oldStatus || !$newStatus || !$changerId) {
            Log::warning("Missing data for task status changed notification", [
                'task_id' => $this->task->getKey(),
                'data' => $this->data,
            ]);
            return;
        }

        $changer = User::find($changerId);
        if (!$changer) {
            return;
        }

        // Notify task creator and assignee
        $usersToNotify = collect([$this->task->creator]);

        if ($this->task->assignee && $this->task->assignee->id !== $this->task->creator->id) {
            $usersToNotify->push($this->task->assignee);
        }

        foreach ($usersToNotify as $user) {
            if ($user->id !== $changer->id) { // Don't notify the person who made the change
                $user->notify(new TaskStatusChanged(
                    $this->task,
                    $oldStatus,
                    $newStatus,
                    $changer
                ));
            }
        }

        Log::info("Task status changed notification sent", [
            'task_id' => $this->task->getKey(),
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changer_id' => $changer->getKey(),
        ]);
    }
} 