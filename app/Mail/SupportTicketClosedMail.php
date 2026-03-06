<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SupportTicketClosedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $ticket;
    public $company_name;
    public $ticketUrl;

    public function __construct($user, $ticket, $company_name, $ticketUrl = '#')
    {
        $this->user = $user;
        $this->ticket = $ticket;
        $this->company_name = $company_name;
        $this->ticketUrl = $ticketUrl;
    }

    public function build()
    {
        return $this->subject($this->company_name . ' | Ticket Closed Notification')
                    ->markdown('email-templates.support-ticket-closed');
    }
}
