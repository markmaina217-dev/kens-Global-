<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmployerInquiry;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployerInquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'destination_country' => ['required', 'string', 'max:100'],
            'position' => ['required', 'string', 'max:255'],
            'workers_needed' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'target_start_date' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'min:10', 'max:20000'],
        ]);

        $inquiry = EmployerInquiry::create($validated);

        return response()->json([
            'message' => 'Thank you. KensGlobal has received your workforce request and will contact you.',
            'reference' => $inquiry->getKey(),
        ], 201);
    }

    public function index(Request $request, AuditLogger $audit): JsonResponse
    {
        $inquiries = EmployerInquiry::query()->latest()->paginate(25);
        foreach ($inquiries as $inquiry) {
            $audit->access($request, $inquiry, 'Review employer workforce inquiry');
        }

        return response()->json($inquiries);
    }
}
