<?php

use App\Modules\Auth\Models\User;
use App\Modules\Auth\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;

const LINK_MESSAGE = 'Si un compte existe avec cette adresse, un email contenant un lien vient de lui être envoyé.';

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create(['email' => 'marie@example.com']);
});

function askForLink(string $email): TestResponse
{
    return test()->from(route('auth.password.request'))->post(route('auth.password.email'), ['email' => $email]);
}

test('displays the page to a guest', function () {
    $this->get('/auth/forgot-password')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('modules/auth/Pages/ForgotPassword')
            ->where('page.title', 'Mot de passe oublié'));
});

test('sends a link, whatever the case of the email', function (string $email) {
    askForLink($email)->assertRedirect(route('auth.password.request'));

    Notification::assertSentToTimes($this->user, ResetPasswordNotification::class, 1);
})->with(['marie@example.com', 'Marie@Example.com']);

test('writes the email in French with a link to the reset page', function () {
    askForLink('marie@example.com');

    Notification::assertSentTo($this->user, function (ResetPasswordNotification $notification) {
        $mail = $notification->toMail($this->user);
        $html = (string) $mail->render();

        expect($mail->subject)->toBe('Réinitialisation de votre mot de passe')
            ->and($mail->actionUrl)->toBe(route('auth.password.reset', ['token' => $notification->token, 'email' => 'marie@example.com']))
            ->and($html)->toContain('Bonjour', '60 minutes', 'Tous droits réservés', 'Si vous ne parvenez pas')
            ->not->toContain('Hello', 'Regards', 'All rights reserved', 'having trouble');

        return true;
    });
});

test('gives the same answer whether a link is sent or not', function (string $email, int $requests) {
    $this->freezeTime();
    foreach (range(1, $requests) as $request) {
        askForLink($email)->assertRedirect(route('auth.password.request'))->assertSessionHasNoErrors();

        $this->get(route('auth.password.request'))->assertInertia(fn (AssertableInertia $page) => $page
            ->hasFlash('alert', ['color' => 'success', 'text' => LINK_MESSAGE]));
    }

    Notification::assertCount($email === 'marie@example.com' ? 1 : 0);
})->with([
    'known email' => ['marie@example.com', 1],
    'asked twice in a minute' => ['marie@example.com', 2],
    'unknown email' => ['unknown@example.com', 1],
]);

test('explains an invalid email', function (string $email, string $message) {
    askForLink($email)->assertSessionHasErrors(['email' => $message]);

    Notification::assertNothingSent();
})->with([
    'empty' => ['', 'Le champ adresse email est obligatoire.'],
    'invalid' => ['marie', 'Le champ adresse email doit être une adresse email valide.'],
]);

test('sends a logged-in user back to the home page', function () {
    $this->actingAs($this->user)->get(route('auth.password.request'))->assertRedirect(route('home'));
});
