<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - NUSAINDAH POS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .error-blob {
            position: absolute;
            filter: blur(80px);
            z-index: -1;
            opacity: 0.5;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(-20px) scale(1.05); }
            100% { transform: translateY(0px) scale(1); }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex items-center justify-center min-h-screen p-4 overflow-hidden relative">
    
    <!-- Background Decor -->
    <div class="error-blob bg-emerald-200 w-96 h-96 rounded-full top-0 left-0 -translate-x-1/2 -translate-y-1/2"></div>
    <div class="error-blob bg-teal-200 w-96 h-96 rounded-full bottom-0 right-0 translate-x-1/3 translate-y-1/3" style="animation-delay: -3s;"></div>

    <div class="max-w-2xl w-full text-center space-y-8 relative z-10 bg-white/60 backdrop-blur-xl p-10 md:p-16 rounded-3xl shadow-2xl shadow-slate-200/50 border border-white">
        <!-- Icon -->
        <div class="flex justify-center mb-6">
            @yield('icon')
        </div>
        
        <div class="space-y-4">
            <h1 class="text-7xl md:text-9xl font-extrabold tracking-tight text-transparent bg-clip-text bg-gradient-to-br @yield('gradient', 'from-emerald-500 to-teal-600') drop-shadow-sm">
                @yield('code')
            </h1>
            <h2 class="text-2xl md:text-4xl font-bold text-slate-800 tracking-tight">
                @yield('message')
            </h2>
            <p class="text-slate-500 max-w-md mx-auto text-base md:text-lg leading-relaxed">
                @yield('description')
            </p>
        </div>

        <div class="pt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-medium rounded-xl transition-all shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Kembali
            </a>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-emerald-500 hover:bg-emerald-600 text-white font-medium rounded-xl transition-all shadow-lg shadow-emerald-500/30 hover:shadow-emerald-500/50 hover:-translate-y-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                Dashboard
            </a>
        </div>
    </div>
</body>
</html>
