<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommunicationLog;
use App\Models\Customer;

class ReportController extends Controller
{
    /**
     * GET /api/reports
     * Bonus standalone endpoint — the brief says "Both Admin and Users
     * should have access to reporting APIs", and API 5 only returns the
     * report after a notification is sent. This gives both roles on-demand
     * access to the same summary at any time.
     */
    public function index()
    {
        return response()->json([
            'success' => true,
            'report' => [
                'total_customers' => Customer::count(),
                'paid_customers' => Customer::where('payment_status', 'Paid')->count(),
                'pending_customers' => Customer::where('payment_status', 'Pending')->count(),
                'emails_sent' => CommunicationLog::where('type', 'email')->count(),
                'whatsapp_sent' => CommunicationLog::where('type', 'whatsapp')->count(),
            ],
        ]);
    }
}
