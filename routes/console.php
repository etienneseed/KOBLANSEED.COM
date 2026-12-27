<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:create', function () {
    $input = [
        'name' => trim((string) $this->ask('Name')),
        'email' => Str::lower(trim((string) $this->ask('Email address'))),
        'password' => (string) $this->secret('Password'),
        'password_confirmation' => (string) $this->secret('Confirm password'),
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

    User::create($validator->safe()->only(['name', 'email', 'password']));

    $this->info("Created user {$input['email']}.");

    return 0;
})->purpose('Create a user account (the application has no public registration)');
