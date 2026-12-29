<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function candidate(): View
    {
        return view('candidate.dashboard');
    }

    public function employer(): View
    {
        return view('employer.dashboard');
    }

    public function admin(): View
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'users' => User::query()->latest()->paginate(12),
        ]);
    }
}
