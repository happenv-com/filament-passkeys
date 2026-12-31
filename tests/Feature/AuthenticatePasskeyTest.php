<?php

use Filament\Facades\Filament;
use Happenv\FilamentPasskeys\Livewire\AuthenticatePasskey;
use Happenv\FilamentPasskeys\Support\PendingCeremony;
use Happenv\FilamentPasskeys\Tests\Fixtures\Admin;
use Happenv\FilamentPasskeys\Tests\Fixtures\User;
use Happenv\FilamentPasskeys\Tests\Support\VirtualAuthenticator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Passkeys;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Webauthn\PublicKeyCredentialRequestOptions;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;

afterEach(function (): void {
    Passkeys::authorizeLoginUsing(null);
});

function passkeyLoginButton()
{
    return Livewire::test(AuthenticatePasskey::class, ['panel' => 'admin', 'redirectUrl' => '/admin']);
}

function requestLoginOptions($component): array
{
    $component
        ->call('getOptions')
        ->assertDispatched('passkey-authentication-options-ready');

    return browserOptionsFromSession(AuthenticatePasskey::OPTIONS_SESSION_KEY, PublicKeyCredentialRequestOptions::class);
}

it('signs in with a discoverable passkey', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    expect($options['allowCredentials'] ?? [])->toBeEmpty();

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertRedirect('/admin');

    assertAuthenticatedAs($user);
});

it('signs in even when an overlapping request wrote the session back meanwhile', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);
    $readBeforeTheCeremony = session()->all();

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    writeSessionBackFromAnOverlappingRequest($readBeforeTheCeremony);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertRedirect('/admin');

    assertAuthenticatedAs($user);
});

it('returns to the page the visitor wanted before signing in', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);
    session()->put('url.intended', url('/admin/orders/42'));

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertRedirect(url('/admin/orders/42'));

    assertAuthenticatedAs($user);
    expect(session()->has('url.intended'))->toBeFalse();
});

it('rejects an invalid assertion', function (): void {
    $user = createUser();
    registerPasskey($user, new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', (new VirtualAuthenticator)->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect()
        ->assertSee(__('filament-passkeys::login_button.errors.invalid'));

    assertGuest();
});

it('rejects an assertion without pending options', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);
    PendingCeremony::forget(AuthenticatePasskey::OPTIONS_SESSION_KEY);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect();

    assertGuest();
});

it('does not sign in a user who cannot access the panel', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);
    User::$canAccessPanel = false;

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect();

    assertGuest();
});

it('does not sign in on a guard whose user provider serves other accounts', function (): void {
    Schema::create('admins', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email');
        $table->string('password');
        $table->rememberToken();
        $table->timestamps();
    });

    config()->set('auth.providers.admins', ['driver' => 'eloquent', 'model' => Admin::class]);
    config()->set('auth.guards.staff', ['driver' => 'session', 'provider' => 'admins']);
    Filament::getPanel('admin')->authGuard('staff');

    $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password']);
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    expect($user->getKey())->toBe($admin->getKey());

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect()
        ->assertSee(__('filament-passkeys::login_button.errors.invalid'));

    assertGuest('staff');
});

it('does not sign in a user the guard\'s user provider does not return', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    Auth::guard('web')->getProvider()->withQuery(fn (Builder $query): Builder => $query->where('email', '!=', $user->email));

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect();

    assertGuest();
});

it('honours the laravel/passkeys login authorization callback', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    Passkeys::authorizeLoginUsing(fn (): bool => throw ValidationException::withMessages([
        'credential' => ['This account has been banned.'],
    ]));

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertNoRedirect()
        ->assertSee('This account has been banned.');

    assertGuest();
});

it('locks the panel and redirect url', function (string $property): void {
    passkeyLoginButton()->set($property, 'other');
})->with(['panel', 'redirectUrl'])->throws(CannotUpdateLockedPropertyException::class);

it('does not send a notification after signing in', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()))
        ->assertRedirect('/admin')
        ->assertNotNotified();
});

it('hands the RP ID to the login button so the browser can detect a related origin', function (): void {
    config()->set('passkeys.relying_party_id', 'acme.example.test');

    passkeyLoginButton()
        ->assertSeeHtml("isCeremonyBlocked('acme.example.test')")
        ->assertSee(__('filament-passkeys::related_origin.unsupported'));
});

it('remembers the user when the remember box was ticked', function (): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()), true)
        ->assertRedirect('/admin');

    assertAuthenticatedAs($user);
    expect($user->fresh()->getRememberToken())->not->toBeEmpty()
        ->and(Cookie::hasQueued(Auth::guard()->getRecallerName()))->toBeTrue();
});

it('does not remember the user by default or when the box was not ticked', function (array $arguments): void {
    $user = createUser();
    registerPasskey($user, $authenticator = new VirtualAuthenticator);

    $component = passkeyLoginButton();
    $options = requestLoginOptions($component);

    $component
        ->call('authenticate', $authenticator->authenticate($options, $user->getPasskeyUserHandle()), ...$arguments)
        ->assertRedirect('/admin');

    assertAuthenticatedAs($user);
    expect($user->fresh()->getRememberToken())->toBeEmpty()
        ->and(Cookie::hasQueued(Auth::guard()->getRecallerName()))->toBeFalse();
})->with([[[]], [[false]]]);

it('limits how often a guest can ask for login options', function (): void {
    $component = passkeyLoginButton();

    foreach (range(1, 20) as $attempt) {
        $component->call('getOptions')->assertDispatched('passkey-authentication-options-ready');
    }

    PendingCeremony::forget(AuthenticatePasskey::OPTIONS_SESSION_KEY);

    passkeyLoginButton()
        ->call('getOptions')
        ->assertNotDispatched('passkey-authentication-options-ready');

    expect(PendingCeremony::has(AuthenticatePasskey::OPTIONS_SESSION_KEY))->toBeFalse();
});
