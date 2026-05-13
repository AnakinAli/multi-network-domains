<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasColumn('domain_contents', 'created_by_main_user_id')
            && ! Schema::hasColumn('domain_contents', 'last_written_by_user_id')
        ) {
            Schema::table('domain_contents', function (Blueprint $table): void {
                $table->renameColumn('created_by_main_user_id', 'last_written_by_user_id');
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasColumn('domain_contents', 'last_written_by_user_id')
            && ! Schema::hasColumn('domain_contents', 'created_by_main_user_id')
        ) {
            Schema::table('domain_contents', function (Blueprint $table): void {
                $table->renameColumn('last_written_by_user_id', 'created_by_main_user_id');
            });
        }
    }
};
