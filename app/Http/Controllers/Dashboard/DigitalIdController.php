<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DigitalIdController extends Controller
{
    public function show(Request $request)
    {
        $user = Auth::user();

        abort_if($user->isStudent() && ! $user->isAlumni(), 403, 'Digital Alumni ID is exclusively available for verified alumni.');

        $alumni = $user->alumni;

        if ($alumni) {
            $alumni->load('batch');
        }

        return view('dashboard.digital-id', [
            'user' => $user,
            'alumni' => $alumni,
            'isVerified' => $alumni?->isVerified() ?? false,
            'isPending' => $alumni?->isPendingVerification() ?? false,
            'isRejected' => $alumni?->isVerificationRejected() ?? false,
        ]);
    }
}
