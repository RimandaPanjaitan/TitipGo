@extends('layouts.app')
@section('content')
<div class="max-w-xl mx-auto py-8">
    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-7 sm:p-8 shadow-sm space-y-5 text-xs">
        <div class="space-y-1">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#8E3B56]">Langkah 2 dari 3</p>
            <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#3D1824]">Atur Lokasi Pengiriman</h1>
            <p class="text-[#7A4958]">Pilih alamat lengkap seluruh Indonesia (Provinsi, Kota/Kabupaten, Kecamatan, & Kode Pos).</p>
        </div>

        <form action="{{ route('location.save') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="next" value="{{ $next }}">

            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">1. Provinsi *</label>
                <select name="province" id="provSelect" required class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-semibold">
                    <option value="">Memuat daftar provinsi...</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold mb-1 text-[#3D1824]">2. Kota / Kabupaten *</label>
                    <select name="city" id="citySelect" required disabled class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-semibold disabled:opacity-60">
                        <option value="">-- Pilih Provinsi Dulu --</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1 text-[#3D1824]">3. Kecamatan *</label>
                    <select name="district" id="distSelect" required disabled class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-semibold disabled:opacity-60">
                        <option value="">-- Pilih Kota/Kab Dulu --</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold mb-1 text-[#3D1824]">4. Kode Pos (5 Digit) *</label>
                <input type="text" name="postal_code" id="postalInput" maxlength="5" pattern="[0-9]{5}" placeholder="Contoh: 22381" required class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-mono font-bold">
            </div>

            <button type="submit" class="w-full py-3.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl shadow transition">
                Simpan Lokasi & Lanjutkan &rarr;
            </button>
        </form>
    </div>
</div>

<script>
const API_BASE   = 'https://www.emsifa.com/api-wilayah-indonesia/api';
const provSelect = document.getElementById('provSelect');
const citySelect = document.getElementById('citySelect');
const distSelect = document.getElementById('distSelect');

function toTitleCase(str) {
    return str.toLowerCase().replace(/\b\w/g, char => char.toUpperCase());
}

// 1. Muat Semua 38 Provinsi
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
        provSelect.innerHTML = '<option value="">Gagal memuat provinsi (cek koneksi)</option>';
    });

// 2. Muat Semua Kota/Kabupaten saat Provinsi dipilih
provSelect.addEventListener('change', () => {
    const selectedOption = provSelect.options[provSelect.selectedIndex];
    const provId = selectedOption ? selectedOption.getAttribute('data-id') : null;

    citySelect.innerHTML = '<option value="">Memuat kota/kabupaten...</option>';
    citySelect.disabled = true;
    distSelect.innerHTML = '<option value="">-- Pilih Kota/Kab Dulu --</option>';
    distSelect.disabled = true;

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

// 3. Muat Semua Kecamatan saat Kota/Kabupaten dipilih
citySelect.addEventListener('change', () => {
    const selectedOption = citySelect.options[citySelect.selectedIndex];
    const cityId = selectedOption ? selectedOption.getAttribute('data-id') : null;

    distSelect.innerHTML = '<option value="">Memuat kecamatan...</option>';
    distSelect.disabled = true;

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
</script>
@endsection