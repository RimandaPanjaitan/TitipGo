@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto py-8">
    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-7 sm:p-8 shadow-sm space-y-5 text-xs">
        <div class="text-center space-y-1">
            <h1 class="font-serif-title text-2xl font-bold text-[#3D1824]">Verifikasi Kode OTP</h1>
            <p class="text-[#7A4958]">
                Masukkan 6 digit kode OTP yang dikirim ke nomor WA/SMS <strong>{{ $phone }}</strong>
                ({{ $purpose === 'unlock' ? 'untuk membuka kunci akun' : 'untuk aktivasi akun baru' }}).
            </p>
        </div>

        <form action="{{ route('otp.verify') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">Kode OTP (6 Digit) *</label>
                <input type="text" name="otp_code" maxlength="6" pattern="[0-9]{6}" placeholder="Contoh: 123456" required autofocus class="w-full text-center tracking-[0.4em] text-lg font-mono font-black bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3">
            </div>

            <button type="submit" class="w-full py-3.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl shadow transition">
                Verifikasi OTP &rarr;
            </button>
        </form>

        <form action="{{ route('otp.resend') }}" method="POST" class="text-center">
            @csrf
            <button type="submit" class="text-xs font-extrabold text-[#8E3B56] hover:underline">
                Kirim Ulang Kode OTP
            </button>
        </form>
    </div>
</div>
@endsection