<?php

use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Happenv\FilamentPasskeys\PasskeyAuthentication;
use Happenv\FilamentPasskeys\Support\PendingCeremony;
use Happenv\FilamentPasskeys\Tests\Fixtures\User;
use Happenv\FilamentPasskeys\Tests\Support\VirtualAuthenticator;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');

    $this->user = createUser();
    $this->passkey = registerPasskey($this->user, new VirtualAuthenticator);

    actingAs($this->user);
});

dataset('actions that change passkeys', [
    'set up' => [fn (): TestAction => TestAction::make('setUpPasskeyAuthentication')->schemaComponent('passkey', schema: 'content')],
    'remove' => [fn (): TestAction => TestAction::make('removePasskey')->schemaComponent("passkey.passkeys.{$this->passkey->getKey()}.actions", schema: 'content')],
    'turn off' => [fn (): TestAction => TestAction::make('disablePasskeyAuthentication')->schemaComponent('passkey', schema: 'content')],
]);

it('asks for the current password', function (TestAction $action, ?string $password): void {
    Livewire::test(EditProfile::class)
        ->callAction($action, ['password' => $password])
        ->assertHasActionErrors(['password'])
        ->assertNotDispatched('filament-passkeys-registration-options-ready');

    expect($this->user->passkeys()->count())->toBe(1)
        ->and(PendingCeremony::has(PasskeyAuthentication::REGISTRATION_OPTIONS_SESSION_KEY))->toBeFalse();
})->with('actions that change passkeys')->with(['missing' => [null], 'wrong' => ['not-the-password']]);

it('checks the password again when the browser answers', function (): void {
    $page = Livewire::test(EditProfile::class)
        ->callAction(TestAction::make('setUpPasskeyAuthentication')->schemaComponent('passkey', schema: 'content'), ['password' => 'password'])
        ->assertHasNoActionErrors()
        ->assertDispatched('filament-passkeys-registration-options-ready');

    $page
        ->setActionData(['password' => 'not-the-password', 'credential' => '{}'])
        ->callMountedAction()
        ->assertHasActionErrors(['password']);

    expect(PendingCeremony::has(PasskeyAuthentication::REGISTRATION_OPTIONS_SESSION_KEY))->toBeTrue();
});

it('limits wrong passwords per account across the actions', function (): void {
    $setUp = TestAction::make('setUpPasskeyAuthentication')->schemaComponent('passkey', schema: 'content');
    $turnOff = TestAction::make('disablePasskeyAuthentication')->schemaComponent('passkey', schema: 'content');

    foreach (range(1, 5) as $attempt) {
        Livewire::test(EditProfile::class)
            ->callAction($setUp, ['password' => 'not-the-password'])
            ->assertHasActionErrors(['password']);
    }

    Livewire::test(EditProfile::class)
        ->callAction($turnOff, ['password' => 'password'])
        ->assertHasActionErrors(['password']);

    expect($this->user->passkeys()->count())->toBe(1);
});

it('does not count right passwords as attempts', function (): void {
    foreach (range(1, 6) as $attempt) {
        Livewire::test(EditProfile::class)
            ->callAction(TestAction::make('setUpPasskeyAuthentication')->schemaComponent('passkey', schema: 'content'), ['password' => 'password'])
            ->assertHasNoActionErrors();
    }
});

it('does not ask when there is no password to confirm or the option is off', function (Closure $arrange): void {
    $arrange($this->user);

    Livewire::test(EditProfile::class)
        ->callAction(TestAction::make('disablePasskeyAuthentication')->schemaComponent('passkey', schema: 'content'))
        ->assertHasNoActionErrors();

    expect($this->user->passkeys()->count())->toBe(0);
})->with([
    'account without a password' => [fn (User $user) => $user->setRawAttributes([...$user->getAttributes(), 'password' => ''])->saveQuietly()],
    'option off' => [fn (User $user) => config()->set('filament-passkeys.confirm_password', false)],
]);
