<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function show(): RedirectResponse|View
    {
        if (User::exists()) {
            abort(404);
        }

        return view('auth.setup');
    }

    public function store(SetupRequest $request): RedirectResponse
    {
        User::create($request->validated());
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'تم إنشاء الحساب الأول بنجاح. سجّل الدخول الآن.');
    }
}
