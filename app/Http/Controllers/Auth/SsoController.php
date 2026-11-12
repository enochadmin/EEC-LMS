<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    /**
     * Supported institutional Single Sign-On providers.
     */
    private const PROVIDERS = [
        'microsoft' => [
            'label' => 'Microsoft',
            'driver' => 'microsoft',
        ],
        'google' => [
            'label' => 'Google',
            'driver' => 'google',
        ],
    ];

    /**
     * Redirect the user to the external Single Sign-On provider.
     */
    public function redirect(string $provider): RedirectResponse
    {
        $meta = $this->resolveProvider($provider);

        if (! $this->isConfigured($provider)) {
            return redirect()
                ->route('login')
                ->with('sso_error', __(':provider Single Sign-On is not configured yet. Please sign in with your EEC email and password, or contact your administrator.', [
                    'provider' => $meta['label'],
                ]));
        }

        $socialite = '\\Laravel\\Socialite\\Facades\\Socialite';

        return $socialite::driver($meta['driver'])->redirect();
    }

    /**
     * Handle the OAuth callback from the Single Sign-On provider.
     */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $meta = $this->resolveProvider($provider);

        if (! $this->isConfigured($provider)) {
            return redirect()
                ->route('login')
                ->with('sso_error', __(':provider Single Sign-On is not configured yet.', [
                    'provider' => $meta['label'],
                ]));
        }

        try {
            $socialite = '\\Laravel\\Socialite\\Facades\\Socialite';
            $ssoUser = $socialite::driver($meta['driver'])->user();
        } catch (\Throwable $e) {
            return redirect()
                ->route('login')
                ->with('sso_error', __('Unable to authenticate with :provider. Please try again or use your email and password.', [
                    'provider' => $meta['label'],
                ]));
        }

        $email = Str::lower(trim((string) $ssoUser->getEmail()));

        if ($email === '') {
            return redirect()
                ->route('login')
                ->with('sso_error', __(':provider did not return an email address for your account.', [
                    'provider' => $meta['label'],
                ]));
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return redirect()
                ->route('login')
                ->with('sso_error', __('No EEC LMS account matches :email. Please contact your administrator to provision access.', [
                    'email' => $email,
                ]));
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Validate the requested provider slug and return its metadata.
     */
    private function resolveProvider(string $provider): array
    {
        abort_unless(array_key_exists($provider, self::PROVIDERS), 404);

        return self::PROVIDERS[$provider];
    }

    /**
     * Determine whether Socialite and the provider credentials are ready.
     */
    private function isConfigured(string $provider): bool
    {
        if (! class_exists('\\Laravel\\Socialite\\Facades\\Socialite')) {
            return false;
        }

        $config = config("services.{$provider}", []);

        return (bool) ($config['enabled'] ?? false)
            && ! empty($config['client_id'])
            && ! empty($config['client_secret']);
    }
}
