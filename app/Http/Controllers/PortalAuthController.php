<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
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
     * Validasi pengajuan login portal operator maupun admin TALAS BOGOR.
     */
    public function login(Request $request): RedirectResponse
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

        /** @var array<int, array{value: string, label: string}> $roleOptions */
        $roleOptions = config("talas_login.{$role}.options", []);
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
        $user = User::query()
            ->where('name', $matchedOption['label'])
            ->orWhere('name', $matchedOption['value'])
            ->first();

        if ($user !== null && Hash::check($password, $user->password)) {
            RateLimiter::clear($throttleKey);
            Auth::login($user);
            $request->session()->regenerate();

            return back()
                ->with('portal_open', true)
                ->with('portal_role', $role)
                ->with('portal_status', 'Berhasil masuk sebagai '.$matchedOption['label'].'.');
        }

        return $this->failLogin(
            $request,
            'credentials',
            'Kredensial untuk '.$matchedOption['label'].' belum terverifikasi di server lokal atau kata sandi tidak sesuai.'
        );
    }

    private function failLogin(Request $request, string $field, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->except(['password', 'captcha']))
            ->withErrors([$field => $message], 'portalLogin')
            ->with('portal_open', true);
    }
}
