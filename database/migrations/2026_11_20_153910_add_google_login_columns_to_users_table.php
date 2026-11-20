<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Google sign-in support.
 *  - google_id:        the stable Google account id, set when someone signs in with (or links) Google.
 *  - password_set_at:  when the user chose a password of their own. Accounts created through Google start with a random
 *                      password nobody knows, so this stays NULL until they set one (Account Settings or Forgot password).
 * Every account that existed before this migration already has a real password, so it is backfilled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id')->nullable()->unique();
            $table->timestamp('password_set_at')->nullable();
        });

        DB::table('users')->whereNull('password_set_at')->update(['password_set_at' => DB::raw('COALESCE(created_at, NOW())')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'password_set_at']);
        });
    }
};