<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable()->after('name');
            $table->string('middle_name', 80)->nullable()->after('first_name');
            $table->string('last_name', 80)->nullable()->after('middle_name');
        });

        $this->splitExistingFullNames();
    }

    /**
     * Reverse the migrations. The full name stays in the name column, so no name is lost.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'middle_name', 'last_name']);
        });
    }

    /**
     * Fill the new columns from each account's full name. Accounts whose name has no last name
     * (a single word) are left for the administrator to complete.
     */
    private function splitExistingFullNames(): void
    {
        DB::table('users')->orderBy('id')->each(function (object $account): void {
            $nameParts = User::namePartsFromFullName((string) $account->name);

            if ($nameParts['first'] === '' || $nameParts['last'] === '') {
                return;
            }

            DB::table('users')->where('id', $account->id)->update([
                'first_name' => mb_substr($nameParts['first'], 0, 80),
                'middle_name' => $nameParts['middle'] !== '' ? mb_substr($nameParts['middle'], 0, 80) : null,
                'last_name' => mb_substr($nameParts['last'], 0, 80),
            ]);
        });
    }
};
