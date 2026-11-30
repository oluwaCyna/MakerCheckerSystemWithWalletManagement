<?php

namespace Database\Seeders;

use App\Models\Company;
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
        $company = Company::firstOrCreate(['name' => 'Example company']);
        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'System Admin',
                'company_id' => $company->id,
                'password' => Str::random(40),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        if ($user->company_id !== $company->id || ! $user->isAdmin()) {
            throw new RuntimeException('The example administrator email already belongs to another account.');
        }

        if ($user->wasRecentlyCreated) {
            $status = Password::sendResetLink(['email' => $user->email]);

            if ($status !== Password::RESET_LINK_SENT) {
                throw new RuntimeException('Unable to send the administrator password setup link.');
            }
        }

        $user->wallet()->firstOrCreate([], ['company_id' => $company->id]);
        $this->call(SystemWalletSeeder::class);
    }
}
