<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create
        {--name= : Admin display name}
        {--email= : Admin login email}
        {--password= : Password (leave empty to be prompted, or use --generate)}
        {--generate : Generate a strong random password and print it once}';

    protected $description = 'Create an administrator account, or reset the password of an existing one';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Admin email');
        $existing = Admin::where('email', $email)->first();
        $name = $this->option('name') ?: ($existing?->name ?? $this->ask('Admin name', 'Administrator'));

        if ($this->option('generate')) {
            $password = Str::password(16, symbols: false);
        } else {
            $password = $this->option('password') ?: $this->secret('Password (min 10 characters, letters and numbers)');
        }

        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->info($existing ? "Password updated for {$email}." : "Administrator {$email} created.");
        if ($this->option('generate')) {
            $this->warn("Generated password (shown only once): {$password}");
        }
        $this->line('Log in at: '.url('/admin/login'));

        return self::SUCCESS;
    }
}
