<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePaymentStatusRequest;
use App\Http\Requests\UploadCsvRequest;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    /**
     * POST /api/admin/upload-csv
     * Admin uploads a CSV file containing customer data.
     * Expected columns: Name, Phone Number, Email, Payment Amount
     */
    public function uploadCsv(UploadCsvRequest $request)
    {
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');

        // Read header row and normalise column names (lowercase, trimmed)
        $header = fgetcsv($handle);
        $header = array_map(fn ($h) => strtolower(trim($h)), $header);

        $total = 0;
        $inserted = 0;
        $duplicates = 0;

        DB::beginTransaction();

        try {
            // fgetcsv reads one line at a time, so even large files are
            // processed without loading the whole CSV into memory.
            while (($row = fgetcsv($handle)) !== false) {
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue; // skip blank lines
                }

                $total++;

                if (count($row) !== count($header)) {
                    $duplicates++; // malformed row - column count doesn't match header, can't map safely
                    continue;
                }

                $data = array_combine($header, $row);

                $name = trim($data['name'] ?? '');
                $phone = trim($data['phone number'] ?? $data['phone_number'] ?? '');
                $email = strtolower(trim($data['email'] ?? ''));
                $amount = trim((string) ($data['payment amount'] ?? $data['payment_amount'] ?? 0));

                if ($email === '' || ! is_numeric($amount)) {
                    // Invalid row (missing email or non-numeric amount) - treat as duplicate/invalid bucket
                    $duplicates++;
                    continue;
                }

                $exists = Customer::where('email', $email)->exists();

                if ($exists) {
                    $duplicates++;
                    continue;
                }

                Customer::create([
                    'name' => $name,
                    'phone_number' => $phone,
                    'email' => $email,
                    'payment_amount' => $amount,
                    'payment_status' => 'Pending',
                ]);

                $inserted++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process CSV file.',
                'error' => $e->getMessage(),
            ], 500);
        }

        fclose($handle);

        return response()->json([
            'success' => true,
            'total_records' => $total,
            'inserted_records' => $inserted,
            'duplicate_records' => $duplicates,
        ]);
    }

    /**
     * GET /api/customers
     * Returns all customer records with optional search filters and pagination.
     */
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('phone_number')) {
            $query->where('phone_number', 'like', '%' . $request->phone_number . '%');
        }

        // Optional generic search across all three searchable fields at once
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 15);

        $customers = $query
            ->select('id', 'name', 'phone_number', 'email', 'payment_amount', 'payment_status')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    /**
     * PUT /api/customer/{customer}/payment-status
     * User updates the payment status of a customer.
     */
    public function updatePaymentStatus(UpdatePaymentStatusRequest $request, Customer $customer)
    {
        $customer->update([
            'payment_status' => $request->validated()['payment_status'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated successfully.',
            'data' => $customer,
        ]);
    }
}
