<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCommented extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Task $task,
        public Comment $comment,
        public User $commenter
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Comment on Task: ' . $this->task->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('A new comment has been added to a task you\'re involved with.')
            ->line('Task: ' . $this->task->title)
            ->line('Comment by: ' . $this->commenter->name)
            ->line('Comment: ' . $this->comment->comment)
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->getKey(),
            'task_title' => $this->task->title,
            'comment_id' => $this->comment->getKey(),
            'commenter_id' => $this->commenter->getKey(),
            'commenter_name' => $this->commenter->name,
            'comment_preview' => substr($this->comment->comment, 0, 100),
            'type' => 'task_commented',
        ];
    }
} 