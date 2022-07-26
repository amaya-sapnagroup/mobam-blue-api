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


class CronMonthlyMissingHoursMail extends Notification 
{
    use Queueable;
    protected $case_name, $greeting_line, $message, $cc_user, $month_year;
     
    /**
    * Create a new notification instance.
    *
    * @return void
    */
    public function __construct($case_name, $greeting_line, $message, $cc_user,$month_year)
    {
        $this->case_name = $case_name;
        $this->greeting_line = $greeting_line;
        $this->message = $message;
        $this->cc_user = $cc_user;
        $this->month_year = $month_year;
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
			->subject("Für den Fall ".$this->case_name." wurden für ".$this->month_year." keine Stunden eingetragen")
            ->greeting($this->greeting_line)
            ->splitInLines($this->message)            
            ->salutation("\r\n\r\n Danke,\r\n Lars")
            ->cc($this->cc_user);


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