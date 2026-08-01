@php($pageTitle = 'المزيد')

<x-layouts.app :page-title="$pageTitle">
    <section class="grid gap-6 lg:grid-cols-2">
        <form method="post" action="{{ route('account.update') }}" class="app-panel p-4 sm:p-6">
            @csrf
            @method('PATCH')
            <h2 class="section-title">إعدادات الحساب</h2>
            <label class="mt-5 block">
                <span class="text-sm font-bold text-slate-700">اسم المستخدم</span>
                <input name="username" value="{{ old('username', auth()->user()->username) }}" required class="app-field mt-2 text-base">
            </label>
            <button class="btn-primary mt-4">تحديث الاسم</button>
        </form>

        <form method="post" action="{{ route('account.password') }}" class="app-panel p-4 sm:p-6">
            @csrf
            @method('PATCH')
            <h2 class="section-title">تغيير كلمة المرور</h2>
            <div class="mt-5 grid gap-4">
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">كلمة المرور الجديدة</span>
                    <input type="password" name="password" required class="app-field mt-2 text-base">
                </label>
                <label class="block">
                    <span class="text-sm font-bold text-slate-700">تأكيد كلمة المرور</span>
                    <input type="password" name="password_confirmation" required class="app-field mt-2 text-base">
                </label>
            </div>
            <button class="btn-dark mt-4">تغيير كلمة المرور</button>
        </form>
    </section>

    <section class="app-panel mt-6 flex flex-wrap gap-3 p-4 sm:p-6">
        <a href="{{ route('trash.index') }}" class="btn-secondary">سلة المحذوفات</a>
        <a href="{{ route('export.xlsx') }}" class="btn-secondary">تصدير Excel</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="btn-dark">تسجيل الخروج</button>
        </form>
    </section>
</x-layouts.app>
