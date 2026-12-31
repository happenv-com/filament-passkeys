<?php

namespace Happenv\FilamentPasskeys\Support;

use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Asks for the current password before a user's passkeys are changed, as Filament does for its
 * authenticator app and laravel/passkeys for its own routes: being signed in is not enough to
 * add or remove a way of signing in.
 */
final class PasswordConfirmation
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Whether the signed-in user has to confirm: `filament-passkeys.confirm_password` is on and
     * the account has a password to confirm with.
     */
    public static function isRequired(): bool
    {
        return config('filament-passkeys.confirm_password', true)
            && filled(Filament::auth()->user()?->getAuthPassword());
    }

    public static function field(): TextInput
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/edit-profile.form.current_password.label'))
            ->validationAttribute(__('filament-panels::auth/pages/edit-profile.form.current_password.validation_attribute'))
            // Stop before `current_password` hashes a value that is not a string.
            ->rule('bail')
            ->string()
            ->currentPassword(guard: Filament::getAuthGuard())
            ->password()
            ->autocomplete('current-password')
            ->revealable(Filament::arePasswordsRevealable())
            ->required()
            ->visible(fn (): bool => self::isRequired())
            ->dehydrated(false);
    }

    /**
     * Count an attempt before the password is checked, whichever action it is made through. The
     * rate limit of the action itself is per IP address and action, not per account.
     *
     * @throws ValidationException when the account has no attempts left
     */
    public static function recordAttempt(TextInput $field): void
    {
        if (! self::isRequired()) {
            return;
        }

        if (RateLimiter::tooManyAttempts(self::rateLimiterKey(), self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                $field->getStatePath() => __('filament-panels::auth/multi-factor/app/actions/disable.modal.form.code.messages.rate_limited'),
            ]);
        }

        RateLimiter::increment(self::rateLimiterKey());
    }

    /**
     * Forget the attempts once the password was right, so that adding or removing several
     * passkeys in a row does not use them up.
     */
    public static function clearAttempts(): void
    {
        if (self::isRequired()) {
            RateLimiter::clear(self::rateLimiterKey());
        }
    }

    private static function rateLimiterKey(): string
    {
        $user = Filament::auth()->user();

        return 'filament-passkeys:confirm-password:' . hash('sha256', implode('|', [
            Filament::getAuthGuard(),
            $user ? $user::class : '',
            (string) $user?->getAuthIdentifier(),
        ]));
    }
}
