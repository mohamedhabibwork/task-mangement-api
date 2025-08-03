<?php

namespace App\Notifications;

use App\Enums\TaskStatusEnum;
use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Task $task,
        public TaskStatusEnum $oldStatus,
        public TaskStatusEnum $newStatus,
        public User $changer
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
            ->subject('Task Status Updated: ' . $this->task->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('The status of a task has been updated.')
            ->line('Task: ' . $this->task->title)
            ->line('Status changed from: ' . $this->oldStatus->label())
            ->line('Status changed to: ' . $this->newStatus->label())
            ->line('Changed by: ' . $this->changer->name)
            ->action('View Task', url('/tasks/' . $this->task->id))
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
            'old_status' => $this->oldStatus->value,
            'new_status' => $this->newStatus->value,
            'changer_id' => $this->changer->getKey(),
            'changer_name' => $this->changer->name,
            'type' => 'task_status_changed',
        ];
    }
} 