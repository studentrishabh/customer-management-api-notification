<?php

namespace App\Mail;

use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Customer $customer)
    {
    }

    public function build()
    {
        return $this->subject('Payment Reminder')
            ->view('emails.payment_reminder')
            ->with([
                'name' => $this->customer->name,
                'amount' => $this->customer->payment_amount,
            ]);
    }
}
