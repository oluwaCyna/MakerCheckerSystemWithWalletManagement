<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('wallets')
            ->whereNotNull('user_id')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists()) {
            throw new RuntimeException('Duplicate user wallets must be reconciled before adding the unique wallet owner constraint.');
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqliteWallets(true);

            return;
        }

        Schema::table('wallets', function (Blueprint $table): void {
            $table->dropForeign('wallets_user_id_foreign');
        });

        DB::statement('ALTER TABLE wallets MODIFY user_id BIGINT UNSIGNED NULL');

        Schema::table('wallets', function (Blueprint $table): void {
            $table->string('system_key', 64)->nullable();
            $table->foreign('user_id', 'wallets_user_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
            $table->unique('user_id', 'wallets_user_id_unique');
            $table->unique(['company_id', 'system_key'], 'wallets_company_system_key_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('wallets')->whereNotNull('system_key')->exists()
            || DB::table('wallets')->whereNull('user_id')->exists()) {
            throw new RuntimeException('The system wallet must be removed or reassigned before this migration can be rolled back.');
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqliteWallets(false);

            return;
        }

        Schema::table('wallets', function (Blueprint $table): void {
            $table->dropForeign('wallets_user_id_foreign');
            $table->dropUnique('wallets_user_id_unique');
            $table->dropUnique('wallets_company_system_key_unique');
            $table->dropColumn('system_key');
        });

        DB::statement('ALTER TABLE wallets MODIFY user_id BIGINT UNSIGNED NOT NULL');

        Schema::table('wallets', function (Blueprint $table): void {
            $table->foreign('user_id', 'wallets_user_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    private function rebuildSqliteWallets(bool $withSystemKey): void
    {
        Schema::create('wallets_new', function (Blueprint $table) use ($withSystemKey): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('user_id')->nullable($withSystemKey);

            if ($withSystemKey) {
                $table->string('system_key', 64)->nullable();
            }

            $table->decimal('balance', 10, 2)->default(0.00);
            $table->timestamps();
            $table->foreign('user_id', 'wallets_user_id_foreign')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            if ($withSystemKey) {
                $table->unique('user_id', 'wallets_user_id_unique');
                $table->unique(['company_id', 'system_key'], 'wallets_company_system_key_unique');
            }
        });

        DB::table('wallets_new')->insertUsing(
            ['id', 'company_id', 'user_id', 'balance', 'created_at', 'updated_at'],
            DB::table('wallets')->select(['id', 'company_id', 'user_id', 'balance', 'created_at', 'updated_at'])
        );

        Schema::drop('wallets');
        Schema::rename('wallets_new', 'wallets');
    }
};
