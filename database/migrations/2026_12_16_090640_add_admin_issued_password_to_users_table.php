<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Keeps an encrypted copy of the password an admin last set for the account, so Account
     * Management can show it. Accounts whose password was set before this column existed have
     * no copy until an admin resets their password.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('admin_issued_password')->nullable()->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin_issued_password');
        });
    }
};
