@extends('layouts.app')
@section('content')
<div class="max-w-2xl mx-auto space-y-5 pb-12">
    <div>
        <h1 class="font-serif-title text-2xl sm:text-3xl font-bold text-[#3D1824]">Pembayaran Pesanan</h1>
        <p class="text-xs text-[#7A4958]">Kode Pesanan: <strong class="text-[#8E3B56]">#{{ $order->order_code }}</strong> • Total: <strong>Rp {{ number_format($order->total_price, 0, ',', '.') }}</strong></p>
    </div>

    <div class="bg-white rounded-[2rem] border border-[#F8BBD0] p-6 sm:p-7 shadow-2xs space-y-5 text-xs">
        <form action="{{ route('buyer.payment.confirm', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <!-- Pilihan Metode Pembayaran Berlogo -->
            <div class="space-y-3">
                <label class="block font-bold text-[#3D1824]">Pilih Metode Pembayaran *</label>

                <!-- Kategori: QRIS -->
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8E3B56]">Pembayaran Instan (Scan QR)</p>
                <label class="flex items-center justify-between p-3.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="payment_method" value="QRIS" data-type="qris" data-label="QRIS" class="accent-[#A64D69] w-4 h-4" onchange="updatePaymentUI(this)">
                        <div class="w-10 h-10 rounded-xl bg-white border border-gray-200 shadow-2xs flex items-center justify-center shrink-0">
                            <span class="text-[10px] font-black tracking-tighter text-[#3D1824]">QRIS</span>
                        </div>
                        <div>
                            <p class="font-extrabold text-[#3D1824]">QRIS (Semua E-Wallet & Mobile Banking)</p>
                            <p class="text-[11px] text-[#7A4958]">Scan langsung menggunakan GoPay, OVO, DANA, ShopeePay, atau m-Banking</p>
                        </div>
                    </div>
                </label>

                <!-- Kategori: Transfer Bank -->
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8E3B56] pt-1">Transfer Bank</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <!-- BCA -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="BCA" data-type="bank" data-label="BCA" class="accent-[#A64D69]" checked onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-[#00529C] text-white flex flex-col items-center justify-center shrink-0 shadow-2xs">
                            <span class="text-[9px] font-black italic tracking-tight">BCA</span>
                        </div>
                        <span class="font-bold text-[#3D1824]">Bank BCA</span>
                    </label>

                  <!-- BNI (wondr) -->
<label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
    <input type="radio" name="payment_method" value="BNI" data-type="bank" data-label="BNI (wondr)" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
    <div class="w-9 h-9 rounded-xl bg-[#D9E650] flex flex-col items-center justify-center shrink-0 shadow-2xs px-0.5">
        <span class="text-[9px] font-black tracking-tight text-[#E67E22] leading-none">wondr</span>
        <span class="w-2.5 h-0.5 bg-[#4CC3D9] rounded-full mt-0.5 -ml-1"></span>
    </div>
    <span class="font-bold text-[#3D1824]">wondr (BNI)</span>
</label>

                    <!-- BRI -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="BRI" data-type="bank" data-label="BRI" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-[#004A8F] text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="text-[10px] font-black tracking-tight">BRI</span>
                        </div>
                        <span class="font-bold text-[#3D1824]">Bank BRI</span>
                    </label>

                    <!-- Mandiri -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="Mandiri" data-type="bank" data-label="Mandiri" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-white border border-gray-200 flex flex-col items-center justify-center shrink-0 shadow-2xs px-1">
                            <span class="w-full h-1 rounded-full bg-[#FFB703] mb-0.5"></span>
                            <span class="text-[7px] font-black text-[#003D79] leading-none">mandiri</span>
                        </div>
                        <span class="font-bold text-[#3D1824]">Mandiri</span>
                    </label>
                </div>

                <!-- Kategori: E-Wallet -->
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#8E3B56] pt-1">E-Wallet / Dompet Digital</p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <!-- GoPay (Biru Muda) -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="GoPay" data-type="ewallet" data-label="GoPay" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-[#00AED6] text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M18 6H6a3 3 0 0 0-3 3v6a3 3 0 0 0 3 3h12a3 3 0 0 0 3-3V9a3 3 0 0 0-3-3zm-2 7a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/>
                            </svg>
                        </div>
                        <span class="font-bold text-[#3D1824]">GoPay</span>
                    </label>

                    <!-- DANA -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="DANA" data-type="ewallet" data-label="DANA" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-[#118EEA] text-white flex items-center justify-center shrink-0 shadow-2xs">
                            <span class="text-[8px] font-black tracking-wide">DANA</span>
                        </div>
                        <span class="font-bold text-[#3D1824]">DANA</span>
                    </label>

                  <!-- PayPal -->
<label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
    <input type="radio" name="payment_method" value="PayPal" data-type="ewallet" data-label="PayPal" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
    <div class="w-9 h-9 rounded-xl bg-white border border-gray-200 flex items-center justify-center shrink-0 shadow-2xs">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none">
            <path d="M7.5 19H4.5L6.8 5H13.2C16.2 5 18 6.5 17.5 9.5C17 12.5 14.8 14 11.8 14H9.5L8.7 19H7.5Z" fill="#003087"/>
            <path d="M10.2 21H7.5L9.5 8.5H15.2C17.8 8.5 19.3 9.8 18.8 12.5C18.3 15.2 16.3 16.5 13.7 16.5H11.5L10.8 21H10.2Z" fill="#0079C1" fill-opacity="0.9"/>
        </svg>
    </div>
    <span class="font-bold text-[#3D1824]">PayPal</span>
</label>

                    <!-- Amazon Wallet -->
                    <label class="flex items-center gap-2.5 p-2.5 rounded-2xl border-2 border-[#F8BBD0] bg-[#FFF7FA] cursor-pointer hover:border-[#A64D69] transition has-[:checked]:border-[#A64D69] has-[:checked]:bg-[#FCE4EC]/50">
                        <input type="radio" name="payment_method" value="Amazon Wallet" data-type="ewallet" data-label="Amazon Wallet" class="accent-[#A64D69]" onchange="updatePaymentUI(this)">
                        <div class="w-9 h-9 rounded-xl bg-[#18181B] text-white flex flex-col items-center justify-center shrink-0 shadow-2xs">
                            <span class="text-sm font-black leading-none">a</span>
                            <span class="w-4 h-0.5 rounded-full bg-[#FF9900] mt-0.5"></span>
                        </div>
                        <span class="font-bold text-[#3D1824]">Amazon</span>
                    </label>
                </div>
            </div>

            <!-- Kotak QRIS (Otomatis Muncul Saat QRIS Dipilih) -->
            <div id="qrisBox" class="hidden p-5 rounded-3xl bg-white border-2 border-[#A64D69] text-center space-y-3">
                <span class="inline-block px-3 py-1 rounded-full bg-[#FCE4EC] text-[#8E3B56] font-black text-[11px] tracking-widest">QRIS OFFICIAL TITIPGO</span>
                <p class="text-xs font-bold text-[#3D1824]">Order #{{ $order->order_code }}</p>
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode('TITIPGO-QRIS-' . $order->order_code . '-RP' . $order->total_price) }}"
                     alt="QRIS TitipGo" class="mx-auto w-48 h-48 rounded-2xl border border-[#F8BBD0] p-2 bg-white">
                <p class="text-sm font-black text-[#A64D69]">Total: Rp {{ number_format($order->total_price, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#7A4958]">Scan QR di atas menggunakan aplikasi E-Wallet atau Mobile Banking Anda, lalu klik tombol kirim di bawah.</p>
            </div>

            <!-- Detail Pembayaran (Menyesuaikan Bank / E-Wallet) -->
            <div id="accountDetailBox" class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#F8BBD0] space-y-3 text-xs">
                <p id="detailTitle" class="font-extrabold text-[#3D1824]">Detail Transfer Bank</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label id="providerLabel" class="block font-bold mb-1">Nama Bank Pengirim *</label>
                        <input type="text" name="sender_bank" id="senderBankInput" value="{{ old('sender_bank', 'BCA') }}" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3 py-2 font-semibold">
                    </div>
                    <div>
                        <label id="accountLabel" class="block font-bold mb-1">Nomor Rekening Pengirim *</label>
                        <input type="text" name="sender_account" id="senderAccountInput" value="{{ old('sender_account') }}" placeholder="Masukkan nomor rekening" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3 py-2 font-mono">
                    </div>
                </div>
            </div>

            <!-- Jumlah Pembayaran -->
            <div class="p-4 rounded-2xl bg-[#FFF7FA] border border-[#F8BBD0] text-xs">
                <label class="block font-bold mb-1 text-[#3D1824]">Jumlah Pembayaran (Harus Rp {{ number_format($order->total_price, 0, ',', '.') }}) *</label>
                <input type="number" name="paid_amount" value="{{ old('paid_amount', $order->total_price) }}" required class="w-full bg-white border border-[#F8BBD0] rounded-xl px-3 py-2 font-bold text-[#A64D69]">
            </div>

            <!-- Upload Bukti Pembayaran -->
            <div>
                <label class="block font-bold mb-1.5 text-[#3D1824]">Upload Bukti Pembayaran (Opsional)</label>
                <input type="file" name="payment_proof" accept="image/*" class="w-full bg-[#FFF7FA] border border-[#F8BBD0] rounded-2xl px-4 py-2.5">
                <p class="text-[11px] text-[#8E5668] mt-1">Format JPG/PNG/WEBP maks. 3 MB. Pembayaran akan masuk ke masa tunggu verifikasi.</p>
            </div>

            <button type="submit" class="w-full py-3.5 bg-[#8E3B56] hover:bg-[#742D44] text-white font-extrabold rounded-2xl shadow transition">
                Kirim Pembayaran (Menunggu Verifikasi) &rarr;
            </button>
        </form>
    </div>
</div>

<script>
function updatePaymentUI(radio) {
    const type = radio.getAttribute('data-type');
    const label = radio.getAttribute('data-label');

    const qrisBox = document.getElementById('qrisBox');
    const detailBox = document.getElementById('accountDetailBox');
    const detailTitle = document.getElementById('detailTitle');
    const providerLabel = document.getElementById('providerLabel');
    const accountLabel = document.getElementById('accountLabel');
    const senderBank = document.getElementById('senderBankInput');
    const senderAccount = document.getElementById('senderAccountInput');

    if (type === 'qris') {
        qrisBox.classList.remove('hidden');
        detailBox.classList.add('hidden');
        senderBank.value = 'QRIS';
        senderAccount.value = 'QRIS-SCAN';
    } else if (type === 'ewallet') {
        qrisBox.classList.add('hidden');
        detailBox.classList.remove('hidden');
        detailTitle.textContent = 'Detail Akun E-Wallet';
        providerLabel.textContent = 'Aplikasi E-Wallet *';
        accountLabel.textContent = 'Nomor HP / ID Akun E-Wallet *';
        senderBank.value = label;
        if (senderAccount.value === 'QRIS-SCAN') senderAccount.value = '';
        senderAccount.placeholder = 'Contoh: 0812xxxxxxxx';
    } else {
        qrisBox.classList.add('hidden');
        detailBox.classList.remove('hidden');
        detailTitle.textContent = 'Detail Transfer Bank';
        providerLabel.textContent = 'Nama Bank Pengirim *';
        accountLabel.textContent = 'Nomor Rekening Pengirim *';
        senderBank.value = label;
        if (senderAccount.value === 'QRIS-SCAN') senderAccount.value = '';
        senderAccount.placeholder = 'Masukkan nomor rekening';
    }
}
</script>
@endsection