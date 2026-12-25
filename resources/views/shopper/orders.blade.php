@extends('layouts.app')
@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#3D1824]">Kelola Pesanan Pembeli (4 Tahap)</h1>
        <p class="text-xs text-[#7A4958]">Setujui pembayaran masuk terlebih dahulu sebelum memperbarui progres pembelian dan pengantaran kurir lokal.</p>
    </div>

    @forelse($orders as $order)
        @php
            $isPaid = in_array($order->payment_status, ['Lunas', 'Terverifikasi & Lunas']);
        @endphp

        <div class="bg-white p-6 rounded-3xl border border-[#F8BBD0] shadow-2xs space-y-4 text-xs">
            <div class="flex flex-col sm:flex-row justify-between gap-2 border-b border-[#FCE4EC] pb-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-extrabold text-[#A64D69]">{{ $order->order_code }}</span>
                        @if($isPaid)
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-extrabold text-[11px]">
                                ✓ {{ $order->payment_status }}
                            </span>
                        @elseif($order->payment_status === 'Menunggu Verifikasi')
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-extrabold text-[11px]">
                                ⏳ {{ $order->payment_status }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-extrabold text-[11px]">
                                {{ $order->payment_status }}
                            </span>
                        @endif
                    </div>
                    <h3 class="text-base font-extrabold text-[#3D1824] mt-1">{{ $order->item->name }} ({{ $order->quantity }}x)</h3>
                    <p class="text-[#7A4958]">Pemesan: <strong>{{ $order->buyer_name }}</strong> ({{ $order->buyer_phone }}) — {{ $order->shipping_address }}</p>
                </div>
                <div class="sm:text-right">
                    <p class="font-black text-base text-[#8E3B56]">Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                    <span class="inline-block mt-1 px-3 py-1 rounded-full bg-[#FCE4EC] text-[#88334E] font-extrabold text-[11px]">{{ $order->status_label }}</span>
                </div>
            </div>

            <!-- Kotak Verifikasi Pembayaran Jastiper -->
            @if($order->payment_status === 'Menunggu Verifikasi')
                <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <p class="font-extrabold text-amber-900">Pembayaran Menunggu Persetujuan Anda</p>
                        <p class="text-[11px] text-amber-800">Metode & Rekening: <strong>{{ $order->payment_method }}</strong></p>
                        @if($order->payment_proof)
                            <a href="{{ asset('storage/' . $order->payment_proof) }}" target="_blank" class="inline-block text-[11px] font-bold text-[#8E3B56] underline">
                                Lihat Bukti Transfer Pembeli &rarr;
                            </a>
                        @else
                            <span class="inline-block text-[11px] text-amber-700 italic">Pembeli tidak mengunggah foto bukti transfer (cek mutasi rekening masuk).</span>
                        @endif
                    </div>
                    <form action="{{ route('jastiper.orders.verify', $order->id) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" onclick="return confirm('Approve pembayaran sebesar Rp {{ number_format($order->total_price, 0, ',', '.') }} untuk pesanan #{{ $order->order_code }}?')" class="px-4 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-2xs transition">
                            ✓ Approve Pembayaran (Lunas)
                        </button>
                    </form>
                </div>
            @elseif(!$isPaid)
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-semibold">
                    Pembeli belum menyelesaikan pembayaran. Tahap pengiriman akan terbuka setelah pembayaran dikirim dan Anda setujui.
                </div>
            @endif

            <!-- Form Update Tahap Pengiriman (Nonaktif sampai pembayaran Lunas) -->
            <form action="{{ route('jastiper.orders.status', $order->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end {{ !$isPaid ? 'opacity-50 pointer-events-none select-none' : '' }}">
                @csrf
                @method('PATCH')
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1">Pilih Tahap Pengiriman Terbaru</label>
                    <select name="step_status" {{ !$isPaid ? 'disabled' : '' }} class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-3.5 py-2.5 font-bold">
                        <option value="1" {{ $order->step_status == 1 ? 'selected' : '' }}>1. Pesanan Diterima & Dibeli di Negara Asal</option>
                        <option value="2" {{ $order->step_status == 2 ? 'selected' : '' }}>2. Lolos Bea Cukai & Penerbangan ke Indonesia</option>
                        <option value="3" {{ $order->step_status == 3 ? 'selected' : '' }}>3. Diantar Kurir Lokal ke Alamat Pembeli</option>
                        <option value="4" {{ $order->step_status == 4 ? 'selected' : '' }}>4. Pesanan Tiba & Selesai</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1">Kendaraan Kurir (Tahap 3)</label>
                    <input type="text" name="courier_vehicle" {{ !$isPaid ? 'disabled' : '' }} value="{{ $order->courier_vehicle ?? 'Honda Vario 160 Hitam' }}" class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-3.5 py-2.5">
                </div>
                <div class="flex gap-2">
                    <div class="flex-1">
                        <label class="block font-bold mb-1">Plat Nomor</label>
                        <input type="text" name="courier_plate" {{ !$isPaid ? 'disabled' : '' }} value="{{ $order->courier_plate ?? 'BB 4821 XW' }}" class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-3.5 py-2.5">
                    </div>
                    <button type="submit" {{ !$isPaid ? 'disabled' : '' }} class="px-4 py-2.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl self-end">
                        Update
                    </button>
                </div>
            </form>
        </div>
    @empty
        <div class="bg-white p-8 rounded-3xl border border-[#F8BBD0] text-center text-xs text-[#7A4958]">
            Belum ada pesanan masuk saat ini.
        </div>
    @endforelse
</div>
@endsection