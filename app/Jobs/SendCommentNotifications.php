<?php

namespace App\Jobs;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskCommented;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendCommentNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public Comment $comment,
        public Task $task,
        public User $commenter
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Get users to notify (task creator and assignee, excluding the commenter)
            $usersToNotify = collect();

            // Add task creator
            if ($this->task->creator && $this->task->creator->id !== $this->commenter->id) {
                $usersToNotify->push($this->task->creator);
            }

            // Add task assignee (if different from creator and commenter)
            if ($this->task->assignee && 
                $this->task->assignee->id !== $this->task->creator->id && 
                $this->task->assignee->id !== $this->commenter->id) {
                $usersToNotify->push($this->task->assignee);
            }

            // Send notifications
            foreach ($usersToNotify as $user) {
                $user->notify(new TaskCommented($this->task, $this->comment, $this->commenter));
            }

            Log::info("Comment notification sent", [
                'task_id' => $this->task->getKey(),
                'comment_id' => $this->comment->getKey(),
                'commenter_id' => $this->commenter->getKey(),
                'users_notified' => $usersToNotify->pluck('id')->toArray(),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send comment notification: " . $e->getMessage(), [
                'task_id' => $this->task->getKey(),
                'comment_id' => $this->comment->getKey(),
                'commenter_id' => $this->commenter->getKey(),
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }
} 