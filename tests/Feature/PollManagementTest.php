<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\QuestionOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_new_poll_is_always_a_draft_even_if_status_is_forged(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/polls', $this->pollPayload(['status' => 'published']))->assertSessionHasNoErrors();

        $poll = Poll::firstOrFail();
        $this->assertSame('draft', $poll->status);
        $this->assertCount(2, $poll->questions);
    }

    public function test_poll_creation_is_rolled_back_completely_on_error_at_any_step(): void
    {
        $this->actingAs($this->admin());
        $this->withoutExceptionHandling();

        $created = 0;
        QuestionOption::creating(function () use (&$created) {
            if (++$created === 2) {
                throw new \RuntimeException('Сбой БД на втором варианте');
            }
        });

        try {
            $this->post('/admin/polls', $this->pollPayload());
            $this->fail('Ожидалось исключение');
        } catch (\RuntimeException) {
            // ожидаемо
        }

        $this->assertDatabaseCount('polls', 0);
        $this->assertDatabaseCount('questions', 0);
        $this->assertDatabaseCount('question_options', 0);
    }

    public function test_validation_errors_keep_input_and_point_to_specific_question(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->pollPayload(['questions' => [1 => ['text' => 'ab']]]);

        $this->from('/admin/polls/create')->post('/admin/polls', $payload)
            ->assertSessionHasErrors(['questions.1.text'])
            ->assertSessionHasInput('questions.0.text', 'Любимый цвет?');
        $this->assertDatabaseCount('polls', 0);
    }

    public function test_options_must_be_unique_case_insensitively_and_within_limits(): void
    {
        $this->actingAs($this->admin());

        $dup = $this->pollPayload();
        $dup['questions'][0]['options'] = [['text' => 'Да'], ['text' => ' да ']];
        $this->post('/admin/polls', $dup)->assertSessionHasErrors('questions.0.options.1.text');

        $few = $this->pollPayload();
        $few['questions'][0]['options'] = [['text' => 'Один']];
        $this->post('/admin/polls', $few)->assertSessionHasErrors('questions.0.options');

        $many = $this->pollPayload();
        $many['questions'][0]['options'] = array_map(fn ($i) => ['text' => "В$i"], range(1, 7));
        $this->post('/admin/polls', $many)->assertSessionHasErrors('questions.0.options');
    }

    public function test_cannot_add_question_to_published_poll_by_direct_request(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('published');

        $payload = [
            'title' => $poll->title, 'description' => 'Описание', 'category_id' => $poll->category_id,
            'questions' => $poll->questions->map(fn ($q) => [
                'id' => $q->id, 'text' => $q->text,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
            ])->all(),
        ];
        $payload['questions'][] = ['text' => 'Подложный вопрос', 'type' => 'text'];

        $this->put("/admin/polls/{$poll->id}", $payload)->assertSessionHasErrors();
        $this->assertDatabaseCount('questions', 2);
    }

    public function test_poll_with_responses_allows_only_texts_but_not_type_or_category(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('published');
        $this->response($poll, $this->link($poll), [$poll->questions[0]->id => $poll->questions[0]->options[0]->id, $poll->questions[1]->id => 4]);
        $other = $this->category('Другая');

        $base = [
            'title' => 'Новый заголовок', 'description' => 'Новое описание',
            'questions' => $poll->questions->map(fn ($q) => [
                'id' => $q->id, 'text' => $q->text.' (ред.)',
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text.'!'])->all(),
            ])->all(),
        ];

        $this->put("/admin/polls/{$poll->id}", $base + ['category_id' => $other->id])->assertSessionHasErrors('category_id');

        $forged = $base;
        $forged['questions'][0]['type'] = 'text';
        $this->put("/admin/polls/{$poll->id}", $forged)->assertSessionHasErrors('questions.0.type');

        $this->put("/admin/polls/{$poll->id}", $base)->assertSessionHasNoErrors();
        $this->assertSame('Новый заголовок', $poll->fresh()->title);
        $this->assertSame('Любимый цвет? (ред.)', $poll->questions()->first()->text);
    }

    public function test_status_transitions_and_publish_rules(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('draft');

        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed'])->assertSessionHasErrors('status');
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertSessionHasNoErrors();
        $this->assertSame('published', $poll->fresh()->status);

        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'closed']);
        $this->assertSame('closed', $poll->fresh()->status);

        // Закрытый опрос с прошедшей датой окончания опубликовать нельзя.
        $poll->forceFill(['ends_at' => now()->subDay()])->save();
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertSessionHasErrors('status');

        // Вернуть в черновик нельзя; пустой опрос опубликовать нельзя.
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'draft'])->assertSessionHasErrors('status');
        $empty = $this->poll('draft');
        $empty->questions()->delete();
        $this->post("/admin/polls/{$empty->id}/status", ['status' => 'published'])->assertSessionHasErrors('status');
    }

    public function test_copy_creates_draft_with_numbered_titles_without_links_and_responses(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('published', ['title' => 'Исходный']);
        $link = $this->link($poll);
        $this->response($poll, $link, [$poll->questions[1]->id => 3]);

        $this->post("/admin/polls/{$poll->id}/copy");
        $this->post("/admin/polls/{$poll->id}/copy");
        $this->post("/admin/polls/{$poll->id}/copy");

        $titles = Poll::orderBy('id')->pluck('title')->all();
        $this->assertSame(['Исходный', 'Исходный (копия)', 'Исходный (копия 2)', 'Исходный (копия 3)'], $titles);

        $copy = Poll::where('title', 'Исходный (копия)')->first();
        $this->assertSame('draft', $copy->status);
        $this->assertCount(2, $copy->questions);
        $this->assertCount(3, $copy->questions[0]->options);
        $this->assertSame(0, $copy->shortLinks()->count() + $copy->responses()->count());
    }

    public function test_list_filters_search_pagination_keep_query_string(): void
    {
        $this->actingAs($this->admin());
        $cat = $this->category('Фильтр');
        for ($i = 1; $i <= 12; $i++) {
            $this->poll('published', ['category_id' => $cat->id, 'title' => "Опрос номер $i"]);
        }
        $this->poll('draft', ['title' => 'Другой']);

        $page1 = $this->get('/admin/polls?category_id='.$cat->id.'&status=published&q=номер');
        $page1->assertOk()->assertSee('Опрос номер');
        $this->assertCount(10, $page1->viewData('polls')->items());
        $this->assertStringContainsString('category_id='.$cat->id, $page1->viewData('polls')->nextPageUrl());

        $this->assertCount(2, $this->get('/admin/polls?category_id='.$cat->id.'&status=published&q=номер&page=2')->viewData('polls')->items());
        $this->assertCount(1, $this->get('/admin/polls?q=Другой')->viewData('polls')->items());
    }

    public function test_deleted_poll_is_soft_deleted_and_its_stats_stay_viewable(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('published');

        $this->delete("/admin/polls/{$poll->id}")->assertSessionHas('success');
        $this->assertSoftDeleted('polls', ['id' => $poll->id]);

        $this->get("/admin/polls/{$poll->id}/edit")->assertNotFound();
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get('/admin/polls/trashed')->assertOk()->assertSee($poll->title);
    }
}
