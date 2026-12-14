<?php

use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the forgot password form', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee(__('store.forgot_password'));
});

it('sends the shop email to an existing customer', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'sara@example.com']);

    Livewire::test(ForgotPasswordPage::class)
        ->set('email', 'sara@example.com')
        ->call('send')
        ->assertSet('sent', true);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
        expect($notification->url)->toContain('/reset-password/')
            ->and($notification->url)->toContain(rawurlencode($user->email));

        return true;
    });
});

it('answers the same way for an address that has no account', function () {
    Notification::fake();

    Livewire::test(ForgotPasswordPage::class)
        ->set('email', 'nobody@example.com')
        ->call('send')
        ->assertSet('sent', true);

    Notification::assertNothingSent();
});

it('resets the password with a valid token and the new password works', function () {
    $user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'old-password']);
    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPasswordPage::class, ['token' => $token])
        ->set('email', 'sara@example.com')
        ->set('password', 'new-password-1')
        ->set('passwordConfirmation', 'new-password-1')
        ->call('updatePassword')
        ->assertRedirect(route('login'));

    expect(Hash::check('new-password-1', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid or already used token', function () {
    $user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'old-password']);

    Livewire::test(ResetPasswordPage::class, ['token' => 'not-a-real-token'])
        ->set('email', 'sara@example.com')
        ->set('password', 'new-password-1')
        ->set('passwordConfirmation', 'new-password-1')
        ->call('updatePassword')
        ->assertHasErrors('email');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

it('requires the confirmation to match', function () {
    $user = User::factory()->create(['email' => 'sara@example.com']);
    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPasswordPage::class, ['token' => $token])
        ->set('email', 'sara@example.com')
        ->set('password', 'new-password-1')
        ->set('passwordConfirmation', 'different')
        ->call('updatePassword')
        ->assertHasErrors('passwordConfirmation');
});
