<?php
namespace App\Notifications;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class CustomMailMessage extends MailMessage {

    public function splitInLines($steps){
        $arrSteps = explode("\n", $steps);
        if(!empty($arrSteps)){
            foreach ($arrSteps as $line) {
               $this->with($line);
            }
          }
         return $this; 
    }
}


class CronCheckHtpass extends Notification 
{
    use Queueable;
    protected $greeting_line, $message, $subject;
     
    /**
    * Create a new notification instance.
    *
    * @return void
    */
    public function __construct($greeting_line, $message, $subject)
    {
        $this->greeting_line = $greeting_line;
        $this->message = $message;       
        $this->subject = $subject;       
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
        return (new CustomMailMessage)
			->subject($this->subject)
            ->greeting($this->greeting_line)
            ->splitInLines($this->message)            
            ->salutation("\r\n\r\n Danke,\r\n Mobam team")
            ;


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