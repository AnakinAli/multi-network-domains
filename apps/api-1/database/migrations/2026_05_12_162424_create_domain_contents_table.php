<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_contents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('domain_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('created_by_main_user_id');
            $table->unsignedBigInteger('updated_by_main_user_id')->nullable();

            $table->longText('content');

            $table->timestamps();

            $table->unique([
                'domain_id',
                'created_by_main_user_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_contents');
    }
};
