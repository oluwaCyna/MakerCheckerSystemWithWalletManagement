<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

class SystemWalletSeeder extends Seeder
{
    public function run(): void
    {
        Company::query()->each(function (Company $company): void {
            $company->pool()->firstOrCreate(
                ['system_key' => Wallet::SYSTEM_POOL_KEY],
                ['balance' => '0.00']
            );
        });
    }
}
