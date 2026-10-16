<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AuthController
{
    public function redirect()
    {
        abort_unless(config('services.google.client_id'), 503, 'Configure Google OAuth no .env.');

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth callback failed.', ['reason' => 'invalid_state']);

            return redirect()->route('login')->withErrors(['login' => 'A sessão de login expirou ou não corresponde a este navegador. Inicie novamente o login com Google.']);
        } catch (\Throwable $e) {
            // Exception messages may contain OAuth codes, tokens or client secrets.
            Log::warning('Google OAuth callback failed.', ['reason' => 'provider_error', 'exception_class' => get_class($e)]);

            return redirect()->route('login')->withErrors(['login' => 'Não foi possível validar o login. Tente novamente.']);
        }
        $verified = $google->user['verified_email'] ?? $google->user['email_verified'] ?? false;
        abort_unless($verified === true || $verified === 'true', 403, 'E-mail Google não verificado.');
        abort_unless(filled($google->getId()) && filled($google->getEmail()), 403, 'Identidade Google inválida.');
        $user = DB::transaction(function () use ($google) {
            $user = User::where('email', mb_strtolower((string) $google->getEmail()))->where('active', true)->lockForUpdate()->first();
            abort_unless($user && (! $user->google_id || hash_equals($user->google_id, (string) $google->getId())), 403, 'Conta não autorizada.');
            $user->update(['google_id' => $google->getId(), 'name' => $google->getName() ?: $user->name, 'avatar' => $google->getAvatar(), 'last_login_at' => now()]);

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
