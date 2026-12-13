<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ProvisionAdmin extends Command
{
    protected $signature = 'app:provision-admin';

    protected $description = 'Create an admin account or promote an existing account';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal. No changes were made.');

            return self::FAILURE;
        }

        $email = $this->promptForEmail();
        if ($email === null) {
            return $this->cancel();
        }

        $user = User::query()->where('email', $email)->first();
        if ($user?->isAdmin()) {
            $this->info("The account {$email} is already an admin. No changes were made.");

            return self::SUCCESS;
        }

        if ($user !== null) {
            $confirmation = $this->ask("Type {$email} exactly to promote this existing account");
            if (! is_string($confirmation) || ! hash_equals($email, trim($confirmation))) {
                $this->warn('Email confirmation did not match. No changes were made.');

                return self::FAILURE;
            }

            $user->is_admin = true;
            $user->email_verified_at = now();
            $user->save();

            $this->info("Account {$email} was promoted to admin. Its password was not changed.");

            return self::SUCCESS;
        }

        $name = $this->promptForName();
        if ($name === null) {
            return $this->cancel();
        }

        $password = $this->promptForPassword();
        if ($password === null) {
            return $this->cancel();
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->is_admin = true;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Admin account {$email} was created.");

        return self::SUCCESS;
    }

    private function promptForEmail(): ?string
    {
        while (true) {
            $email = $this->ask('Admin email');
            if (! is_string($email)) {
                return null;
            }

            $email = mb_strtolower(trim($email));
            $validator = Validator::make(
                ['email' => $email],
                ['email' => ['required', 'string', 'email', 'max:255']],
            );

            if ($validator->passes()) {
                return $email;
            }

            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
        }
    }

    private function promptForName(): ?string
    {
        while (true) {
            $name = $this->ask('Admin name');
            if (! is_string($name)) {
                return null;
            }

            $name = trim($name);
            $validator = Validator::make(
                ['name' => $name],
                ['name' => ['required', 'string', 'max:255']],
            );

            if ($validator->passes()) {
                return $name;
            }

            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
        }
    }

    private function promptForPassword(): ?string
    {
        while (true) {
            $password = $this->secret('Admin password');
            if (! is_string($password)) {
                return null;
            }

            $confirmation = $this->secret('Confirm admin password');
            if (! is_string($confirmation)) {
                return null;
            }

            if (! hash_equals($password, $confirmation)) {
                $this->error('The passwords do not match.');

                continue;
            }

            $validator = Validator::make(
                ['password' => $password],
                ['password' => ['required', 'string', Password::defaults()]],
            );

            if ($validator->passes()) {
                return $password;
            }

            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
        }
    }

    private function cancel(): int
    {
        $this->warn('Provisioning cancelled. No changes were made.');

        return self::FAILURE;
    }
}
