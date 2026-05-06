<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    public $details;
    public  $kind;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($details,$kind)
    {
        $this->details = $details;
        $this->kind=$kind;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        // return $this->view('view.name');
        if($this->kind==0){
        return $this->subject('Contact Message')->view("emails.ContactMail");
        }
        else{return $this->subject('Book publish request')->view("emails.PublishMail");
        }

    }
}
