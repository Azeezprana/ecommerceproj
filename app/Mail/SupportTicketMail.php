<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Model\SupportTicket;
use App\User;

class SupportTicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $ticket;
    public $company_name;
    public $company_web_logo;

    public function __construct(User $user, SupportTicket $ticket, $company_name, $company_web_logo)
    {
        $this->user = $user;
        $this->ticket = $ticket;
        $this->company_name = $company_name;
        $this->company_web_logo = $company_web_logo;
    }

    public function build()
    {
        return $this->subject("Support Ticket [{$this->ticket->id}] Registered")
                    ->markdown('email-templates.support_ticket');
    }
}
