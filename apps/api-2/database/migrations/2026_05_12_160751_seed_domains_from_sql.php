<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment() === 'testing') {
            return;
        }
        $sql = file_get_contents(database_path('sql/network_2.sql'));

        preg_match('/INSERT INTO `domains`.*?;/s', $sql, $matches);

        if (! empty($matches[0])) {
            DB::unprepared($matches[0]);
        }
    }

    public function down(): void
    {
        DB::table('domains')->whereBetween('id', [1, 450])->delete();
    }
};
