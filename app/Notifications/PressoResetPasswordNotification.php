<?php
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PressoResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $token
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->mailer('brevo')
            ->subject('Définissez votre mot de passe Presso')
            ->greeting('Bienvenue dans Presso !')
            ->line('Un accès agent à Presso a été créé pour vous.')
            ->line('Pour accéder à votre espace, veuillez définir votre mot de passe personnel.')
            ->action('Définir mon mot de passe', $url)
            ->line('Ce lien expirera selon la durée configurée dans Laravel.')
            ->line('Si vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer cet email.')
            ->salutation('L’équipe Presso');
    }
}
