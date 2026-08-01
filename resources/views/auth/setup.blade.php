<x-layouts.app title="إعداد الحساب الأول">
    <div class="auth-shell flex min-h-screen items-center justify-center px-4 py-10">
        <section class="auth-card w-full max-w-md p-6">
            <p dir="ltr" class="text-lg font-black text-slate-950">Albaraa Accounts Management System</p>
            <h1 class="mt-6 text-2xl font-black text-slate-950">إعداد الحساب الأول</h1>
            <p class="mt-2 text-sm leading-7 text-slate-600">أنشئ اسم المستخدم وكلمة المرور. بعد هذه الخطوة لن يمكن إنشاء حساب ثانٍ من صفحة الإعداد.</p>

            <form method="post" action="{{ route('setup.store') }}" class="mt-6 space-y-4">
                @csrf
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">اسم المستخدم</span>
                    <input name="username" value="{{ old('username') }}" required autofocus class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">كلمة المرور</span>
                    <input type="password" name="password" required class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">تأكيد كلمة المرور</span>
                    <input type="password" name="password_confirmation" required class="app-field mt-2 text-base">
                </label>
                <button class="btn-primary w-full text-base">إنشاء الحساب</button>
            </form>
        </section>
    </div>
</x-layouts.app>
