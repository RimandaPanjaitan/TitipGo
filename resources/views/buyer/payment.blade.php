@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto space-y-5 pb-12">
    <div>
        <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#3D1824]">Pembayaran Pesanan</h1>
        <p class="text-xs text-[#7A4958]">Kode Pesanan: <strong class="text-[#8E3B56]">#{{ $order->order_code }}</strong> • Total: <strong>Rp {{ number_format($order->total_price, 0, ',', '.') }}</strong></p>
    </div>

    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-6 sm:p-7 shadow-2xs space-y-5 text-xs">
        <form action="{{ route('buyer.payment.confirm', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="block font-bold mb-1.5 text-[#3D1824]">Pilih Metode Pembayaran *</label>
                <select name="payment_method" id="paymentMethodSelect" required class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-3 font-semibold">
                    <option value="BCA">Transfer Bank BCA (VA / Manual)</option>
                    <option value="BNI">Transfer Bank BNI</option>
                    <option value="BRI">Transfer Bank BRI</option>
                    <option value="Mandiri">Transfer Bank Mandiri</option>
                    <option value="QRIS">QRIS (Semua E-Wallet & Mobile Banking)</option>
                    <option value="GoPay">GoPay</option>
                    <option value="DANA">DANA</option>
                    <option value="PayPal">PayPal</option>
                    <option value="Amazon Wallet">Amazon Wallet</option>
                </select>
            </div>

            <!-- Tombol Integrasi API Pembayaran -->
            <div class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#F8BBD0] space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-[#3D1824]">Pembayaran Otomatis (Payment Gateway API)</span>
                    <button type="button" onclick="requestPaymentApi()" class="px-4 py-2 rounded-full bg-[#3D1824] hover:bg-[#5E2839] text-white font-extrabold text-[11px] transition">
                        Generate Kode / Bayar via API
                    </button>
                </div>
                <p id="apiResultBox" class="hidden text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 p-3 rounded-xl"></p>
            </div>

            <!-- Upload Bukti Pembayaran & Verifikasi -->
            <div>
                <label class="block font-bold mb-1.5 text-[#3D1824]">Upload Bukti Pembayaran (Untuk Verifikasi) *</label>
                <input type="file" name="payment_proof" accept="image/*" required class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-2.5">
                <p class="text-[11px] text-[#8E5668] mt-1">Format JPG/PNG/WEBP maks. 3 MB. Sistem akan langsung memverifikasi bukti pembayaran Anda.</p>
            </div>

            <button type="submit" class="w-full py-3.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl shadow transition">
                Kirim Bukti & Verifikasi Pembayaran &rarr;
            </button>
        </form>
    </div>
</div>

<script>
async function requestPaymentApi() {
    const box = document.getElementById('apiResultBox');
    box.classList.remove('hidden');
    box.textContent = 'Menghubungkan ke Payment Gateway API...';

    try {
        const res = await fetch("{{ route('buyer.payment.api', $order->id) }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        });
        const data = await res.json();
        if (data.mode === 'midtrans' && data.redirect_url) {
            box.innerHTML = `Berhasil terhubung ke Midtrans! <a href="${data.redirect_url}" target="_blank" class="underline">Klik di sini untuk menyelesaikan pembayaran</a>`;
        } else {
            box.textContent = `Kode Virtual Account API aktif: ${data.va_number} (Ref: ${data.reference}) — Silakan upload bukti transfer di bawah.`;
        }
    } catch (e) {
        box.textContent = 'Gagal menghubungi API pembayaran. Gunakan upload bukti transfer manual.';
    }
}
</script>
<<<<<<< HEAD

<script>
document.querySelectorAll('input[name="payment_method"], select[name="payment_method"]').forEach(el => {
    el.addEventListener('change', function () {
        const val = this.value.toLowerCase();
        document.getElementById('qrisBox')?.classList.toggle('hidden', !val.includes('qris'));
        document.getElementById('bankInputBox')?.classList.toggle('hidden', !val.includes('bank') && !val.includes('transfer'));
    });
});
</script>
=======
>>>>>>> 98d116f109f33ba44ea9839ed03fce5fd27331a3
@endsection