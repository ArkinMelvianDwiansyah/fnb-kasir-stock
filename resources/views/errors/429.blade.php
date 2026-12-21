@extends('errors::layout')

@section('title', 'Too Many Requests')
@section('code', '429')
@section('message', 'Terlalu Banyak Permintaan')
@section('description')
    <div id="countdown-text">Anda telah melakukan percobaan terlalu sering dalam waktu singkat. Demi keamanan, mohon tunggu <span id="timer" class="font-bold text-orange-600">60</span> detik sebelum mencoba kembali.</div>
    
    <script>
        let timeLeft = {{ isset($exception) && method_exists($exception, 'getHeaders') && isset($exception->getHeaders()['Retry-After']) ? $exception->getHeaders()['Retry-After'] : 60 }};
        const timerElement = document.getElementById('timer');
        
        // Update initial value
        if(timerElement) timerElement.innerText = timeLeft;

        const interval = setInterval(() => {
            timeLeft--;
            if (timeLeft <= 0) {
                clearInterval(interval);
                const textContainer = document.getElementById('countdown-text');
                if(textContainer) {
                    textContainer.innerHTML = "Waktu tunggu selesai. <a href='javascript:window.location.reload()' class='text-orange-600 font-bold underline hover:text-orange-700'>Coba Login Kembali</a>";
                }
            } else {
                if(timerElement) timerElement.innerText = timeLeft;
            }
        }, 1000);
    </script>
@endsection
@section('gradient', 'from-amber-500 to-orange-600')

@section('icon')
<div class="bg-amber-100 p-4 rounded-full text-amber-600 mb-2 ring-8 ring-amber-50">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
        <line x1="12" y1="9" x2="12" y2="13"></line>
        <line x1="12" y1="17" x2="12.01" y2="17"></line>
    </svg>
</div>
@endsection
