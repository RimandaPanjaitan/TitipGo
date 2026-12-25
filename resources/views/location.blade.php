@extends('layouts.app')
@section('content')
<div class="max-w-xl mx-auto py-8">
    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-7 sm:p-8 shadow-sm space-y-5 text-xs">
        <div class="space-y-1">
            <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#8E3B56]">Langkah 2 dari 3</p>
            <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#3D1824]">Atur Lokasi Pengiriman</h1>
            <p class="text-[#7A4958]">Data wilayah otomatis terisi dari pendaftaran Anda. Anda tetap dapat mengubahnya jika diperlukan.</p>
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
                <input type="text" name="postal_code" id="postalInput" value="{{ old('postal_code', session('user_postal_code')) }}" maxlength="5" pattern="[0-9]{5}" placeholder="Contoh: 22381" required class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-mono font-bold">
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

// Data wilayah awal dari session / old input
const savedProv = @json(old('province', session('user_province', '')));
const savedCity = @json(old('city', session('user_city', '')));
const savedDist = @json(old('district', session('user_district', '')));

function toTitleCase(str) {
    return str.toLowerCase().replace(/\b\w/g, char => char.toUpperCase());
}

function isMatch(apiName, savedName) {
    if (!savedName) return false;
    const a = apiName.toLowerCase().trim();
    const b = savedName.toLowerCase().trim();
    return a === b || a.includes(b) || b.includes(a);
}

async function loadDistricts(cityId, autoSelectDist = false) {
    distSelect.innerHTML = '<option value="">Memuat kecamatan...</option>';
    distSelect.disabled = true;

    if (!cityId) {
        distSelect.innerHTML = '<option value="">-- Pilih Kota/Kab Dulu --</option>';
        return;
    }

    try {
        const res = await fetch(`${API_BASE}/districts/${cityId}.json`);
        const data = await res.json();
        distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
        data.forEach(item => {
            const name = toTitleCase(item.name);
            const selected = autoSelectDist && isMatch(name, savedDist) ? 'selected' : '';
            distSelect.innerHTML += `<option value="${name}" ${selected}>${name}</option>`;
        });
        distSelect.disabled = false;
    } catch {
        distSelect.innerHTML = '<option value="">Gagal memuat kecamatan</option>';
    }
}

async function loadCities(provId, autoSelectCity = false) {
    citySelect.innerHTML = '<option value="">Memuat kota/kabupaten...</option>';
    citySelect.disabled = true;
    distSelect.innerHTML = '<option value="">-- Pilih Kota/Kab Dulu --</option>';
    distSelect.disabled = true;

    if (!provId) {
        citySelect.innerHTML = '<option value="">-- Pilih Provinsi Dulu --</option>';
        return;
    }

    try {
        const res = await fetch(`${API_BASE}/regencies/${provId}.json`);
        const data = await res.json();
        citySelect.innerHTML = '<option value="">-- Pilih Kota/Kabupaten --</option>';
        let matchedCityId = null;

        data.forEach(item => {
            const name = toTitleCase(item.name);
            const selected = autoSelectCity && isMatch(name, savedCity) ? 'selected' : '';
            if (selected) matchedCityId = item.id;
            citySelect.innerHTML += `<option value="${name}" data-id="${item.id}" ${selected}>${name}</option>`;
        });
        citySelect.disabled = false;

        if (matchedCityId) {
            await loadDistricts(matchedCityId, true);
        }
    } catch {
        citySelect.innerHTML = '<option value="">Gagal memuat kota/kabupaten</option>';
    }
}

// 1. Muat Semua 38 Provinsi & Auto-Select jika ada data pendaftaran
fetch(`${API_BASE}/provinces.json`)
    .then(res => res.json())
    .then(async data => {
        provSelect.innerHTML = '<option value="">-- Pilih Provinsi --</option>';
        let matchedProvId = null;

        data.forEach(item => {
            const name = toTitleCase(item.name);
            const selected = isMatch(name, savedProv) ? 'selected' : '';
            if (selected) matchedProvId = item.id;
            provSelect.innerHTML += `<option value="${name}" data-id="${item.id}" ${selected}>${name}</option>`;
        });

        if (matchedProvId) {
            await loadCities(matchedProvId, true);
        }
    })
    .catch(() => {
        provSelect.innerHTML = '<option value="">Gagal memuat provinsi (cek koneksi)</option>';
    });

// 2. Event manual saat Provinsi diubah
provSelect.addEventListener('change', () => {
    const selectedOption = provSelect.options[provSelect.selectedIndex];
    const provId = selectedOption ? selectedOption.getAttribute('data-id') : null;
    loadCities(provId, false);
});

// 3. Event manual saat Kota/Kabupaten diubah
citySelect.addEventListener('change', () => {
    const selectedOption = citySelect.options[citySelect.selectedIndex];
    const cityId = selectedOption ? selectedOption.getAttribute('data-id') : null;
    loadDistricts(cityId, false);
});
</script>
@endsection