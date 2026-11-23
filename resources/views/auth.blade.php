@extends('layouts.app')
@section('content')
<div class="max-w-lg mx-auto bg-white p-8 rounded-[2rem] border border-[#F8BBD0] shadow-sm space-y-6">
    <!-- Tab Switcher Pembeli vs Jastiper -->
    <div class="grid grid-cols-2 gap-2 p-1.5 rounded-full bg-[#FCE4EC]">
        <a href="{{ route('auth', ['role' => 'buyer', 'mode' => $mode]) }}" class="py-2 text-center text-xs font-extrabold rounded-full transition {{ $role === 'buyer' ? 'bg-[#A64D69] text-white shadow-sm' : 'text-[#7A2E47]' }}">
            Akun Pembeli
        </a>
        <a href="{{ route('auth', ['role' => 'jastiper', 'mode' => $mode]) }}" class="py-2 text-center text-xs font-extrabold rounded-full transition {{ $role === 'jastiper' ? 'bg-[#88334E] text-white shadow-sm' : 'text-[#7A2E47]' }}">
            Akun Jastiper
        </a>
    </div>

    <div class="text-center space-y-1">
        <h1 class="font-serif-title text-2xl font-bold text-[#4A1D2C]">
            {{ $mode === 'signup' ? 'Daftar Akun ' . ($role === 'jastiper' ? 'Jastiper' : 'Pembeli') : 'Masuk ke Akun ' . ($role === 'jastiper' ? 'Jastiper' : 'Pembeli') }}
        </h1>
        <p class="text-xs text-[#8E5668]">
            {{ $mode === 'signup' ? 'Lengkapi identitas, alamat lengkap, dan kata sandi terverifikasi' : 'Masukkan Nama, Email (@gmail.com), dan Kata Sandi Anda' }}
        </p>
    </div>

    <form action="{{ route('auth.submit') }}" method="POST" id="strictAuthForm" class="space-y-4 text-xs">
        @csrf
        <input type="hidden" name="role" value="{{ $role }}">
        <input type="hidden" name="mode" value="{{ $mode }}">

        @if($mode === 'login')
            <!-- MODE LOG IN -->
            <div>
                <label class="block font-bold mb-1 text-[#4A1D2C]">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $rememberedName ?? '') }}" placeholder="Contoh: Risa Panjaitan" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">
            </div>

            <div>
                <label class="block font-bold mb-1 text-[#4A1D2C]">Email (Wajib @gmail.com) *</label>
                <input type="email" name="email" id="emailInput" value="{{ old('email', $rememberedEmail ?? '') }}" pattern="^[a-zA-Z0-9._%+\-]+@gmail\.com$" title="Email wajib menggunakan domain @gmail.com" placeholder="namaakun@gmail.com" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">
            </div>
        @else
            <!-- MODE SIGN UP -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1 text-[#4A1D2C]">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $rememberedName ?? '') }}" placeholder="Contoh: Risa Panjaitan" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">
                </div>
                <div>
                    <label class="block font-bold mb-1 text-[#4A1D2C]">Nomor Telepon / WA *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+62 812-xxxx-xxxx" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1 text-[#4A1D2C]">Email (Wajib @gmail.com) *</label>
                <input type="email" name="email" id="emailInput" value="{{ old('email', $rememberedEmail ?? '') }}" pattern="^[a-zA-Z0-9._%+\-]+@gmail\.com$" title="Email wajib menggunakan domain @gmail.com" placeholder="namaakun@gmail.com" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">
                <p class="text-[11px] text-[#8E5668] mt-1">Hanya menerima alamat email dengan domain <strong>@gmail.com</strong>.</p>
            </div>

            <div class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#FCE4EC] space-y-3">
                <p class="font-extrabold text-[#7A2E47] flex items-center gap-1.5">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Alamat Lengkap Domisili *
                </p>

                <div>
                    <label class="block font-bold mb-1 text-[#3D1824]">1. Provinsi *</label>
                    <select name="province" id="authProvSelect" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3.5 py-2.5 text-xs font-semibold">
                        <option value="">Memuat daftar provinsi...</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold mb-1 text-[#3D1824]">2. Kota / Kabupaten *</label>
                        <select name="city" id="authCitySelect" required disabled class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3.5 py-2.5 text-xs font-semibold disabled:opacity-60">
                            <option value="">-- Pilih Provinsi Dulu --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-[#3D1824]">3. Kecamatan *</label>
                        <select name="district" id="authDistSelect" required disabled class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3.5 py-2.5 text-xs font-semibold disabled:opacity-60">
                            <option value="">-- Pilih Kota/Kab Dulu --</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold mb-1 text-[#3D1824]">4. Kode Pos (5 Digit) *</label>
                        <input type="text" name="postal_code" id="authPostalInput" value="{{ old('postal_code') }}" pattern="[0-9]{5}" maxlength="5" placeholder="Otomatis / ketik 5 digit" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-[#3D1824]">Nama Jalan / Detail Alamat *</label>
                        <input type="text" name="street" value="{{ old('street') }}" placeholder="Contoh: Jl. Sisingamangaraja No. 12" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3.5 py-2.5 text-xs">
                    </div>
                </div>
            </div>
        @endif

        <!-- Kata Sandi dengan Validasi Kompleks -->
        <div>
            <label class="block font-bold mb-1 text-[#4A1D2C]">Kata Sandi *</label>
            <input type="password" name="password" id="passwordInput" placeholder="Minimal 8 karakter kombinasi lengkap" required class="w-full border border-[#F8BBD0] focus:border-[#A64D69] focus:outline-none rounded-2xl px-4 py-2.5">

            <div class="grid grid-cols-2 gap-1.5 mt-2.5 p-3 rounded-2xl bg-[#FFF7FA] border border-[#FCE4EC] text-[11px]">
                <span id="ruleLen" class="text-rose-500 font-semibold">• Minimal 8 karakter (8–10+)</span>
                <span id="ruleUpper" class="text-rose-500 font-semibold">• Minimal 1 Huruf Besar (A-Z)</span>
                <span id="ruleLower" class="text-rose-500 font-semibold">• Minimal 1 Huruf Kecil (a-z)</span>
                <span id="ruleNum" class="text-rose-500 font-semibold">• Minimal 1 Angka (0-9)</span>
                <span id="ruleSpec" class="text-rose-500 font-semibold col-span-2">• Minimal 1 Karakter Spesial (!@#$%^&*)</span>
            </div>
        </div>

        <!-- Ingat Saya & Lupa Password -->
        <div class="flex items-center justify-between text-xs pt-1">
            <label class="flex items-center gap-2 cursor-pointer font-semibold text-[#4A1D2C]">
                <input type="checkbox" name="remember_me" value="1" {{ ($rememberedEmail ?? '') ? 'checked' : '' }} class="accent-[#8E3B56] w-4 h-4 rounded">
                <span>Ingat saya</span>
            </label>

            @if($mode === 'login')
                <a href="{{ route('password.forgot') }}" class="font-extrabold text-[#8E3B56] hover:underline">
                    Lupa Password?
                </a>
            @endif
        </div>

        @if(session('lockout'))
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-bold flex items-center justify-between gap-2">
                <span>Akun terkunci (3x salah password).</span>
                <a href="{{ route('password.forgot') }}" class="px-3 py-1.5 rounded-full bg-rose-600 text-white font-extrabold hover:bg-rose-700 transition shrink-0">
                    Reset Password &rarr;
                </a>
            </div>
        @endif

        <button type="submit" class="w-full py-3.5 {{ $role === 'jastiper' ? 'bg-[#88334E] hover:bg-[#6E263D]' : 'bg-[#A64D69] hover:bg-[#88334E]' }} text-white font-extrabold text-xs rounded-full shadow transition">
            {{ $mode === 'signup' ? 'Daftar & Lanjutkan' : 'Masuk Sekarang' }}
        </button>
    </form>

    <p class="text-center text-xs text-[#8E5668]">
        @if($mode === 'login')
            Belum punya akun? <a href="{{ route('auth', ['role' => $role, 'mode' => 'signup']) }}" class="font-extrabold underline text-[#A64D69]">Daftar Sekarang</a>
        @else
            Sudah punya akun? <a href="{{ route('auth', ['role' => $role, 'mode' => 'login']) }}" class="font-extrabold underline text-[#A64D69]">Masuk</a>
        @endif
    </p>
</div>

<script>
const pwdInput = document.getElementById('passwordInput');
const emailInput = document.getElementById('emailInput');
const form = document.getElementById('strictAuthForm');

function checkPasswordRules(val) {
    const checks = {
        ruleLen: val.length >= 8,
        ruleUpper: /[A-Z]/.test(val),
        ruleLower: /[a-z]/.test(val),
        ruleNum: /[0-9]/.test(val),
        ruleSpec: /[^A-Za-z0-9]/.test(val),
    };
    Object.entries(checks).forEach(([id, ok]) => {
        const el = document.getElementById(id);
        el.className = ok ? 'text-emerald-600 font-bold' : 'text-rose-500 font-semibold';
        if (id === 'ruleSpec') el.className += ' col-span-2';
    });
    return Object.values(checks).every(Boolean);
}

pwdInput.addEventListener('input', () => checkPasswordRules(pwdInput.value));

form.addEventListener('submit', function(e) {
    const emailOk = /^[a-zA-Z0-9._%+-]+@gmail\.com$/i.test(emailInput.value.trim());
    if (!emailOk) {
        e.preventDefault();
        alert('Email wajib menggunakan domain @gmail.com!');
        emailInput.focus();
        return;
    }
    if (!checkPasswordRules(pwdInput.value)) {
        e.preventDefault();
        alert('Kata sandi belum memenuhi syarat: minimal 8 karakter, mengandung huruf besar, huruf kecil, angka, dan karakter spesial.');
        pwdInput.focus();
    }
});
</script>

<script>
(function () {
    const provSelect  = document.getElementById('authProvSelect');
    const citySelect  = document.getElementById('authCitySelect');
    const distSelect  = document.getElementById('authDistSelect');
    const postalInput = document.getElementById('authPostalInput');

    if (!provSelect) return;

    const API_BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api';
    const KODEPOS_POPULER = {
        "Laguboti": "22381", "Balige": "22312", "Porsea": "22384", "Silaen": "22382",
        "Medan Baru": "20153", "Medan Selayang": "20132", "Medan Kota": "20212",
        "Kebayoran Baru": "12110", "Tebet": "12810", "Setiabudi": "12910", "Menteng": "10310",
        "Coblong": "40132", "Sukajadi": "40162", "Gubeng": "60281", "Denpasar Barat": "80111"
    };

    function toTitleCase(str) {
        return str.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
    }

    fetch(`${API_BASE}/provinces.json`)
        .then(res => res.json())
        .then(data => {
            provSelect.innerHTML = '<option value="">-- Pilih Provinsi --</option>';
            data.forEach(item => {
                const name = toTitleCase(item.name);
                provSelect.innerHTML += `<option value="${name}" data-id="${item.id}">${name}</option>`;
            });
        })
        .catch(() => {
            provSelect.innerHTML = '<option value="">Gagal memuat provinsi</option>';
        });

    provSelect.addEventListener('change', () => {
        const opt = provSelect.options[provSelect.selectedIndex];
        const provId = opt ? opt.getAttribute('data-id') : null;

        citySelect.innerHTML = '<option value="">Memuat kota/kabupaten...</option>';
        citySelect.disabled = true;
        distSelect.innerHTML = '<option value="">-- Pilih Kota/Kab Dulu --</option>';
        distSelect.disabled = true;
        postalInput.value = '';

        if (!provId) {
            citySelect.innerHTML = '<option value="">-- Pilih Provinsi Dulu --</option>';
            return;
        }

        fetch(`${API_BASE}/regencies/${provId}.json`)
            .then(res => res.json())
            .then(data => {
                citySelect.innerHTML = '<option value="">-- Pilih Kota/Kabupaten --</option>';
                data.forEach(item => {
                    const name = toTitleCase(item.name);
                    citySelect.innerHTML += `<option value="${name}" data-id="${item.id}">${name}</option>`;
                });
                citySelect.disabled = false;
            });
    });

    citySelect.addEventListener('change', () => {
        const opt = citySelect.options[citySelect.selectedIndex];
        const cityId = opt ? opt.getAttribute('data-id') : null;

        distSelect.innerHTML = '<option value="">Memuat kecamatan...</option>';
        distSelect.disabled = true;
        postalInput.value = '';

        if (!cityId) {
            distSelect.innerHTML = '<option value="">-- Pilih Kota/Kab Dulu --</option>';
            return;
        }

        fetch(`${API_BASE}/districts/${cityId}.json`)
            .then(res => res.json())
            .then(data => {
                distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                data.forEach(item => {
                    const name = toTitleCase(item.name);
                    distSelect.innerHTML += `<option value="${name}">${name}</option>`;
                });
                distSelect.disabled = false;
            });
    });

    distSelect.addEventListener('change', async () => {
        const distName = distSelect.value;
        postalInput.value = '';
        if (!distName) return;

        if (KODEPOS_POPULER[distName]) {
            postalInput.value = KODEPOS_POPULER[distName];
            return;
        }

        postalInput.placeholder = 'Mencari kode pos...';
        try {
            const res = await fetch(`https://kodepos.vercel.app/search?q=${encodeURIComponent(distName)}`);
            const json = await res.json();
            if (json && json.data && json.data.length > 0 && json.data[0].code) {
                postalInput.value = json.data[0].code;
            } else {
                postalInput.placeholder = 'Ketik 5 digit kode pos';
            }
        } catch (e) {
            postalInput.placeholder = 'Ketik 5 digit kode pos';
        }
    });
})();
</script>
@endsection