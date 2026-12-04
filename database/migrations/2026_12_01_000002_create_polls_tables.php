<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            // ON DELETE RESTRICT: категорию с опросами (в т.ч. удалёнными мягко) удалить нельзя.
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('status', 16)->default('draft'); // draft | published | closed
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('shuffle_options')->default(false); // вариант D
            $table->softDeletes();
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index('status');
            $table->index('created_at');
            $table->index('deleted_at');
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            // CASCADE: вопросы - часть опроса и живут вместе с ним.
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('type', 16); // single | multiple | scale | text
            $table->string('text');
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('position');
            $table->unsignedTinyInteger('min_choices')->nullable();
            $table->unsignedTinyInteger('max_choices')->nullable();
            $table->unsignedTinyInteger('scale_max')->nullable();
            $table->timestamps();

            $table->index(['poll_id', 'position']);
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->string('text', 128);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->index(['question_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('polls');
    }
};
