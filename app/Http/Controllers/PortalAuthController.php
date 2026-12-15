<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TalasDatabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PortalAuthController extends Controller
{
    private const CAPTCHA_SESSION_KEY = 'portal_captcha';

    /** @var array<int, string> */
    private const ALLOWED_ROLES = ['skpd', 'kec', 'desa', 'admin'];

    /**
     * Arahkan akses langsung /login ke beranda sambil membuka modal login portal resmi TALAS.
     */
    public function showLogin(): RedirectResponse
    {
        $pegawaiUser = Auth::guard('pegawai')->user();
        $staffUser = Auth::guard('staff')->user();

        if ($pegawaiUser instanceof User && $pegawaiUser->isActive() && ! ($staffUser instanceof User)) {
            return redirect()->route('pegawai.dashboard');
        }

        if ($staffUser instanceof User && $staffUser->isActive() && ! ($pegawaiUser instanceof User)) {
            return redirect()->route('staff.dashboard');
        }

        return redirect()->route('beranda')->with('portal_open', true);
    }

    /**
     * Hasilkan gambar SVG captcha 4 digit dan simpan kode aktifnya di sesi.
     */
    public function captcha(Request $request): Response
    {
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $request->session()->put(self::CAPTCHA_SESSION_KEY, $code);

        $digits = str_split($code);
        $digitElements = [];

        foreach ($digits as $index => $digit) {
            $x = 18 + ($index * 21);
            $y = 26 + random_int(-2, 2);
            $rotate = random_int(-8, 8);
            $safeDigit = htmlspecialchars($digit, ENT_QUOTES, 'UTF-8');
            $digitElements[] = sprintf(
                '<text x="%d" y="%d" fill="#ffffff" font-family="ui-monospace, SFMono-Regular, Menlo, Consolas, monospace" font-size="21" font-weight="700" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $rotate,
                $x,
                $y,
                $safeDigit,
            );
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="112" height="38" viewBox="0 0 112 38" role="img" aria-label="Kode Captcha">%s%s%s%s%s</svg>',
            '<defs><linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#0f4c9a"/><stop offset="100%" stop-color="#1d63b8"/></linearGradient></defs>',
            '<rect width="112" height="38" rx="4" fill="url(#bg)"/>',
            sprintf('<line x1="0" y1="%d" x2="112" y2="%d" stroke="rgba(255,255,255,0.22)" stroke-width="1"/>', random_int(8, 16), random_int(20, 30)),
            sprintf('<line x1="0" y1="%d" x2="112" y2="%d" stroke="rgba(255,255,255,0.18)" stroke-width="1"/>', random_int(22, 32), random_int(6, 15)),
            implode('', $digitElements),
        );

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Validasi pengajuan login portal operator maupun admin TALAS BOGOR dan arahkan ke dashboard.
     */
    public function login(Request $request, TalasDatabaseService $databaseService): RedirectResponse
    {
        $validated = $request->validateWithBag('portalLogin', [
            'role' => ['required', 'string', 'in:'.implode(',', self::ALLOWED_ROLES)],
            'instansi' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string', 'max:255'],
            'captcha' => ['required', 'string', 'max:12'],
        ], [
            'role.required' => 'Silakan pilih kategori peran terlebih dahulu.',
            'role.in' => 'Kategori peran tidak valid.',
            'instansi.required' => 'Silakan pilih instansi atau unit pengelola.',
            'password.required' => 'Kata sandi wajib diisi.',
            'captcha.required' => 'Kode captcha wajib diisi.',
        ]);

        $role = (string) $validated['role'];
        $instansiValue = trim((string) $validated['instansi']);

        $allRoleOptions = $databaseService->getPortalLoginOptions(config('talas_login', []));
        /** @var array<int, array{value: string, label: string}> $roleOptions */
        $roleOptions = $allRoleOptions[$role]['options'] ?? [];
        $matchedOption = collect($roleOptions)->first(
            static fn (array $option): bool => $option['value'] === $instansiValue
        );

        if ($instansiValue === '' || $instansiValue === '0' || $matchedOption === null) {
            return $this->failLogin(
                $request,
                'instansi',
                'Silakan pilih instansi atau unit pengelola yang sesuai dari daftar.'
            );
        }

        $expectedCaptcha = (string) $request->session()->pull(self::CAPTCHA_SESSION_KEY, '');
        $submittedCaptcha = trim((string) $validated['captcha']);

        if ($expectedCaptcha === '' || ! hash_equals($expectedCaptcha, $submittedCaptcha)) {
            return $this->failLogin(
                $request,
                'captcha',
                'Kode captcha tidak sesuai. Silakan masukkan kode terbaru pada gambar.'
            );
        }

        $throttleKey = Str::lower('portal-login:'.$request->ip().'|'.$role.'|'.$instansiValue);
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return $this->failLogin(
                $request,
                'credentials',
                "Terlalu banyak percobaan masuk. Silakan coba kembali dalam {$seconds} detik."
            );
        }

        RateLimiter::hit($throttleKey, 60);

        $password = (string) $validated['password'];
        $dbAuth = $databaseService->authenticatePortalInstansi($role, $instansiValue, $password);

        if ($dbAuth['use_legacy']) {
            $user = $dbAuth['user'];
        } else {
            /** @var User|null $user */
            $user = User::query()
                ->with(['role', 'department'])
                ->where(function ($query) use ($matchedOption): void {
                    $query->where('name', $matchedOption['label'])
                        ->orWhere('name', $matchedOption['value']);
                })
                ->first();

            if ($user !== null && ! Hash::check($password, $user->password)) {
                $user = null;
            }
        }

        if ($user !== null) {
            if (! $user->isActive()) {
                $statusMessage = match ($user->account_status) {
                    User::STATUS_PENDING => 'Akun Anda masih menunggu persetujuan dan aktivasi oleh Admin Diskominfo.',
                    User::STATUS_REJECTED => 'Pendaftaran akun Anda ditolak'.($user->rejection_reason ? ": {$user->rejection_reason}" : '.'),
                    default => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin Diskominfo.',
                };

                return $this->failLogin($request, 'credentials', $statusMessage);
            }

            RateLimiter::clear($throttleKey);

            $guard = ($role === 'admin' || $user->isStaff()) ? 'staff' : 'pegawai';
            Auth::guard($guard)->login($user);
            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $targetUrl = $guard === 'staff' ? route('staff.dashboard') : route('pegawai.dashboard');

            return redirect()->to($targetUrl)
                ->with('success', 'Selamat datang, '.$matchedOption['label'].'.');
        }

        return $this->failLogin(
            $request,
            'credentials',
            'Kata sandi untuk '.$matchedOption['label'].' salah. Silakan periksa kembali kata sandi Anda.'
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        Auth::guard('pegawai')->logout();
        Auth::guard('staff')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')
            ->with('portal_open', true)
            ->with('portal_status', 'Anda telah keluar dari seluruh sesi sistem.');
    }

    public function logoutPegawai(Request $request): RedirectResponse
    {
        $pegawaiId = Auth::guard('pegawai')->id();
        Auth::guard('pegawai')->logout();

        if ($pegawaiId !== null && Auth::guard('web')->id() === $pegawaiId) {
            Auth::guard('web')->logout();
        }

        $request->session()->regenerateToken();

        return redirect()->route('beranda')
            ->with('portal_open', true)
            ->with('portal_status', 'Sesi Operator Instansi telah keluar.');
    }

    public function logoutStaff(Request $request): RedirectResponse
    {
        $staffId = Auth::guard('staff')->id();
        Auth::guard('staff')->logout();

        if ($staffId !== null && Auth::guard('web')->id() === $staffId) {
            Auth::guard('web')->logout();
        }

        $request->session()->regenerateToken();

        return redirect()->route('beranda')
            ->with('portal_open', true)
            ->with('portal_status', 'Sesi Admin Diskominfo telah keluar.');
    }

    private function failLogin(Request $request, string $field, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->except(['password', 'captcha']))
            ->withErrors([$field => $message], 'portalLogin')
            ->with('portal_open', true);
    }
}
