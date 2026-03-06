<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class OrderPlaced extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    protected $o_id;

    public function __construct($o_id)
    {
        $this->o_id = $o_id;
    }

    public function build()
    {
        $o_id = $this->o_id;
        return $this->subject(translate('Order_Placed'))
                    ->view('email-templates.order-placed-v2', ['id' => $o_id]);
    }
}

