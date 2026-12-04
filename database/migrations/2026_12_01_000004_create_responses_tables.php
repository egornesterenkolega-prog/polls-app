<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Одноразовые выдачи формы: токен, момент выдачи (серверный) и порядок вариантов.
        Schema::create('form_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('short_link_id')->constrained('short_links')->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamp('issued_at');
            $table->timestamp('used_at')->nullable();
            $table->json('option_order')->nullable();
        });

        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->restrictOnDelete();
            // Удаление ссылки не должно удалять ответы -> SET NULL (+ снимок названия/кода).
            $table->foreignId('short_link_id')->nullable()->constrained('short_links')->nullOnDelete();
            $table->string('link_name', 64);
            $table->string('link_code', 16);
            // Один выданный токен формы -> максимум одно прохождение.
            $table->foreignId('form_issue_id')->nullable()->unique()->constrained('form_issues')->nullOnDelete();
            $table->string('ip', 45);
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('submitted_at');
            $table->unsignedInteger('duration_seconds');
            $table->boolean('is_suspicious')->default(false);
            $table->boolean('is_excluded')->default(false);
            // Снимок формы на момент прохождения: тексты вопросов и вариантов в показанном порядке.
            $table->json('snapshot');

            $table->index(['poll_id', 'submitted_at']);
            $table->index(['poll_id', 'is_excluded']);
            $table->index(['poll_id', 'is_suspicious']);
            $table->index('short_link_id');
        });

        Schema::create('response_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('responses')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('questions')->restrictOnDelete();
            $table->unsignedTinyInteger('value_number')->nullable(); // scale
            $table->text('value_text')->nullable(); // text

            $table->unique(['response_id', 'question_id']);
            $table->index('question_id');
        });

        Schema::create('response_answer_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_answer_id')->constrained('response_answers')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('question_options')->restrictOnDelete();

            $table->unique(['response_answer_id', 'option_id']);
            $table->index('option_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_answer_options');
        Schema::dropIfExists('response_answers');
        Schema::dropIfExists('responses');
        Schema::dropIfExists('form_issues');
    }
};
