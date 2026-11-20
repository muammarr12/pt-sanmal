<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->after('name');
        });

        $titles = DB::table('titles')->orderBy('id')->get(['id', 'name']);
        $slugCounts = $titles->countBy(fn (object $title): string => Str::slug($title->name, '_'));

        foreach ($titles as $title) {
            $slug = Str::slug($title->name, '_');
            $code = $slugCounts->get($slug) > 1 ? $slug.'_'.$title->id : $slug;

            DB::table('titles')
                ->where('id', $title->id)
                ->update(['code' => $code]);
        }

        Schema::table('titles', function (Blueprint $table) {
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
