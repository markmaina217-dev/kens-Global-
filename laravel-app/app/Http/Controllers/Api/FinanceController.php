<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function invoices(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('finance.view'), 403);
        $query = Invoice::query()->with('employer:id,company_name');
        if ($user->isEmployer()) {
            $employerId = $this->employerFor($request)?->id;
            abort_unless($employerId, 404);
            $query->where('employer_profile_id', $employerId);
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function createInvoice(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $validated = $request->validate([
            'employer_profile_id' => ['required', 'integer', 'exists:employer_profiles,id'],
            'number' => ['required', 'string', 'max:80', 'unique:invoices,number'],
            'currency' => ['required', 'string', 'size:3'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'due_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
        $invoice = Invoice::create($validated + [
            'created_by' => $request->user()->id,
            'currency' => strtoupper($validated['currency']),
            'status' => 'pending',
        ]);
        $audit->record($request, 'invoice.created', $invoice);

        return response()->json(['invoice' => $invoice], 201);
    }

    public function recordPayment(Request $request, Invoice $invoice, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasPermission('finance.manage'), 403);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['nullable', 'string', 'max:100'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:pending,completed,failed,refunded'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $payment = DB::transaction(function () use ($request, $invoice, $validated, $audit): Payment {
            $paidSoFar = (float) $invoice->payments()->where('status', 'completed')->sum('amount');
            abort_if($validated['status'] === 'completed' && $paidSoFar + (float) $validated['amount'] > (float) $invoice->amount, 422, 'Payment exceeds the invoice balance.');
            $payment = $invoice->payments()->create($validated + [
                'recorded_by' => $request->user()->id,
                'currency' => $invoice->currency,
                'paid_at' => $validated['paid_at'] ?? ($validated['status'] === 'completed' ? now() : null),
            ]);
            if ($validated['status'] === 'completed') {
                $paidTotal = $paidSoFar + (float) $validated['amount'];
                $invoice->forceFill(['status' => $paidTotal >= (float) $invoice->amount ? 'paid' : 'partially_paid'])->save();
            }
            $audit->record($request, 'invoice.payment_recorded', $payment);

            return $payment;
        });

        return response()->json(['payment' => $payment, 'invoice' => $invoice->fresh()], 201);
    }

    private function employerFor(Request $request): ?EmployerProfile
    {
        return EmployerProfile::query()->where(function ($query) use ($request): void {
            $query->where('owner_user_id', $request->user()->id)
                ->orWhereHas('staff', fn ($staff) => $staff->where('users.id', $request->user()->id));
        })->first();
    }
}
