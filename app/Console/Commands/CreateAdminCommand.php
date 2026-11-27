<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'fiesta:create-admin
        {--name= : Full name}
        {--email= : Email address}
        {--phone= : Optional phone}';

    protected $description = 'Create a Fiesta admin account';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Full name');
        $email = $this->option('email') ?: $this->ask('Email address');
        $phone = $this->option('phone');

        $password = $this->secret('Password (min 8 chars, upper + lower case letters and a number)');
        $confirmation = $this->secret('Confirm password');

        $validator = Validator::make(
            compact('name', 'email', 'phone', 'password')
                + ['password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'min:2', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'phone' => ['nullable', 'string', 'max:30'],
                'password' => [
                    'required',
                    'confirmed',
                    Password::min(8)->letters()->mixedCase()->numbers(),
                ],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
        ]);

        $admin->role = User::ROLE_ADMIN;
        $admin->is_active = true;
        $admin->save();

        $this->info("Admin account created for {$admin->email}.");

        return self::SUCCESS;
    }
}