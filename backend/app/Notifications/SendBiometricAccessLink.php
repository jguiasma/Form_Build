<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SendBiometricAccessLink extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $link,
        private readonly string $formTitle,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('FormBuilder secure biometric access')
            ->view('emails.biometric-access-link', [
                'link' => $this->link,
                'formTitle' => $this->formTitle,
            ]);
    }
}
