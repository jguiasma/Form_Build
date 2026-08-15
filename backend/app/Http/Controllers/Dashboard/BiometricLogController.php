<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\BiometricAttemptLog;

class BiometricLogController extends Controller
{
    public function index()
    {
        $logs = BiometricAttemptLog::with(['account', 'form'])
            ->latest()
            ->paginate(25);

        return view('dashboard.biometric-logs.index', compact('logs'));
    }
}
