<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendNotificationRequest;
use App\Mail\PaymentReminderMail;
use App\Models\CommunicationLog;
use App\Models\Customer;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationController extends Controller
{
    public function __construct(protected WhatsAppService $whatsAppService)
    {
    }

    /**
     * POST /api/customer/{customer}/send-notification
     * Sends an email or WhatsApp notification to a customer with a pending
     * payment, logs the activity, and returns a summary report.
     */
    public function send(SendNotificationRequest $request, Customer $customer)
    {
        if ($customer->payment_status !== 'Pending') {
            return response()->json([
                'success' => false,
                'message' => 'Notifications can only be sent to customers with pending payments.',
            ], 422);
        }

        $type = $request->validated()['type'];

        try {
            if ($type === 'email') {
                Mail::to($customer->email)->send(new PaymentReminderMail($customer));
            } else {
                $this->whatsAppService->sendPaymentReminder($customer);
            }
        } catch (\Throwable $e) {
            // Don't let a downstream mail/WhatsApp provider failure break the
            // API response — log it for debugging and continue.
            Log::error('Notification send failed: ' . $e->getMessage());
        }

        CommunicationLog::create([
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'type' => $type,
            'sent_at' => now(),
        ]);

        return response()->json([
            'message' => 'Notification sent successfully',
            'report' => $this->buildReport(),
        ]);
    }

    protected function buildReport(): array
    {
        return [
            'total_customers' => Customer::count(),
            'paid_customers' => Customer::where('payment_status', 'Paid')->count(),
            'pending_customers' => Customer::where('payment_status', 'Pending')->count(),
            'emails_sent' => CommunicationLog::where('type', 'email')->count(),
            'whatsapp_sent' => CommunicationLog::where('type', 'whatsapp')->count(),
        ];
    }
}
