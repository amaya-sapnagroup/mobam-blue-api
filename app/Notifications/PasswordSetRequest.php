<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
class PasswordSetRequest extends Notification implements ShouldQueue
{
    use Queueable;
    protected $token, $email, $name;
    /**
    * Create a new notification instance.
    *
    * @return void
    */
    public function __construct($token, $email, $name)
    {
        $this->token = $token;
        $this->email = $email;
        $this->name = $name;
    }
    /**
    * Get the notification's delivery channels.
    *
    * @param  mixed  $notifiable
    * @return array
    */
    public function via($notifiable)
    {
        return ['mail'];
    }
     /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
     public function toMail($notifiable)
     {
        $url = url(env("REACT_ADMIN_DOMAIN")."#/reset-password/".$this->token );//url('/v1/user/password/find/'.$this->token);
        return (new MailMessage)
			->subject('Your password set link')
            ->line('Hi '.$this->name.'!')
            ->line('Your account has been created successfully.')
            ->line('login.......')
            ->line($this->email)
            ->action('Click here to set your password', url($url));
            // ->line('This link is valid for 2 days. After it expires, you can request a new one.');
    }
    /**
    * Get the array representation of the notification.
    *
    * @param  mixed  $notifiable
    * @return array
    */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}