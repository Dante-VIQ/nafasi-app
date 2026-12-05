<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class NafasiMakeAdmin extends Command
{
    protected $signature = 'nafasi:make-admin {email} {--name=Admin}';

    protected $description = 'Create an administrator (asks for the password; none is ever stored in the code)';

    public function handle(): int
    {
        $data = ['email' => strtolower($this->argument('email')), 'password' => (string) $this->secret('Password (12+ characters)')];

        $validator = Validator::make($data, ['email' => 'required|email|unique:users', 'password' => ['required', Password::defaults()]]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        (new User)->forceFill($data + ['name' => $this->option('name'), 'role' => 'admin'])->save();
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
