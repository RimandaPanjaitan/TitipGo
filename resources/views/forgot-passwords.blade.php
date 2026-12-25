@extends('layouts.app')
@section('content')
<div class="max-w-md mx-auto py-10">
    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-7 sm:p-8 shadow-sm space-y-5 text-xs">
        <div class="space-y-1">
            <span class="inline-block px-3 py-1 rounded-full bg-[#FCE4EC] text-[#8E3B56] font-extrabold text-[11px]">
                Pemulihan Akun
            </span>
            <h1 class="font-serif-title text-2xl font-bold text-[#3D1824] pt-1">Atur Ulang Kata Sandi</h1>
            <p class="text-[#7A4958]">Masukkan email Gmail terdaftar dan buat kata sandi baru untuk membuka kunci akun Anda.</p>
        </div>

        <form action="{{ route('password.reset') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">Email Terdaftar (@gmail.com) *</label>
                <input type="email" name="email" value="{{ old('email', $email ?? '') }}" placeholder="nama@gmail.com" required
                       class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-semibold">
            </div>

            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">Kata Sandi Baru *</label>
                <input type="password" name="new_password" placeholder="Min. 8 karakter (Huruf besar, kecil, angka, simbol)" required
                       class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3">
            </div>

            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">Konfirmasi Kata Sandi Baru *</label>
                <input type="password" name="new_password_confirmation" placeholder="Ulangi kata sandi baru" required
                       class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3">
            </div>

            <button type="submit" class="w-full py-3.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl shadow transition">
                Simpan Kata Sandi Baru &rarr;
            </button>
        </form>

        <div class="text-center pt-2 border-t border-[#FCE4EC]">
            <a href="{{ route('auth', ['mode' => 'login']) }}" class="font-bold text-[#8E3B56] hover:underline">
                &larr; Kembali ke Halaman Masuk (Log In)
            </a>
        </div>
    </div>
</div>
@endsection