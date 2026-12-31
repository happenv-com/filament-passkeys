<?php

use Filament\Actions\Action;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Happenv\FilamentPasskeys\PasskeyAuthentication;
use Happenv\FilamentPasskeys\Tests\Fixtures\User;
use Happenv\FilamentPasskeys\Tests\Support\VirtualAuthenticator;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Passkey;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

function removePasskeyAction(Passkey $passkey): TestAction
{
    return TestAction::make('removePasskey')->schemaComponent("passkey.passkeys.{$passkey->getKey()}.actions", schema: 'content');
}

it('lists the passkeys of the user on the profile', function (): void {
    $user = createUser();
    registerPasskey($user, new VirtualAuthenticator, 'MacBook');
    registerPasskey($user, new VirtualAuthenticator, 'Android phone');

    registerPasskey(createUser('other@example.com'), new VirtualAuthenticator, 'Someone else');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->assertSchemaComponentVisible('passkey.passkeys', 'content')
        ->assertSee('MacBook')
        ->assertSee('Android phone')
        ->assertDontSee('Someone else');
});

it('loads the passkeys of the user once per render', function (): void {
    $user = createUser();
    registerPasskey($user, new VirtualAuthenticator, 'MacBook');
    registerPasskey($user, new VirtualAuthenticator, 'Android phone');

    actingAs($user);
    DB::enableQueryLog();

    Livewire::test(EditProfile::class)->assertSee('MacBook');

    $passkeyListQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => str_starts_with($query, 'select * from "passkeys"'));

    expect($passkeyListQueries)->toHaveCount(1);
});

it('lists every passkey newest first even when the app preloaded the relation otherwise', function (Closure $preload): void {
    $user = createUser();
    $older = registerPasskey($user, new VirtualAuthenticator, 'Older key');
    $older->forceFill(['created_at' => now()->subDay()])->save();
    registerPasskey($user, new VirtualAuthenticator, 'Newer key');

    $preload($user);

    expect(PasskeyAuthentication::make()->getPasskeys($user)->pluck('name')->all())->toBe(['Newer key', 'Older key']);
})->with([
    'constrained' => [fn (User $user) => $user->load(['passkeys' => fn ($query) => $query->where('name', 'Older key')])],
    'oldest first' => [fn (User $user) => $user->load(['passkeys' => fn ($query) => $query->oldest()])],
]);

it('shows which authenticator holds a passkey', function (): void {
    $user = createUser();
    registerPasskey($user, new VirtualAuthenticator(aaguid: '08987058-cadc-4b81-b6e1-30de50dcbe96'), 'Work laptop');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->assertSee('Work laptop')
        ->assertSee('Windows Hello');
});

it('hides the list when the user has no passkeys', function (): void {
    actingAs(createUser());

    Livewire::test(EditProfile::class)
        ->assertSchemaComponentHidden('passkey.passkeys', 'content');
});

it('removes a single passkey and keeps the others', function (): void {
    Event::fake([PasskeyDeleted::class]);

    $user = createUser();
    $macbook = registerPasskey($user, new VirtualAuthenticator, 'MacBook');
    registerPasskey($user, new VirtualAuthenticator, 'Android phone');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->callAction(removePasskeyAction($macbook), ['password' => 'password'])
        ->assertNotified(__('filament-passkeys::actions/remove.notifications.removed.title'))
        ->assertDontSee('MacBook')
        ->assertSee('Android phone');

    expect($user->passkeys()->pluck('name')->all())->toBe(['Android phone'])
        ->and($user->hasPasskeysEnabled())->toBeTrue();

    Event::assertDispatchedTimes(PasskeyDeleted::class, 1);
});

it('warns that removing the last passkey turns passkey verification off', function (): void {
    $user = createUser();
    $passkey = registerPasskey($user, new VirtualAuthenticator, 'MacBook');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->mountAction(removePasskeyAction($passkey))
        ->assertMountedActionModalSee(__('filament-passkeys::actions/remove.modal.description_last'))
        ->setActionData(['password' => 'password'])
        ->callMountedAction()
        ->assertSchemaComponentHidden('passkey.passkeys', 'content');

    expect($user->hasPasskeysEnabled())->toBeFalse();
});

it('does not warn about turning passkey verification off while other passkeys remain', function (): void {
    $user = createUser();
    $passkey = registerPasskey($user, new VirtualAuthenticator, 'MacBook');
    registerPasskey($user, new VirtualAuthenticator, 'Android phone');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->mountAction(removePasskeyAction($passkey))
        ->assertMountedActionModalSee(__('filament-passkeys::actions/remove.modal.description'))
        ->assertMountedActionModalDontSee(__('filament-passkeys::actions/remove.modal.description_last'));
});

it('cannot reach a passkey of another user', function (): void {
    $user = createUser();
    registerPasskey($user, new VirtualAuthenticator, 'MacBook');

    $foreign = registerPasskey(createUser('other@example.com'), new VirtualAuthenticator, 'Someone else');

    actingAs($user);

    expect(fn () => Livewire::test(EditProfile::class)->callAction(removePasskeyAction($foreign)))
        ->toThrow(ActionNotResolvableException::class);

    expect(Passkey::whereKey($foreign->getKey())->exists())->toBeTrue();
});

it('shows remove as an icon button with a tooltip', function (): void {
    $user = createUser();
    $passkey = registerPasskey($user, new VirtualAuthenticator, 'MacBook');

    actingAs($user);

    Livewire::test(EditProfile::class)
        ->assertActionExists(
            removePasskeyAction($passkey),
            fn (Action $action): bool => $action->isIconButton()
                && ($action->getTooltip() === __('filament-passkeys::actions/remove.label')),
        );
});
