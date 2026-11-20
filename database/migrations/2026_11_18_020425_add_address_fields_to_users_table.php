<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Account Settings lets every user keep an address on their profile. The users table only had a phone number,
 * so this adds address / city / province (and barangay, if the dashboard migration hasn't added it yet).
 * All nullable — nobody is forced to fill them in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'barangay')) {
                $table->string('barangay', 100)->nullable()->after('phone_number');
            }

            $table->string('address')->nullable()->after('phone_number');           // house no. / street / purok
            $table->string('city', 100)->nullable()->after('address');                // city or municipality
            $table->string('province', 100)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['address', 'city', 'province']);
        });
    }
};