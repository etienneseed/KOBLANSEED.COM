<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Question\Question;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:create {--admin : Give the user administrator (media moderation) access}', function () {
    // Never echo the password if the terminal can't hide input, and keep it exactly as typed
    // (spaces included), minus the line ending from pressing Enter.
    $askSecret = fn (string $label): string => (string) preg_replace('/\r?\n\z/', '', (string) $this->output->askQuestion(
        (new Question($label))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false)
    ));

    $input = [
        'name' => trim((string) $this->ask('Name')),
        'email' => Str::lower(trim((string) $this->ask('Email address'))),
        'password' => $askSecret('Password'),
        'password_confirmation' => $askSecret('Confirm password'),
    ];

    $validator = Validator::make($input, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
        'password' => ['required', 'string', 'confirmed', Password::defaults()],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $user = User::create($validator->safe()->only(['name', 'email', 'password']));

    if ($this->option('admin')) {
        $user->forceFill(['is_admin' => true])->save();
    }

    $this->info(($this->option('admin') ? 'Created administrator ' : 'Created user ').$input['email'].'.');

    return 0;
})->purpose('Create a user account (the application has no public registration)');

Artisan::command('user:admin {email} {--revoke : Remove administrator access instead}', function (string $email) {
    $user = User::firstWhere('email', Str::lower(trim($email)));

    if ($user === null) {
        $this->error("No user has the email address {$email}.");

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();

    $this->info($user->is_admin ? "{$user->email} is now an administrator." : "{$user->email} is no longer an administrator.");

    return 0;
})->purpose('Grant or revoke administrator (media moderation) access');
