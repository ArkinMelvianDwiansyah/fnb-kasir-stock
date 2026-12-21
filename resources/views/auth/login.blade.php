<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ config('app.name', 'F&B Kasir & Stock') }}</title>

    @php $storeData = \App\Models\Store::first(); @endphp
    @if($storeData && $storeData->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $storeData->logo_path) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        button { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
    </style>
</head>
<body class="bg-[#F6F8FB] text-slate-900 min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 selection:bg-sky-600 selection:text-white">

    @php
        $storeName = $storeData->name ?? config('app.name', 'Tave POS');
        $demoAccounts = [
            [
                'role' => 'Owner',
                'email' => 'owner@nusaindah.com',
                'desc' => 'Akses Penuh & Karyawan',
                'badge' => 'bg-sky-100 text-sky-800 border-sky-200',
            ],
            [
                'role' => 'Admin Toko',
                'email' => 'admin@nusaindah.com',
                'desc' => 'Menu, Varian, Stok & Laporan',
                'badge' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            ],
            [
                'role' => 'Kasir',
                'email' => 'kasir@nusaindah.com',
                'desc' => 'POS, Denah Meja & Open Bill',
                'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            ],
        ];
    @endphp

    <!-- Top Brand Bar -->
    <div class="w-full max-w-4xl flex items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            @if($storeData && $storeData->logo_path)
                <img src="{{ asset('storage/' . $storeData->logo_path) }}" alt="Logo" class="h-8 w-8 rounded-lg object-contain bg-white border border-slate-200 p-0.5">
            @else
                <div class="w-8 h-8 rounded-lg bg-sky-600 text-white flex items-center justify-center font-extrabold text-sm">
                    {{ strtoupper(substr($storeName, 0, 1)) }}
                </div>
            @endif
            <span class="font-bold text-sm text-slate-900">{{ $storeName }}</span>
        </div>
    </div>

    <!-- Main Airy Split Card -->
    <div class="w-full max-w-4xl bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12"
         x-data="{
             email: @js(old('email', '')),
             password: '',
             showPwd: false,
             submittingRole: '',
             loginAsDemo(role, demoEmail) {
                 if (this.submittingRole) return;
                 this.email = demoEmail;
                 this.password = 'password123';
                 this.submittingRole = role;
                 this.$nextTick(() => {
                     this.$refs.loginForm.submit();
                 });
             }
         }">

        <!-- Left Form -->
        <div class="lg:col-span-6 p-6 sm:p-10 flex flex-col justify-center">
            <div class="mb-7">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 border border-sky-100 text-xs font-semibold mb-3">
                    Point of Sale — F&amp;B Edition
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Selamat Datang</h1>
                <p class="text-sm text-slate-600 mt-1.5">Masuk untuk mulai melayani pesanan dan memantau outlet.</p>
            </div>

            @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm mb-5 flex items-start gap-2.5" role="alert">
                <svg class="w-4 h-4 shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span class="font-medium">{{ $errors->first() ?: 'Email atau kata sandi salah. Silakan periksa kembali.' }}</span>
            </div>
            @endif

            <form x-ref="loginForm" action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                    <input type="email"
                           id="email"
                           name="email"
                           x-model="email"
                           required
                           autofocus
                           placeholder="nama@toko.com"
                           class="w-full px-3.5 py-2.5 text-sm bg-[#F8FAFC] border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <input :type="showPwd ? 'text' : 'password'"
                               id="password"
                               name="password"
                               x-model="password"
                               required
                               placeholder="Masukkan kata sandi"
                               class="w-full px-3.5 pr-11 py-2.5 text-sm bg-[#F8FAFC] border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        <button type="button"
                                @click="showPwd = !showPwd"
                                class="absolute inset-y-0 right-0 px-3 text-slate-500 hover:text-slate-800 flex items-center"
                                aria-label="Tampilkan atau sembunyikan kata sandi">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-xs text-slate-500">F&amp;B POS Edition</span>
                </div>

                <button type="submit"
                        :disabled="Boolean(submittingRole)"
                        class="w-full py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-sm shadow-sm shadow-sky-600/20 transition-colors disabled:opacity-70">
                    <span x-text="submittingRole ? ('Masuk sebagai ' + submittingRole + '...') : 'Masuk Sekarang'">Masuk Sekarang</span>
                </button>
            </form>

            <!-- Mobile Quick Demo Login (visible below lg) -->
            <div class="lg:hidden mt-6 pt-5 border-t border-slate-100">
                <p class="text-xs font-bold text-slate-700 mb-2.5">Masuk Cepat Akun Demo:</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach($demoAccounts as $acc)
                    <button type="button"
                            @click="loginAsDemo('{{ $acc['role'] }}', '{{ $acc['email'] }}')"
                            :disabled="Boolean(submittingRole)"
                            class="px-2.5 py-2.5 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:bg-sky-50 hover:border-sky-300 text-center transition-colors disabled:opacity-60">
                        <span class="block text-xs font-bold text-slate-900">{{ $acc['role'] === 'Admin Toko' ? 'Admin' : $acc['role'] }}</span>
                        <span class="block text-[10px] text-sky-700 font-semibold mt-0.5">Klik Masuk</span>
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Visual Showcase & 1-Click Demo Login -->
        <div class="hidden lg:flex lg:col-span-6 bg-[#F0F7FF] border-l border-slate-100 p-8 flex-col justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-sky-700">Fitur Kasir F&amp;B</p>
                <h2 class="text-xl font-extrabold text-slate-900 mt-1">Alur kasir cepat untuk kafe &amp; resto.</h2>
                <p class="text-sm text-slate-600 mt-2">Dilengkapi Open Bill, Denah Meja, Varian &amp; Topping, Struk Dapur, serta katalog foto bersih.</p>
            </div>

            <div class="grid grid-cols-2 gap-3 my-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3 flex flex-col items-center">
                    <img src="{{ asset('images/demo-fnb/iced-latte.jpg') }}" alt="Iced Coffee Latte" class="w-20 h-20 object-contain rounded-xl">
                    <span class="text-xs font-bold text-slate-800 mt-2">Iced Coffee Latte</span>
                    <span class="text-[11px] font-semibold text-sky-700 tabular-nums">Rp 28.000</span>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3 flex flex-col items-center">
                    <img src="{{ asset('images/demo-fnb/caramel-macchiato.jpg') }}" alt="Caramel Macchiato" class="w-20 h-20 object-contain rounded-xl">
                    <span class="text-xs font-bold text-slate-800 mt-2">Caramel Macchiato</span>
                    <span class="text-[11px] font-semibold text-sky-700 tabular-nums">Rp 32.000</span>
                </div>
            </div>

            <!-- 1-Click Demo Role Cards -->
            <div class="bg-white/95 rounded-2xl border border-sky-200/80 p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-extrabold text-slate-900">Masuk Cepat — Akun Demo</p>
                    <span class="text-[11px] font-medium text-slate-500">Klik peran untuk langsung masuk</span>
                </div>

                <div class="space-y-1.5">
                    @foreach($demoAccounts as $acc)
                    <button type="button"
                            @click="loginAsDemo('{{ $acc['role'] }}', '{{ $acc['email'] }}')"
                            :disabled="Boolean(submittingRole)"
                            class="w-full px-3 py-2 rounded-xl border border-slate-200/90 bg-[#F8FAFC] hover:bg-sky-50 hover:border-sky-400 flex items-center justify-between gap-2.5 text-left transition-all group disabled:opacity-60">
                        <div class="min-w-0 flex items-center gap-2.5">
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border shrink-0 {{ $acc['badge'] }}">
                                {{ $acc['role'] }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ $acc['desc'] }}</p>
                                <p class="text-[10.5px] font-mono text-slate-500 truncate">{{ $acc['email'] }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-sky-700 group-hover:translate-x-0.5 transition-transform shrink-0">
                            <span x-text="submittingRole === '{{ $acc['role'] }}' ? 'Masuk...' : 'Masuk'">Masuk</span>
                            <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                        </span>
                    </button>
                    @endforeach
                </div>

                <p class="text-[11px] text-slate-400 text-center pt-0.5">Password default semua akun demo: <code class="font-mono text-slate-600">password123</code></p>
            </div>
        </div>
    </div>

    <p class="text-xs text-slate-500 mt-5">&copy; {{ date('Y') }} {{ config('app.name', 'F&B Kasir & Stock') }}</p>
</body>
</html>
