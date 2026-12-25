<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\JastipItem;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Withdrawal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class JastipController extends Controller
{
    private function notifyActivity(string $role, string $title, string $message, ?string $email = null)
    {
        try {
            Notification::create([
                'role'       => $role,
                'user_email' => $email ?: session('user_email'),
                'title'      => $title,
                'message'    => $message,
                'is_read'    => false,
            ]);
        } catch (\Throwable $e) {
            // Abaikan jika gagal
        }
    }

    private function getDefaultUser()
    {
        $name = session('user_name');

        return [
            'name'    => $name ?: 'Pengguna',
            'email'   => session('user_email', ''),
            'phone'   => session('user_phone', ''),
            'city'    => session('user_city', 'Lokasi Belum Diatur'),
            'address' => session('user_address', ''),
            'avatar'  => session('user_avatar', 'https://api.dicebear.com/9.x/lorelei/svg?seed=' . urlencode($name ?: 'User') . '&backgroundColor=ffd5dc'),
        ];
    }

    // 1. Landing & Auth
    public function landing()
    {
        $featuredItems = JastipItem::latest()->take(4)->get();
        return view('landing', compact('featuredItems'));
    }

    public function authForm(Request $request)
    {
        $role = $request->get('role', 'buyer');
        $mode = $request->get('mode', 'login');

        $rememberedName  = $request->cookie('remember_name', '');
        $rememberedEmail = $request->cookie('remember_email', '');

        return view('auth', compact('role', 'mode', 'rememberedName', 'rememberedEmail'));
    }

    public function authSubmit(Request $request)
    {
        $mode  = $request->input('mode', 'login');
        $email = strtolower(trim($request->input('email', '')));

        $rules = [
            'name'     => 'required|string|max:100',
            'email'    => ['required', 'email', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i'],
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[\W_]/',
            ],
            'role'     => 'required|in:buyer,jastiper',
        ];

        if ($mode === 'signup') {
            $rules['phone']       = 'required|string|max:30';
            $rules['street']      = 'required|string|max:150';
            $rules['city']        = 'required|string|max:100';
            $rules['province']    = 'required|string|max:100';
            $rules['postal_code'] = ['required', 'regex:/^[0-9]{5}$/'];
        }

        $request->validate($rules, [
            'email.regex'       => 'Email wajib menggunakan domain @gmail.com (selain @gmail.com tidak diperbolehkan).',
            'postal_code.regex' => 'Kode pos wajib terdiri dari 5 digit angka.',
            'password.min'      => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.regex'    => 'Kata sandi wajib memuat huruf besar, huruf kecil, angka, dan karakter spesial.',
        ]);

        $accountKey   = 'registered_user_' . md5($email);
        $attemptKey   = 'login_attempts_' . md5($email);
        $lockoutKey   = 'login_locked_' . md5($email);
        $accountName  = ucwords(strtolower(trim($request->name)));
        $isJastiper   = ($request->role === 'jastiper');
        $isNewAccount = ($mode === 'signup');

        if ($isNewAccount) {
            if (Cache::has($accountKey)) {
                return back()
                    ->withInput($request->except('password'))
                    ->with('error', 'Email ini sudah terdaftar! Silakan pilih menu Masuk (Log In).');
            }

            $userData = [
                'name'        => $accountName,
                'email'       => $email,
                'password'    => Hash::make($request->password),
                'phone'       => trim($request->phone),
                'street'      => trim($request->street),
                'city'        => trim($request->city),
                'province'    => trim($request->province),
                'postal_code' => trim($request->postal_code),
                'address'     => trim($request->street) . ', ' . trim($request->city) . ', ' . trim($request->province) . ' ' . trim($request->postal_code),
                'birthdate'   => '',
                'gender'      => '',
                'is_jastiper' => $isJastiper,
            ];
            Cache::put($accountKey, $userData, now()->addDays(30));

            $phone       = $userData['phone'];
            $street      = $userData['street'];
            $city        = $userData['city'];
            $province    = $userData['province'];
            $postalCode  = $userData['postal_code'];
            $fullAddress = $userData['address'];
            $birthdate   = '';
            $gender      = '';
        } else {
            if (Cache::has($lockoutKey)) {
                return back()
                    ->withInput($request->except('password'))
                    ->with('lockout', true)
                    ->with('error', 'Akun terkunci sementara karena 3 kali salah memasukkan kata sandi. Silakan gunakan fitur Lupa Password di bawah.');
            }

            $savedUser = Cache::get($accountKey);

            if (!$savedUser) {
                return back()
                    ->withInput($request->except('password'))
                    ->with('error', 'Email belum terdaftar! Silakan daftar akun baru terlebih dahulu.');
            }

            if (!Hash::check($request->password, $savedUser['password'])) {
                $attempts = Cache::get($attemptKey, 0) + 1;
                Cache::put($attemptKey, $attempts, now()->addMinutes(15));

                if ($attempts >= 3) {
                    Cache::put($lockoutKey, true, now()->addMinutes(15));
                    return back()
                        ->withInput($request->except('password'))
                        ->with('lockout', true)
                        ->with('error', 'Anda sudah salah memasukkan kata sandi 3 kali! Akses masuk dikunci. Silakan klik "Lupa Password?" untuk mengatur ulang.');
                }

                $sisa = 3 - $attempts;
                return back()
                    ->withInput($request->except('password'))
                    ->with('error', "Kata sandi salah! Sisa percobaan Anda: {$sisa} kali lagi.");
            }

            // Kunci permanen satu arah: akun Jastiper tidak boleh login sebagai Pembeli
            if (!empty($savedUser['is_jastiper'])) {
                if ($request->role === 'buyer') {
                    return back()
                        ->withInput($request->except('password'))
                        ->with('error', 'Akun ini sudah berstatus Partner Jastiper dan tidak dapat masuk sebagai Pembeli.');
                }
                $isJastiper = true;
            }

            Cache::forget($attemptKey);
            Cache::forget($lockoutKey);

            $accountName = $savedUser['name'];
            $phone       = $savedUser['phone'];
            $street      = $savedUser['street'];
            $city        = $savedUser['city'];
            $province    = $savedUser['province'];
            $postalCode  = $savedUser['postal_code'];
            $fullAddress = $savedUser['address'];
            $birthdate   = $savedUser['birthdate'] ?? '';
            $gender      = $savedUser['gender'] ?? '';
        }

        if ($request->has('remember_me')) {
            Cookie::queue('remember_name', $accountName, 60 * 24 * 30);
            Cookie::queue('remember_email', $email, 60 * 24 * 30);
        } else {
            Cookie::queue(Cookie::forget('remember_name'));
            Cookie::queue(Cookie::forget('remember_email'));
        }

        session([
            'is_logged_in'     => true,
            'is_new_account'   => $isNewAccount,
            'is_jastiper'      => $isJastiper,
            'user_name'        => $accountName,
            'user_email'       => $email,
            'user_phone'       => $phone,
            'user_street'      => $street,
            'user_city'        => $city,
            'user_province'    => $province,
            'user_postal_code' => $postalCode,
            'user_address'     => $fullAddress,
            'user_birthdate'   => $birthdate,
            'user_gender'      => $gender,
            'user_avatar'      => 'https://api.dicebear.com/9.x/lorelei/svg?seed=' . urlencode($accountName) . '&backgroundColor=ffd5dc',
        ]);
        session()->save();

        $greeting = $isNewAccount
            ? "Pendaftaran akun baru berhasil, {$accountName}! Akun Anda siap digunakan dari awal."
            : "Selamat datang kembali, {$accountName}!";

        return redirect()->route('location.setup', ['next' => $isJastiper ? 'jastiper' : 'buyer'])
            ->with('success', $greeting);
    }

    public function forgotPasswordForm(Request $request)
    {
        $email = $request->get('email', $request->cookie('remember_email', ''));
        return view('forgot-password', compact('email'));
    }

    public function resetPasswordSubmit(Request $request)
    {
        $request->validate([
            'email'        => ['required', 'email', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i'],
            'new_password' => [
                'required', 'string', 'min:8', 'confirmed',
                'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[\W_]/',
            ],
        ], [
            'email.regex'            => 'Email wajib menggunakan domain @gmail.com.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'new_password.regex'     => 'Kata sandi wajib memuat huruf besar, huruf kecil, angka, dan simbol.',
        ]);

        $email      = strtolower(trim($request->email));
        $accountKey = 'registered_user_' . md5($email);
        $savedUser  = Cache::get($accountKey);

        if (!$savedUser) {
            return back()->withInput()->with('error', 'Email tersebut belum terdaftar. Silakan daftar akun baru terlebih dahulu.');
        }

        $savedUser['password'] = Hash::make($request->new_password);
        Cache::put($accountKey, $savedUser, now()->addDays(30));
        Cache::forget('login_attempts_' . md5($email));
        Cache::forget('login_locked_' . md5($email));

        return redirect()->route('auth', ['mode' => 'login'])
            ->with('success', 'Kata sandi berhasil diperbarui dan akun telah dibuka! Silakan Log In dengan kata sandi baru.');
    }

    // 2. Halaman Menyalakan Lokasi & Welcome Screen
    public function locationSetup(Request $request)
    {
        $next = $request->get('next', session('is_jastiper') ? 'jastiper' : 'buyer');
        return view('location', compact('next'));
    }

    public function locationSave(Request $request)
    {
        $request->validate([
            'province'    => 'required|string|max:100',
            'city'        => 'required|string|max:100',
            'regency'     => 'nullable|string|max:100',
            'district'    => 'required|string|max:100',
            'postal_code' => ['required', 'regex:/^[0-9]{5}$/'],
        ]);

        $cityLabel   = $request->city ?: $request->regency;
        $fullAddress = trim("{$request->district}, {$cityLabel}, {$request->province} {$request->postal_code}");

        session([
            'user_province'    => $request->province,
            'user_city'        => $cityLabel,
            'user_regency'     => $request->regency ?? $cityLabel,
            'user_district'    => $request->district,
            'user_postal_code' => $request->postal_code,
            'user_address'     => $fullAddress,
            'location_on'      => true,
        ]);

        if ($request->next === 'jastiper') {
            session(['is_jastiper' => true]);
        }
        session()->save();

        return redirect()->route('welcome.screen');
    }

    public function welcomeScreen()
    {
        $user = $this->getDefaultUser();
        $isJastiper = (bool) session('is_jastiper', false);
        $destinationRoute = $isJastiper ? route('jastiper.dashboard') : route('buyer.dashboard');

        return view('welcome-screen', compact('user', 'isJastiper', 'destinationRoute'));
    }

    // 3. POV PEMBELI (Isolasi Per Akun)
    public function buyerDashboard()
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');

        $user        = $this->getDefaultUser();
        $email       = session('user_email');
        $items       = JastipItem::latest()->take(6)->get();
        $orders      = Order::with('item')->where('buyer_email', $email)->latest()->get();
        $totalSpent  = $orders->sum('total_price');
        $unreadNotif = Notification::where('role', 'buyer')
            ->where('user_email', $email)
            ->where('is_read', false)
            ->count();

        return view('buyer.dashboard', compact('user', 'items', 'orders', 'totalSpent', 'unreadNotif'));
    }

    public function buyerCatalog(Request $request)
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');

        $query = JastipItem::query();

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('origin_country', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'Semua') {
            $query->where('category', $request->category);
        }

        if ($request->filled('country') && $request->country !== 'Semua') {
            $query->where('origin_country', $request->country);
        }

        $items = $query->latest()->paginate(9)->withQueryString();
        $categories = [
            'Cokelat & Olahan Kakao',
            'Biskuit, Kue Kering & Pastry Tersegel',
            'Camilan Ringan Kemasan (Snacks & Chips)',
            'Permen & Manisan Kemasan',
            'Mie Instan & Bumbu/Saus Kemasan Segel',
            'Kopi, Teh & Bubuk Minuman',
            'Makanan Bayi & Suplemen Makanan',
        ];
        $countries = JastipItem::select('origin_country')->distinct()->pluck('origin_country');

        return view('buyer.catalog', compact('items', 'categories', 'countries'));
    }

    public function productDetail($id)
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');
        $item = JastipItem::findOrFail($id);
        $user = $this->getDefaultUser();
        return view('buyer.product-detail', compact('item', 'user'));
    }

    public function createOrder(Request $request, $id)
    {
        $request->validate([
            'quantity'         => 'required|integer|min:1',
            'buyer_name'       => 'nullable|string|max:100',
            'buyer_phone'      => 'required|string|max:30',
            'shipping_address' => 'required|string|max:255',
        ]);

        $buyerName  = trim((string) ($request->input('buyer_name') ?: session('user_name') ?: 'Pelanggan TitipGo'));
        $buyerEmail = session('user_email', 'pelanggan@gmail.com');
        $qty        = (int) $request->input('quantity', 1);

        $order = null;
        try {
            DB::transaction(function () use ($request, $id, $buyerName, $buyerEmail, $qty, &$order) {
                $item = JastipItem::where('id', $id)->lockForUpdate()->firstOrFail();

                if ($item->quota < $qty) {
                    throw new \RuntimeException("Maaf, kuota bagasi hanya tersisa {$item->quota} slot.");
                }

                $item->decrement('quota', $qty);

                $subtotal = $item->price * $qty;
                $fee = 5000;

                $order = Order::create([
                    'jastip_item_id'   => $item->id,
                    'order_code'       => 'TG-' . strtoupper(Str::random(6)),
                    'buyer_name'       => $buyerName,
                    'buyer_email'      => $buyerEmail,
                    'buyer_phone'      => $request->input('buyer_phone'),
                    'shipping_address' => $request->input('shipping_address'),
                    'quantity'         => $qty,
                    'subtotal'         => $subtotal,
                    'service_fee'      => $fee,
                    'total_price'      => $subtotal + $fee,
                    'payment_method'   => 'Menunggu Pilihan',
                    'payment_status'   => 'Menunggu Pembayaran',
                    'step_status'      => 1,
                    'status_label'     => '1. Pesanan Diterima & Dibeli di Negara Asal',
                ]);

                $this->notifyActivity(
                    'jastiper',
                    "Pesanan Baru #{$order->order_code}",
                    "{$buyerName} menitip {$qty}x {$item->name} ({$item->origin_country}).",
                    $item->jastiper_email ?: session('user_email')
                );

                $this->notifyActivity(
                    'buyer',
                    "Pesanan Berhasil Dibuat #{$order->order_code}",
                    "Selamat pesanan kamu berhasil dibuat! {$qty}x {$item->name} menunggu pembayaran.",
                    $buyerEmail
                );
            });

            if (!$order) {
                return back()->with('error', 'Gagal memproses pesanan. Silakan coba lagi.');
            }

            return redirect()->route('buyer.payment', $order->id)
                ->with('success', 'Selamat pesanan kamu berhasil dibuat! Silakan pilih metode pembayaran.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat pesanan: ' . $e->getMessage());
        }
    }

    public function paymentPage($orderId)
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');
        $order = Order::with('item')->findOrFail($orderId);
        return view('buyer.payment', compact('order'));
    }

    public function confirmPayment(Request $request, $orderId)
    {
        $request->validate([
            'payment_method' => 'required|string|max:60',
            'sender_bank'    => 'required|string|max:50',
            'sender_account' => 'required|string|max:50',
            'paid_amount'    => 'required|integer|min:1000',
            'payment_proof'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $order = Order::with('item')->findOrFail($orderId);

        if ((int) $request->paid_amount !== (int) $order->total_price) {
            return back()->withInput()->with('error', 'Jumlah pembayaran harus sesuai dengan total tagihan: Rp ' . number_format($order->total_price, 0, ',', '.'));
        }

        // Otomatis simpan rekening jika belum terdaftar
        BankAccount::firstOrCreate(
            [
                'user_email'     => session('user_email'),
                'account_number' => trim($request->sender_account),
            ],
            [
                'provider'       => trim($request->sender_bank),
                'account_holder' => session('user_name', $order->buyer_name),
                'is_primary'     => false,
            ]
        );

        $proofPath = $order->payment_proof;
        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('payment_proofs', 'public');
        }

        $order->update([
            'payment_method'    => $request->payment_method . ' (' . $request->sender_bank . ' - ' . $request->sender_account . ')',
            'payment_status'    => 'Menunggu Verifikasi',
            'payment_proof'     => $proofPath,
            'payment_reference' => $order->payment_reference ?: 'PG-' . strtoupper(Str::random(8)),
        ]);

        $this->notifyActivity(
            'buyer',
            "Pembayaran Diproses #{$order->order_code}",
            "Pembayaran Rp " . number_format($order->total_price, 0, ',', '.') . " sedang menunggu verifikasi dari Jastiper.",
            $order->buyer_email ?: session('user_email')
        );

        $this->notifyActivity(
            'jastiper',
            "Verifikasi Pembayaran #{$order->order_code}",
            "{$order->buyer_name} telah mengirim pembayaran. Silakan verifikasi di menu Pesanan.",
            $order->item->jastiper_email ?? session('user_email')
        );

        return redirect()->route('buyer.receipt', $order->id)
            ->with('success', 'Pembayaran terkirim! Status saat ini: Menunggu Verifikasi Jastiper.');
    }

    public function createPaymentApiToken(Request $request, $orderId)
    {
        $order = Order::with('item')->findOrFail($orderId);
        $serverKey = env('MIDTRANS_SERVER_KEY');

        if (!empty($serverKey)) {
            $isProd = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
            $endpoint = $isProd
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            $response = Http::withBasicAuth($serverKey, '')
                ->post($endpoint, [
                    'transaction_details' => [
                        'order_id'     => $order->order_code . '-' . time(),
                        'gross_amount' => (int) $order->total_price,
                    ],
                    'customer_details' => [
                        'first_name' => $order->buyer_name,
                        'email'      => $order->buyer_email,
                        'phone'      => $order->buyer_phone,
                    ],
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return response()->json([
                    'status'       => 'ok',
                    'mode'         => 'midtrans',
                    'snap_token'   => $data['token'] ?? null,
                    'redirect_url' => $data['redirect_url'] ?? null,
                ]);
            }
        }

        $vaNumber = '8808' . rand(10000000, 99999999);
        $order->update(['payment_reference' => 'API-' . $vaNumber]);

        return response()->json([
            'status'     => 'ok',
            'mode'       => 'sandbox_demo',
            'reference'  => 'API-' . $vaNumber,
            'va_number'  => $vaNumber,
            'amount'     => $order->total_price,
        ]);
    }

    public function receiptPage($orderId)
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');
        $order = Order::with('item')->findOrFail($orderId);
        return view('buyer.receipt', compact('order'));
    }

    public function trackOrders()
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');

        $orders = Order::with('item')
            ->where('buyer_email', session('user_email'))
            ->latest()
            ->get();

        return view('buyer.track', compact('orders'));
    }

    public function buyerNotifications()
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');

        $email = session('user_email');
        $notifications = Notification::where('role', 'buyer')
            ->where('user_email', $email)
            ->latest()
            ->get();

        Notification::where('role', 'buyer')
            ->where('user_email', $email)
            ->update(['is_read' => true]);

        return view('buyer.notifications', compact('notifications'));
    }

    public function buyerProfile()
    {
        if (session('is_jastiper')) return redirect()->route('jastiper.dashboard');
        $user         = $this->getDefaultUser();
        $bankAccounts = BankAccount::where('user_email', session('user_email'))->latest()->get();
        return view('buyer.profile', compact('user', 'bankAccounts'));
    }

    public function updateBuyerProfile(Request $request)
    {
        $request->validate([
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $avatar = session('user_avatar');
        if ($request->hasFile('avatar_file')) {
            $path   = $request->file('avatar_file')->store('avatars', 'public');
            $avatar = asset('storage/' . $path);
        } elseif ($request->filled('avatar_choice')) {
            $avatar = $request->input('avatar_choice');
        }

        $street     = $request->input('street', session('user_street', ''));
        $city       = $request->input('city', session('user_city', ''));
        $province   = $request->input('province', session('user_province', ''));
        $postalCode = $request->input('postal_code', session('user_postal_code', ''));
        $birthdate  = $request->input('birthdate', session('user_birthdate', ''));
        $gender     = $request->input('gender', session('user_gender', ''));

        session([
            'user_name'        => $request->input('name', session('user_name')),
            'user_phone'       => $request->input('phone', session('user_phone')),
            'user_birthdate'   => $birthdate,
            'user_gender'      => $gender,
            'user_street'      => $street,
            'user_city'        => $city,
            'user_province'    => $province,
            'user_postal_code' => $postalCode,
            'user_address'     => trim("{$street}, {$city}, {$province} {$postalCode}", ', '),
            'user_avatar'      => $avatar,
        ]);
        session()->save();

        $email = session('user_email');
        $accountKey = 'registered_user_' . md5($email);
        if ($savedUser = Cache::get($accountKey)) {
            $savedUser['name']      = session('user_name');
            $savedUser['phone']     = session('user_phone');
            $savedUser['birthdate'] = $birthdate;
            $savedUser['gender']    = $gender;
            $savedUser['address']   = session('user_address');
            Cache::put($accountKey, $savedUser, now()->addDays(30));
        }

        $this->notifyActivity('buyer', 'Profil Diperbarui', 'Data profil dan tanggal lahir Anda berhasil diperbarui.');

        return back()->with('success', 'Profil dan foto akun Pembeli berhasil diperbarui!');
    }

    // 4. ALUR SATU ARAH: Pembeli Mendaftar Jadi Jastiper
    public function applyJastiperForm()
    {
        if (session('is_jastiper')) {
            return redirect()->route('jastiper.dashboard');
        }
        $user = $this->getDefaultUser();
        return view('shopper.apply', compact('user'));
    }

    public function applyJastiperSubmit(Request $request)
    {
        $idRule = $request->input('id_type') === 'KTP'
            ? ['required', 'regex:/^[0-9]{16}$/']
            : ['required', 'string', 'min:6', 'max:20'];

        $request->validate([
            'name'           => 'required|string|max:100',
            'email'          => ['required', 'email', 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i'],
            'phone'          => 'required|string|max:30',
            'id_type'        => 'required|in:KTP,Paspor',
            'id_number'      => $idRule,
            'full_address'   => 'required|string|max:255',
            'city'           => 'required|string|max:100',
            'province'       => 'required|string|max:100',
            'destination'    => 'required|string|max:80',
            'departure_date' => 'required|date',
            'return_date'    => 'required|date|after_or_equal:departure_date',
            'capacity_kg'    => 'required|integer|min:1|max:100',
            'experience'     => 'required|string|max:100',
            'categories'     => 'required|array|min:1',
            'motivation'     => 'required|string|min:3',
            'bank_name'      => 'required|string|max:50',
            'bank_holder'    => 'required|string|max:100',
            'bank_account'   => 'required|string|min:4|max:30',
            'agree_customs'  => 'accepted',
        ], [
            'email.regex'                => 'Email Jastiper wajib menggunakan domain @gmail.com.',
            'id_number.regex'            => 'Nomor Induk Kependudukan (NIK) KTP wajib tepat 16 digit angka.',
            'return_date.after_or_equal' => 'Tanggal kembali tidak boleh lebih awal dari tanggal berangkat.',
            'categories.required'        => 'Pilih minimal satu kategori makanan yang dapat dibawa.',
            'agree_customs.accepted'     => 'Centang kotak persetujuan aturan Bea Cukai dan Karantina.',
        ]);

        $email = strtolower(trim($request->email));

        try {
            $bank = new BankAccount();
            $bank->provider       = $request->bank_name;
            $bank->account_number = $request->bank_account;
            $bank->account_holder = $request->bank_holder;
            $bank->user_email     = $email;
            $bank->is_primary     = true;
            $bank->save();

            $this->notifyActivity(
                'jastiper',
                'Akun Partner Jastiper Aktif!',
                "Selamat {$request->name}, rute {$request->destination} ({$request->capacity_kg} kg) siap digunakan untuk membuka PO.",
                $email
            );
        } catch (\Throwable $e) {
            // Lanjutkan
        }

        // Simpan status Jastiper secara permanen di Cache agar tidak bisa login sebagai Pembeli lagi
        $accountKey = 'registered_user_' . md5($email);
        if ($savedUser = Cache::get($accountKey)) {
            $savedUser['is_jastiper'] = true;
            $savedUser['name']        = trim($request->name);
            $savedUser['phone']       = trim($request->phone);
            $savedUser['city']        = trim($request->city);
            $savedUser['province']    = trim($request->province);
            $savedUser['address']     = trim($request->full_address);
            Cache::put($accountKey, $savedUser, now()->addDays(30));
        }

        session([
            'is_logged_in'      => true,
            'is_jastiper'       => true,
            'user_name'         => trim($request->name),
            'user_email'        => $email,
            'user_phone'        => trim($request->phone),
            'user_city'         => trim($request->city),
            'user_province'     => trim($request->province),
            'user_address'      => trim($request->full_address),
            'jastiper_route'    => $request->destination,
            'jastiper_capacity' => $request->capacity_kg,
            'jastiper_id_info'  => "{$request->id_type} • {$request->id_number}",
        ]);
        session()->save();

        return redirect()->route('jastiper.dashboard')
            ->with('success', "Selamat {$request->name}! Akun Anda telah resmi aktif sebagai Partner Jastiper.");
    }

    // 5. POV JASTIPER: Dashboard (Isolasi Per Akun)
    public function shopperDashboard()
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $user  = $this->getDefaultUser();
        $email = session('user_email');

        $items            = JastipItem::where('jastiper_email', $email)->latest()->get();
        $itemIds          = $items->pluck('id');
        $orders           = Order::with('item')->whereIn('jastip_item_id', $itemIds)->latest()->get();
        $bankAccounts     = BankAccount::where('user_email', $email)->latest()->get();
        $withdrawals      = Withdrawal::where('user_email', $email)->latest()->get();
        $totalRevenue     = $orders->whereIn('payment_status', ['Lunas', 'Terverifikasi & Lunas'])->sum('subtotal');
        $totalWithdrawn   = $withdrawals->sum('amount');
        $availableBalance = max(0, $totalRevenue - $totalWithdrawn);
        $unreadNotif      = Notification::where('role', 'jastiper')
            ->where('user_email', $email)
            ->where('is_read', false)
            ->count();
        $chartLabels      = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $chartData        = [0, 0, 0, 0, 0, 0, $orders->count()];

        return view('shopper.dashboard', compact(
            'user',
            'items',
            'orders',
            'bankAccounts',
            'withdrawals',
            'totalRevenue',
            'totalWithdrawn',
            'availableBalance',
            'unreadNotif',
            'chartLabels',
            'chartData'
        ));
    }

    public function withdrawFunds(Request $request)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'amount'          => 'required|integer|min:10000',
        ]);

        $bank     = BankAccount::findOrFail($request->bank_account_id);
        $userName = session('user_name');
        $email    = session('user_email');

        Withdrawal::create([
            'provider'       => $bank->provider,
            'account_number' => $bank->account_number,
            'user_email'     => $email,
            'amount'         => $request->amount,
            'status'         => 'Berhasil Dicairkan',
        ]);

        $this->notifyActivity(
            'jastiper',
            'Pencairan Dana Berhasil',
            "Dana ({$userName}) sebesar Rp " . number_format($request->amount, 0, ',', '.') . " telah ditransfer ke {$bank->provider} ({$bank->account_number}).",
            $email
        );

        return back()->with('success', 'Dana Rp ' . number_format($request->amount, 0, ',', '.') . " berhasil dicairkan ke {$bank->provider}!");
    }

    // 6. POV JASTIPER: Kelola Katalog & Pre-Order (Isolasi Per Akun)
    public function shopperCatalog()
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $items = JastipItem::where('jastiper_email', session('user_email'))->latest()->get();
        return view('shopper.catalog', compact('items'));
    }

    public function storeCatalogItem(Request $request)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $validated = $request->validate([
            'name'           => 'required|string|max:150',
            'origin_country' => 'required|string|max:80',
            'origin_city'    => 'required|string|max:100',
            'category'       => 'required|string|max:100',
            'price'          => 'required|integer|min:1000',
            'quota'          => 'required|integer|min:1',
            'weight'         => 'nullable|string|max:50',
            'po_close_date'  => 'nullable|date',
            'description'    => 'required|string',
            'image'          => 'nullable|image|max:2048',
        ]);

        $country = strtolower($validated['origin_country']);
        if (str_contains($country, 'singapura') || str_contains($country, 'malaysia')) {
            $est = "2 - 3 Hari ({$validated['origin_country']} → Indonesia)";
        } elseif (str_contains($country, 'jepang') || str_contains($country, 'korea')) {
            $est = "4 - 6 Hari ({$validated['origin_country']} → Indonesia)";
        } else {
            $est = "6 - 9 Hari ({$validated['origin_country']} → Indonesia)";
        }

        $imagePath = 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?w=600';
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('jastip_items', 'public');
        }

        JastipItem::create([
            'name'               => $validated['name'],
            'origin_country'     => $validated['origin_country'],
            'origin_city'        => $validated['origin_city'],
            'category'           => $validated['category'],
            'estimated_shipping' => $est,
            'price'              => $validated['price'],
            'quota'              => $validated['quota'],
            'weight'             => $validated['weight'] ?? '250 gr',
            'po_close_date'      => $validated['po_close_date'] ?? now()->addDays(7),
            'jastiper_name'      => session('user_name', 'Partner Jastiper'),
            'jastiper_email'     => session('user_email'),
            'description'        => $validated['description'],
            'image'              => $imagePath,
        ]);

        $this->notifyActivity('jastiper', 'Produk Baru Diterbitkan', "Produk \"{$validated['name']}\" berhasil diterbitkan ke katalog.");

        return back()->with('success', 'Produk & Open PO baru berhasil diterbitkan ke katalog pembeli!');
    }

    public function toggleCatalogItem($id)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $item = JastipItem::where('jastiper_email', session('user_email'))->findOrFail($id);
        $newQuota = $item->quota > 0 ? 0 : 10;
        $item->update(['quota' => $newQuota]);

        $statusText = $newQuota > 0 ? 'diaktifkan kembali (10 slot tersedia)' : 'dinonaktifkan sementara (0 slot)';
        $this->notifyActivity('jastiper', 'Status Produk Diubah', "Item \"{$item->name}\" berhasil {$statusText}.");

        return back()->with('success', "Item \"{$item->name}\" berhasil {$statusText}.");
    }

    public function updateCatalogItem(Request $request, $id)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $item = JastipItem::where('jastiper_email', session('user_email'))->findOrFail($id);
        $validated = $request->validate([
            'name'           => 'required|string|max:150',
            'origin_country' => 'required|string|max:80',
            'origin_city'    => 'required|string|max:100',
            'category'       => 'required|string|max:100',
            'price'          => 'required|integer|min:1000',
            'quota'          => 'required|integer|min:0|max:200',
            'po_close_date'  => 'nullable|date',
            'description'    => 'required|string',
        ]);

        $item->update($validated);
        $this->notifyActivity('jastiper', 'Produk Diperbarui', "Perubahan pada \"{$item->name}\" berhasil disimpan.");

        return back()->with('success', "Perubahan pada \"{$item->name}\" berhasil disimpan!");
    }

    public function destroyCatalogItem($id)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $item = JastipItem::where('jastiper_email', session('user_email'))->findOrFail($id);
        $name = $item->name;
        $item->delete();

        $this->notifyActivity('jastiper', 'Produk Dihapus', "Item \"{$name}\" berhasil dihapus dari katalog.");

        return back()->with('success', "Item \"{$name}\" berhasil dihapus dari katalog.");
    }

    // 7. POV JASTIPER: Kelola Status Pesanan (Isolasi Per Akun)
    public function shopperOrders()
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $itemIds = JastipItem::where('jastiper_email', session('user_email'))->pluck('id');
        $orders  = Order::with('item')->whereIn('jastip_item_id', $itemIds)->latest()->get();

        return view('shopper.orders', compact('orders'));
    }

    public function verifyPayment($orderId)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $order = Order::findOrFail($orderId);
        $order->update(['payment_status' => 'Terverifikasi & Lunas']);

        $this->notifyActivity(
            'buyer',
            "Pembayaran Lunas #{$order->order_code}",
            "Pembayaran Anda telah diverifikasi dan disetujui oleh Jastiper. Pesanan resmi Lunas!",
            $order->buyer_email
        );

        return back()->with('success', "Pembayaran #{$order->order_code} berhasil di-Approve & Lunas!");
    }

    public function updateOrderStatus(Request $request, $orderId)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $order = Order::findOrFail($orderId);

        if (!in_array($order->payment_status, ['Lunas', 'Terverifikasi & Lunas'])) {
            return back()->with('error', 'Harap Approve (Verifikasi) pembayaran pembeli terlebih dahulu sebelum mengubah tahap pengiriman!');
        }

        $step = (int) $request->input('step_status', min(4, $order->step_status + 1));

        $labels = [
            1 => '1. Pesanan Diterima & Dibeli di Negara Asal',
            2 => '2. Lolos Bea Cukai & Penerbangan ke Indonesia',
            3 => '3. Diantar Kurir Lokal ke Alamat Pembeli',
            4 => '4. Pesanan Tiba & Selesai',
        ];

        $updateData = [
            'step_status'  => $step,
            'status_label' => $labels[$step] ?? $labels[1],
        ];

        if ($step === 3) {
            $updateData['courier_vehicle'] = $request->input('courier_vehicle') ?: 'Honda Vario 160 Hitam';
            $updateData['courier_plate']   = $request->input('courier_plate') ?: 'BB 4821 XW';
        }

        $order->update($updateData);

        $this->notifyActivity(
            'buyer',
            "Update Pesanan #{$order->order_code}",
            "Status pesanan ({$order->buyer_name}) Anda kini: {$updateData['status_label']}",
            $order->buyer_email ?: session('user_email')
        );

        return back()->with('success', "Status pesanan #{$order->order_code} berhasil diperbarui ke tahap {$step}!");
    }

    // 8. POV JASTIPER: Notifikasi & Profil per Akun
    public function shopperNotifications()
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $email = session('user_email');
        $notifications = Notification::where('role', 'jastiper')
            ->where('user_email', $email)
            ->latest()
            ->get();

        Notification::where('role', 'jastiper')
            ->where('user_email', $email)
            ->update(['is_read' => true]);

        return view('shopper.notifications', compact('notifications'));
    }

    public function shopperProfile()
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');
        $user         = $this->getDefaultUser();
        $bankAccounts = BankAccount::where('user_email', session('user_email'))->latest()->get();
        return view('shopper.profile', compact('user', 'bankAccounts'));
    }

    public function updateShopperProfile(Request $request)
    {
        if (!session('is_jastiper')) return redirect()->route('jastiper.apply');

        $request->validate([
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $avatar = session('user_avatar');
        if ($request->hasFile('avatar_file')) {
            $path   = $request->file('avatar_file')->store('avatars', 'public');
            $avatar = asset('storage/' . $path);
        } elseif ($request->filled('avatar_choice')) {
            $avatar = $request->input('avatar_choice');
        }

        $birthdate = $request->input('birthdate', session('user_birthdate', ''));
        $gender    = $request->input('gender', session('user_gender', ''));

        session([
            'user_name'         => $request->input('name', session('user_name')),
            'user_phone'        => $request->input('phone', session('user_phone')),
            'user_birthdate'    => $birthdate,
            'user_gender'       => $gender,
            'user_city'         => $request->input('city', session('user_city')),
            'user_province'     => $request->input('province', session('user_province')),
            'user_address'      => $request->input('address', session('user_address')),
            'jastiper_route'    => $request->input('jastiper_route', session('jastiper_route', 'Jepang')),
            'jastiper_capacity' => $request->input('jastiper_capacity', session('jastiper_capacity', 10)),
            'user_avatar'       => $avatar,
        ]);
        session()->save();

        $email = session('user_email');
        $accountKey = 'registered_user_' . md5($email);
        if ($savedUser = Cache::get($accountKey)) {
            $savedUser['name']      = session('user_name');
            $savedUser['phone']     = session('user_phone');
            $savedUser['birthdate'] = $birthdate;
            $savedUser['gender']    = $gender;
            $savedUser['address']   = session('user_address');
            Cache::put($accountKey, $savedUser, now()->addDays(30));
        }

        $this->notifyActivity('jastiper', 'Profil Diperbarui', 'Data profil Partner Jastiper Anda berhasil diperbarui.');

        return back()->with('success', 'Profil & foto Partner Jastiper berhasil diperbarui!');
    }

    public function storeBankAccount(Request $request)
    {
        $request->validate([
            'provider'       => 'required|string|max:50',
            'account_number' => 'required|string|max:100',
            'account_holder' => 'required|string|max:100',
        ]);

        BankAccount::create([
            'provider'       => $request->provider,
            'account_number' => $request->account_number,
            'account_holder' => $request->account_holder,
            'user_email'     => session('user_email'),
            'is_primary'     => false,
        ]);

        $role = session('is_jastiper') ? 'jastiper' : 'buyer';
        $this->notifyActivity($role, 'Rekening Ditambahkan', "Rekening {$request->provider} ({$request->account_number}) berhasil ditambahkan.");

        return back()->with('success', "Rekening {$request->provider} berhasil ditambahkan!");
    }

    public function destroyBankAccount($id)
    {
        $bank = BankAccount::where('user_email', session('user_email'))->findOrFail($id);
        $info = "{$bank->provider} ({$bank->account_number})";
        $bank->delete();

        $role = session('is_jastiper') ? 'jastiper' : 'buyer';
        $this->notifyActivity($role, 'Rekening Dihapus', "Rekening {$info} telah dihapus dari akun Anda.");

        return back()->with('success', "Rekening {$info} berhasil dihapus!");
    }
}