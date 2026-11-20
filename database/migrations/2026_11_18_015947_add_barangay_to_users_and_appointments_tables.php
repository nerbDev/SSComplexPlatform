<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The reservation wizard collects the client's barangay in Step 1, but it only ever landed inside
 * appointments.notes as free text ("Reserved by: Name (0917…), Barangay"). The admin dashboard's
 * "per barangay" cards need real columns, so this adds them and fills them from the existing notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('barangay', 100)->nullable()->after('phone_number');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('barangay', 100)->nullable()->after('expected_attendees');
            $table->index('barangay');
        });

        // 1) appointments: pull the barangay out of the old notes text
        DB::table('appointments')->whereNotNull('notes')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                if (preg_match('/Reserved by:.*?\([^)]*\),\s*([^|]+?)\s*(?:\||$)/su', (string) $r->notes, $m)) {
                    $barangay = trim($m[1]);
                    if ($barangay !== '') {
                        DB::table('appointments')->where('id', $r->id)->update(['barangay' => mb_substr($barangay, 0, 100)]);
                    }
                }
            }
        });

        // 2) users: take each client's barangay from their most recent appointment that has one
        DB::statement("
            UPDATE users u
            JOIN (
                SELECT a.user_id, a.barangay
                FROM appointments a
                JOIN (SELECT user_id, MAX(id) AS mid FROM appointments WHERE barangay IS NOT NULL GROUP BY user_id) m ON m.mid = a.id
            ) x ON x.user_id = u.id
            SET u.barangay = x.barangay
            WHERE u.barangay IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['barangay']);
            $table->dropColumn('barangay');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('barangay');
        });
    }
};