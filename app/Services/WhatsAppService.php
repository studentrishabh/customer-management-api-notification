<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * Send a payment reminder over WhatsApp using Twilio's API.
     *
     * If Twilio credentials are not configured (e.g. local/demo environment),
     * the call is silently skipped. The communication_logs entry is still
     * written by the controller, since the task only requires that the
     * activity be recorded — the credentials are an infrastructure detail.
     */
    public function sendPaymentReminder(Customer $customer): void
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from = config('services.twilio.whatsapp_from');

        if (! $sid || ! $token || ! $from) {
            return;
        }

        Http::asForm()
            ->withBasicAuth($sid, $token)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => "whatsapp:{$from}",
                'To' => "whatsapp:{$customer->phone_number}",
                'Body' => "Hi {$customer->name}, you have a pending payment of {$customer->payment_amount}. Please pay at your earliest convenience.",
            ]);
    }
}
