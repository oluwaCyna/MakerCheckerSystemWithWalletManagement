<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'System Admin',
                'password' => Str::random(40),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if ($user->wasRecentlyCreated) {
            $status = Password::sendResetLink(['email' => $user->email]);

            if ($status !== Password::RESET_LINK_SENT) {
                throw new RuntimeException('Unable to send the administrator password setup link.');
            }
        }

        $user->wallet()->firstOrCreate();
        $this->call(SystemWalletSeeder::class);
    }
}
