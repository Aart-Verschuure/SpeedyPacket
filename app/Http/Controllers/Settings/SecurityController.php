<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): View
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'canManagePasskeys' => Features::canManagePasskeys(),
            'passkeys' => Features::canManagePasskeys()
                ? $request->user()
                    ->passkeys()
                    ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                    ->latest()
                    ->get()
                    ->map(fn ($passkey) => [
                        'id' => $passkey->id,
                        'name' => $passkey->name,
                        'authenticator' => $passkey->authenticator,
                        'created_at_diff' => $passkey->created_at->diffForHumans(),
                        'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                    ])
                    ->values()
                    ->all()
                : [],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ];

        $props['twoFactorEnabled'] = false;
        $props['setup'] = null;
        $props['recoveryCodes'] = [];

        if (Features::canManageTwoFactorAuthentication()) {
            $user = $request->user();

            // Na een foute bevestigingscode (errors in de sessie) de half ingestelde
            // tweestapsverificatie laten staan, zodat de QR-code blijft zichtbaar.
            if (! session()->has('errors')) {
                $request->ensureStateIsValid();
                $user->refresh();
            }

            $props['twoFactorEnabled'] = $user->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');

            // Net aangezet maar nog niet bevestigd: QR-code en sleutel tonen.
            if ($user->two_factor_secret && ! $user->two_factor_confirmed_at) {
                $props['setup'] = [
                    'qr' => $user->twoFactorQrCodeSvg(),
                    'key' => decrypt($user->two_factor_secret),
                ];
            }

            if ($props['twoFactorEnabled']) {
                $props['recoveryCodes'] = $user->recoveryCodes();
            }
        }

        return view('settings.security', $props);
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        session()->flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }
}
