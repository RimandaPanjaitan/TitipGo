@extends('layouts.app')
@section('content')
<div class="space-y-6">
    <div class="bg-white p-6 rounded-3xl border border-[#F7D6C4] space-y-4">
        <div class="flex flex-col md:flex-row justify-between gap-4">
            <div>
                <h1 class="font-coquette text-2xl font-bold">Katalog Makanan Lolos Bea Cukai & Karantina</h1>
                <p class="text-xs opacity-75">Seluruh produk tersegel pabrik resmi dan estimasi tiba dihitung otomatis dari negara asal.</p>
            </div>
            <form method="GET" action="{{ route('buyer.catalog') }}" class="flex flex-wrap gap-2">
                <input type="text" id="liveSearchInput" name="search" value="{{ request('search') }}" placeholder="Cari Royce, Tokyo Banana..." class="text-xs border border-[#F5CBB7] rounded-full px-4 py-2">
                <select name="country" id="catalogCountrySelect" onchange="this.form.submit()" class="bg-[#FFF7FA] border border-[#F8BBD0] rounded-full px-4 py-2 text-xs font-semibold text-[#3D1824]">
                    <option value="">Semua Negara</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-[#E88565] text-white text-xs font-bold rounded-full">Cari</button>
            </form>
        </div>

        <!-- Filter 7 Kategori -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <a href="{{ route('buyer.catalog') }}" class="px-3.5 py-1.5 rounded-full text-[11px] font-bold whitespace-nowrap {{ !request('category') || request('category') === 'Semua' ? 'bg-[#E88565] text-white' : 'bg-[#FFF5EE] text-[#7A5648]' }}">Semua</a>
            @foreach($categories as $cat)
                <a href="{{ route('buyer.catalog', ['category' => $cat]) }}" class="px-3.5 py-1.5 rounded-full text-[11px] font-bold whitespace-nowrap {{ request('category') === $cat ? 'bg-[#E88565] text-white' : 'bg-[#FFF5EE] text-[#7A5648]' }}">
                    {{ $cat }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($items as $item)
            <div class="searchable-item bg-white rounded-3xl border border-[#F7D6C4] overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-md transition"
                 data-search="{{ strtolower($item->name . ' ' . $item->origin_country . ' ' . $item->origin_city . ' ' . $item->category . ' ' . $item->jastiper_name) }}">
                <div>
                    <div class="h-44 relative">
                        <img src="{{ Str::startsWith($item->image, 'http') ? $item->image : asset('storage/'.$item->image) }}" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 bg-white/95 text-[#C94A6E] text-[11px] font-extrabold px-3 py-1 rounded-full shadow-sm">{{ $item->origin_city }}</span>
                        <span class="absolute top-3 right-3 bg-[#4A2530]/85 text-white text-[11px] font-bold px-2.5 py-1 rounded-full">Kuota: {{ $item->quota }}</span>
                    </div>
                    <div class="p-5 space-y-2">
                        <span class="text-[10px] font-extrabold uppercase text-[#D46A4C] bg-[#FFF0E6] px-2.5 py-0.5 rounded-full">{{ $item->category }}</span>
                        <h3 class="font-bold text-base leading-snug">{{ $item->name }}</h3>
                        <p class="text-xs opacity-75 line-clamp-2">{{ $item->description }}</p>
                        <div class="flex items-center gap-1 text-[11px] font-semibold text-[#C94A6E] pt-1">
                            <i data-lucide="plane" class="w-3.5 h-3.5"></i>
                            <span>{{ $item->estimated_shipping }}</span>
                        </div>
                        <div class="flex items-center gap-1 text-[11px] opacity-80">
                            <span>Jastiper: <strong>{{ $item->jastiper_name }}</strong></span>
                            <i data-lucide="badge-check" class="w-3.5 h-3.5 text-[#E88565]"></i>
                        </div>
                    </div>
                </div>
                <div class="p-5 pt-3 border-t border-[#FFF0E6] flex items-center justify-between">
                    <span class="text-lg font-black text-[#D46A4C]">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                    <a href="{{ route('buyer.item.show', $item->id) }}" class="px-4 py-2 bg-[#E88565] hover:bg-[#D97252] text-white text-xs font-extrabold rounded-full">Titip Sekarang</a>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
document.getElementById('liveSearchInput')?.addEventListener('input', function () {
    const keyword = this.value.toLowerCase().trim();
    const cards = document.querySelectorAll('.searchable-item');

    cards.forEach(card => {
        const text = (card.getAttribute('data-search') || card.textContent).toLowerCase();
        card.style.display = text.includes(keyword) ? '' : 'none';
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const countries = [
        "Afganistan","Afrika Selatan","Afrika Tengah","Albania","Aljazair","Amerika Serikat","Andorra","Angola","Antigua dan Barbuda","Arab Saudi",
        "Argentina","Armenia","Australia","Austria","Azerbaijan","Bahama","Bahrain","Bangladesh","Barbados","Belanda",
        "Belarus","Belgia","Belize","Benin","Bhutan","Bolivia","Bosnia dan Herzegovina","Botswana","Brasil","Brunei Darussalam",
        "Bulgaria","Burkina Faso","Burundi","Ceko","Chad","Chili","Denmark","Djibouti","Dominika","Ekuador",
        "El Salvador","Eritrea","Estonia","Eswatini","Ethiopia","Fiji","Filipina","Finlandia","Gabon","Gambia",
        "Georgia","Ghana","Grenada","Guatemala","Guinea","Guinea-Bissau","Guinea Khatulistiwa","Guyana","Haiti","Honduras",
        "Hungaria","India","Indonesia","Inggris","Irak","Iran","Irlandia","Islandia","Israel","Italia",
        "Jamaika","Jepang","Jerman","Kamboja","Kamerun","Kanada","Kazakhstan","Kenya","Kirgizstan","Kiribati",
        "Kolombia","Komoro","Kongo","Korea Selatan","Korea Utara","Kosta Rika","Kroasia","Kuba","Kuwait","Laos",
        "Latvia","Lebanon","Lesotho","Liberia","Libya","Liechtenstein","Lituania","Luksemburg","Madagaskar","Makedonia Utara",
        "Maladewa","Malawi","Malaysia","Mali","Malta","Maroko","Marshall","Mauritania","Mauritius","Meksiko",
        "Mesir","Mikronesia","Moldova","Monako","Mongolia","Montenegro","Mozambik","Myanmar","Namibia","Nauru",
        "Nepal","Niger","Nigeria","Nikaragua","Norwegia","Oman","Pakistan","Palau","Palestina","Panama",
        "Pantai Gading","Papua Nugini","Paraguay","Peru","Polandia","Portugal","Prancis","Qatar","Republik Demokratik Kongo","Republik Dominika",
        "Rumania","Rusia","Rwanda","Saint Kitts dan Nevis","Saint Lucia","Saint Vincent dan Grenadines","Samoa","San Marino","Sao Tome dan Principe","Selandia Baru",
        "Senegal","Serbia","Seychelles","Sierra Leone","Singapura","Siprus","Slovenia","Slowakia","Solomon","Somalia",
        "Spanyol","Sri Lanka","Sudan","Sudan Selatan","Suriah","Suriname","Swedia","Swiss","Tajikistan","Tanjung Verde",
        "Tanzania","Thailand","Timor Leste","Tiongkok","Togo","Tonga","Trinidad dan Tobago","Tunisia","Turki","Turkmenistan",
        "Tuvalu","Uganda","Ukraina","Uni Emirat Arab","Uruguay","Uzbekistan","Vanuatu","Vatikan","Venezuela","Vietnam",
        "Yaman","Yordania","Yunani","Zambia","Zimbabwe"
    ];
    const select = document.getElementById('catalogCountrySelect');
    const selected = "{{ request('country') }}";
    countries.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c;
        opt.textContent = c;
        if (c === selected) opt.selected = true;
        select.appendChild(opt);
    });
});
</script>
@endsection