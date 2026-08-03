<!doctype html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0d241d">
        <title>{{ $title ?? 'Albaraa Accounts Management System' }}</title>
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="/icon.svg" type="image/svg+xml">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen font-sans text-slate-950 antialiased">
        @php
            $navItems = [
                ['route' => 'dashboard', 'label' => 'الرئيسية', 'icon' => 'M4 12l8-8 8 8M6 10v10h12V10'],
                ['route' => 'transactions.index', 'label' => 'العمليات', 'icon' => 'M7 7h10M7 12h10M7 17h6'],
                ['route' => 'smart-input.index', 'label' => 'إدخال ذكي', 'icon' => 'M12 3v18M3 12h18M6 6l12 12'],
                ['route' => 'contracts.index', 'label' => 'العقود', 'icon' => 'M7 4h10v16H7zM9 8h6M9 12h6'],
                ['route' => 'audit-logs.index', 'label' => 'سجل التدقيق', 'icon' => 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
                ['route' => 'account.index', 'label' => 'الإعدادات', 'icon' => 'M12 15.5A3.5 3.5 0 1 0 12 8a3.5 3.5 0 0 0 0 7.5ZM19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06-2 3.46-.08-.02a1.65 1.65 0 0 0-1.82.33 1.65 1.65 0 0 0-.49 1.17V22h-4v-.18a1.65 1.65 0 0 0-.49-1.17 1.65 1.65 0 0 0-1.82-.33l-.08.02-2-3.46.06-.06A1.65 1.65 0 0 0 7.4 15 1.65 1.65 0 0 0 6.23 14H6v-4h.23A1.65 1.65 0 0 0 7.4 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06 2-3.46.08.02a1.65 1.65 0 0 0 1.82-.33A1.65 1.65 0 0 0 11.4 2.2V2h4v.2a1.65 1.65 0 0 0 .49 1.15 1.65 1.65 0 0 0 1.82.33l.08-.02 2 3.46-.06.06A1.65 1.65 0 0 0 19.4 9c.2.56.65.98 1.17 1H21v4h-.43c-.52.02-.97.44-1.17 1Z'],
            ];
            $mobileNavItems = [
                ['route' => 'dashboard', 'label' => 'الرئيسية', 'icon' => 'M4 12l8-8 8 8M6 10v10h12V10'],
                ['route' => 'transactions.index', 'label' => 'العمليات', 'icon' => 'M7 7h10M7 12h10M7 17h6'],
                ['route' => 'smart-input.index', 'label' => 'إدخال ذكي', 'icon' => 'M12 3v18M3 12h18M6 6l12 12'],
                ['route' => 'contracts.index', 'label' => 'العقود', 'icon' => 'M7 4h10v16H7zM9 8h6M9 12h6'],
                ['route' => 'audit-logs.index', 'label' => 'السجل', 'icon' => 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11'],
            ];
        @endphp

        <div class="min-h-screen">
            @auth
                <aside class="app-sidebar fixed inset-y-0 right-0 z-20 hidden w-[280px] border-l lg:block">
                    <div class="flex h-full flex-col">
                        <div class="app-sidebar-brand px-7 py-8">
                            <div class="flex items-center gap-4" dir="ltr">
                                <div class="grid h-14 w-14 place-items-center text-[#d99d35]">
                                    <svg viewBox="0 0 24 24" class="h-12 w-12" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 20V9l5-3v14M9 20V4l6 3v13M15 20v-8l5 2v6M3 20h18"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-2xl font-black tracking-normal text-white">Albaraa</p>
                                    <p class="mt-1 whitespace-nowrap text-[10px] font-bold text-emerald-400">Accounts Management System</p>
                                </div>
                            </div>
                        </div>
                        <nav class="flex-1 space-y-2 px-5 py-4">
                            @foreach ($navItems as $item)
                                <a href="{{ route($item['route']) }}" class="app-nav-link {{ request()->routeIs($item['route']) ? 'app-nav-link-active' : '' }} flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                            <div class="my-5 border-t border-white/10"></div>
                            <a href="{{ route('transactions.index', ['paid_by' => 'father']) }}" class="app-nav-link flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>الأطراف</span>
                            </a>
                            <a href="{{ route('transactions.index', ['kind' => 'expense']) }}" class="app-nav-link flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18v12H3zM16 11h2M7 7V5h10v2"/></svg>
                                <span>المصروفات</span>
                            </a>
                            <a href="{{ route('transactions.index', ['funding_source' => 'personal']) }}" class="app-nav-link flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7H14a3.5 3.5 0 0 1 0 7H6"/></svg>
                                <span>المستحقات</span>
                            </a>
                            <a href="{{ route('export.xlsx') }}" class="app-nav-link flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 17l6-6 4 4 7-9M21 21H3"/></svg>
                                <span>التقارير</span>
                            </a>
                            <div class="my-5 border-t border-white/10"></div>
                            <a href="{{ route('trash.index') }}" class="app-nav-link flex items-center gap-4 rounded-md px-4 py-3 font-bold transition">
                                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M9 10v8M15 10v8M5 6l1 16h12l1-16"/></svg>
                                <span>سلة المحذوفات</span>
                            </a>
                        </nav>
                        <form method="post" action="{{ route('logout') }}" class="border-t border-white/10 p-5">
                            @csrf
                            <button class="w-full rounded-md bg-white/10 px-4 py-3 text-sm font-bold text-white transition hover:bg-white/15">تسجيل الخروج</button>
                        </form>
                    </div>
                </aside>
            @endauth

            <div class="min-w-0 @auth lg:pr-[280px] @endauth">
                @auth
                    <header class="px-3 pt-3 lg:px-4">
                        <div class="app-topbar flex min-h-20 items-center justify-between gap-4 border px-5">
                            <div class="min-w-0">
                                <h1 class="text-2xl font-black text-[#20262b]">{{ $pageTitle === 'الرئيسية' ? 'لوحة التحكم' : ($pageTitle ?? 'لوحة التحكم') }}</h1>
                            </div>
                            <a href="{{ route('transactions.create') }}" class="btn-primary hidden md:inline-flex">
                                <svg viewBox="0 0 24 24" class="ml-2 h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                إضافة عملية
                            </a>
                        </div>
                    </header>
                @endauth

                <main class="@auth px-3 pb-28 pt-5 lg:px-4 lg:pb-5 @else min-h-screen @endauth">
                    @if (session('status'))
                        <div class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-900 shadow-sm">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-900 shadow-sm">
                            <p>تحقق من الحقول التالية:</p>
                            <ul class="mt-2 list-inside list-disc space-y-1 font-medium">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                @auth
                    <nav class="app-mobile-nav fixed inset-x-0 bottom-0 z-30 border-t px-2 pb-[env(safe-area-inset-bottom)] pt-2 shadow-[0_-10px_30px_rgba(15,23,42,0.08)] lg:hidden">
                        <div class="grid grid-cols-5 gap-1">
                            @foreach ($mobileNavItems as $item)
                                <a href="{{ route($item['route']) }}" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-md px-1 text-[11px] font-black transition {{ request()->routeIs($item['route']) ? 'bg-emerald-50 text-emerald-800 shadow-sm' : 'text-slate-500' }}">
                                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </nav>
                @endauth
            </div>
        </div>
    </body>
</html>
