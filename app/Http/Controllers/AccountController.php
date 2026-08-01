<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        return view('account.index');
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'تم تحديث اسم المستخدم.');
    }

    public function password(ChangePasswordRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'تم تغيير كلمة المرور.');
    }
}
