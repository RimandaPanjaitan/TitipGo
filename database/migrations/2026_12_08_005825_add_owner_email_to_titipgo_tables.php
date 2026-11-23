<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('jastip_items', function (Blueprint $table) {
            if (!Schema::hasColumn('jastip_items', 'jastiper_email')) {
                $table->string('jastiper_email')->nullable()->index()->after('jastiper_name');
            }
        });

        Schema::table('bank_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('bank_accounts', 'user_email')) {
                $table->string('user_email')->nullable()->index()->after('account_holder');
            }
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            if (!Schema::hasColumn('withdrawals', 'user_email')) {
                $table->string('user_email')->nullable()->index()->after('account_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jastip_items', function (Blueprint $table) {
            $table->dropColumn('jastiper_email');
        });
        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn('user_email');
        });
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropColumn('user_email');
        });
    }
};