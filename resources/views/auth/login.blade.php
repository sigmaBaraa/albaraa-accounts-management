<x-layouts.app title="تسجيل الدخول">
    <div class="auth-shell flex min-h-screen items-center justify-center px-4 py-10">
        <section class="auth-card w-full max-w-md p-6">
            <p dir="ltr" class="text-lg font-black text-slate-950">Albaraa Accounts Management System</p>
            <h1 class="mt-6 text-2xl font-black text-slate-950">تسجيل الدخول</h1>
            <p class="mt-2 text-sm leading-7 text-slate-600">ادخل إلى حساب المشروع الوحيد.</p>

            <form method="post" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">اسم المستخدم</span>
                    <input name="username" value="{{ old('username') }}" required autofocus class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">كلمة المرور</span>
                    <input type="password" name="password" required class="app-field mt-2 text-base">
                </label>
                <label class="flex items-center gap-3 text-sm font-bold text-slate-700">
                    <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    <span>البقاء مسجلًا</span>
                </label>
                <button class="btn-primary w-full text-base">دخول</button>
            </form>
        </section>
    </div>
</x-layouts.app>
