<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            $status = $user->account_status;
            Auth::guard()->logout();
            $request->session()->regenerateToken();

            $message = match ($status) {
                User::STATUS_PENDING => 'Akun Anda masih menunggu aktivasi oleh Supervisor/Admin Helpdesk.',
                User::STATUS_REJECTED => 'Pendaftaran akun Anda ditolak oleh Supervisor/Admin Helpdesk.',
                default => 'Akun Anda saat ini nonaktif. Hubungi tim Helpdesk Kominfo.',
            };

            return redirect()->route('login')->withErrors(['identifier' => $message]);
        }

        return $next($request);
    }
}
