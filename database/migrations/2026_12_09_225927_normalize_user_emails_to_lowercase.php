<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalize stored emails to lowercase + trimmed so lookups (e.g. password
     * reset) match regardless of the casing used at account creation.
     *
     * Fails loudly when two accounts would collide after normalization instead
     * of silently merging or violating the unique index.
     */
    public function up(): void
    {
        $duplicates = DB::table('users')
            ->selectRaw('LOWER(TRIM(email)) as normalized, COUNT(*) as total')
            ->groupByRaw('LOWER(TRIM(email))')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('normalized');

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException(
                'Tidak dapat menormalisasi email: terdapat email duplikat setelah dinormalisasi ('
                .$duplicates->implode(', ')
                .'). Gabungkan atau hapus akun duplikat terlebih dahulu.'
            );
        }

        DB::table('users')
            ->whereRaw('email <> LOWER(TRIM(email))')
            ->update(['email' => DB::raw('LOWER(TRIM(email))')]);
    }

    /**
     * Normalization is one-way; there is nothing to restore.
     */
    public function down(): void
    {
        // Intentionally left blank.
    }
};
