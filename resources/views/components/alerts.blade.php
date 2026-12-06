@if (session('success'))
    <div class="mb-4 rounded-xl border-[3px] border-black bg-primary-container px-4 py-3 text-black shadow-md" role="status">
        {{ session('success') }}
        @if (session('temp_password'))
            <p class="mt-2">Kata sandi sementara: <code class="rounded border-2 border-black bg-white px-2 py-1 font-mono text-lg font-bold tracking-wider select-all">{{ session('temp_password') }}</code></p>
            <p class="mt-1 text-body-sm">Catat sekarang, kata sandi ini tidak ditampilkan lagi. Minta pemilik akun menggantinya di menu Profil.</p>
        @endif
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-xl border-[3px] border-black bg-[#ff9c9c] px-4 py-3 text-black shadow-md" role="alert">
        <p class="font-semibold">Periksa kembali isian berikut:</p>
        <ul class="ml-5 list-disc">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif