<?php

namespace Datalogix\GuardianAccount\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $url,
        public readonly int $minutes,
    ) {
        $this->locale(app()->getLocale());
        $this->onConnection(config('guardian.queues.codes.connection'));
        $this->onQueue(config('guardian.queues.codes.queue'));
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Confirm your new e-mail address'))
            ->greeting(__('Hello!'))
            ->line(__('Click the button below to use this address for your account.'))
            ->action(__('Confirm e-mail address'), $this->url)
            ->line(__('This link expires in :count minutes.', ['count' => $this->minutes]))
            ->line(__("If you didn't ask for this, no action is needed: your account keeps its address."));
    }
}
