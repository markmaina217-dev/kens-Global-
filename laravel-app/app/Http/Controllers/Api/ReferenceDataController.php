<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use Illuminate\Http\JsonResponse;

class ReferenceDataController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'countries' => Country::query()->where('is_active', true)->orderBy('name')->get(['code', 'name']),
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->get(['code', 'name', 'symbol']),
            'languages' => Language::query()->where('is_active', true)->orderBy('name')->get(['code', 'name']),
        ]);
    }
}
