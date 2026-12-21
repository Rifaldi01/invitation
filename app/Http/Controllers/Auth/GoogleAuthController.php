<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Teams\CreateTeam;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(CreateTeam $createTeam): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')
                ->withErrors(['google' => 'Tidak dapat mengautentikasi akun Google. Silakan coba kembali.']);
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Pengguna SATYAINVITE'));
        $verified = (bool) ($googleUser->user['verified_email'] ?? false);

        if ($googleId === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $verified) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Google tidak memberikan alamat email terverifikasi. Gunakan metode login lain.']);
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user && Str::lower($user->email) !== $email) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Akun Google ini sudah terhubung ke alamat email lain.']);
        }

        if (! $user) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user && $user->google_id && $user->google_id !== $googleId) {
                return redirect()->route('login')
                    ->withErrors(['google' => 'Akun ini sudah terhubung dengan akun Google yang berbeda.']);
            }

            if (! $user) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::random(64),
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
                $user->assignRole('user');
                $createTeam->handle($user, $user->name."'s Team", isPersonal: true);
            }

            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?: now(),
            ])->save();
        }

        if ($user->status !== 'active') {
            return redirect()->route('login')
                ->withErrors(['google' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator.']);
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
