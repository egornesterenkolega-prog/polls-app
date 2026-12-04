<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('short_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->restrictOnDelete();
            $table->string('name', 64);
            // Уникальность кода гарантирует БД. Ссылки удаляются мягко,
            // поэтому код удалённой ссылки повторно не выдаётся.
            $table->string('code', 16)->unique();
            $table->unsignedInteger('max_uses')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('opens_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index('poll_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
