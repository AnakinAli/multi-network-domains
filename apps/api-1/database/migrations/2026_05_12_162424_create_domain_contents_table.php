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

            $table->unsignedBigInteger('domain_id')->unique();

            $table->unsignedBigInteger('last_written_by_user_id');

            $table->longText('content');

            $table->timestamps();

            $table->foreign('domain_id')->references('id')->on('domains')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domain_contents');
    }
};
