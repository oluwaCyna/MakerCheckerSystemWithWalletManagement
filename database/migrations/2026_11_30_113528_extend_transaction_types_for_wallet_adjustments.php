<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $this->changeTypes(true);
    }

    public function down(): void
    {
        if (DB::table('transactions')->whereIn('type', ['wallet_credit', 'wallet_debit'])->exists()) {
            throw new RuntimeException('Wallet adjustment requests must be retained; this migration cannot be rolled back.');
        }

        $this->changeTypes(false);
    }

    private function changeTypes(bool $includeAdjustments): void
    {
        $types = ['deposit', 'data', 'airtime', 'electricity', 'water'];
        if ($includeAdjustments) {
            $types = array_merge($types, ['wallet_credit', 'wallet_debit']);
        }

        if (DB::getDriverName() === 'mysql') {
            $values = implode(', ', array_map(fn (string $type): string => "'$type'", $types));
            DB::statement("ALTER TABLE transactions MODIFY type ENUM($values) NOT NULL");

            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            throw new RuntimeException('Unsupported database driver for transaction type migration.');
        }

        $foreignKeysEnabled = (bool) DB::selectOne('PRAGMA foreign_keys')->foreign_keys;
        Schema::disableForeignKeyConstraints();
        if (DB::selectOne('PRAGMA foreign_keys')->foreign_keys) {
            throw new RuntimeException('Transaction type migration requires foreign keys to be disabled outside a transaction.');
        }
        try {
            DB::transaction(function () use ($types): void {
                Schema::create('transactions_new', function (Blueprint $table) use ($types): void {
                    $table->id();
                    $table->unsignedBigInteger('user_id');
                    $table->enum('type', $types);
                    $table->longText('description')->nullable();
                    $table->decimal('amount', 10, 2);
                    $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                    $table->timestamps();
                    $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                });

                DB::table('transactions_new')->insertUsing(
                    ['id', 'user_id', 'type', 'description', 'amount', 'status', 'created_at', 'updated_at'],
                    DB::table('transactions')->select(['id', 'user_id', 'type', 'description', 'amount', 'status', 'created_at', 'updated_at'])
                );
                Schema::drop('transactions');
                Schema::rename('transactions_new', 'transactions');
            });
        } finally {
            if ($foreignKeysEnabled) {
                Schema::enableForeignKeyConstraints();
            }
        }
    }
};
