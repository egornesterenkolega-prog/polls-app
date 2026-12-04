<?php

namespace Tests\Feature;

use App\Models\FormIssue;
use App\Models\PollResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class SurveyTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_every_row_of_the_access_table_returns_its_code(): void
    {
        $this->get('/bcdfghjkl')->assertNotFound();                       // код не существует

        $draft = $this->poll('draft');
        $this->get('/'.$this->link($draft)->code)->assertNotFound();      // черновик

        $deletedLink = $this->link($this->poll());
        $deletedLink->delete();
        $this->get('/'.$deletedLink->code)->assertStatus(410)->assertSee('Опрос больше не доступен');

        $deletedPoll = $this->poll();
        $l = $this->link($deletedPoll);
        $deletedPoll->delete();
        $this->get('/'.$l->code)->assertStatus(410);

        $this->get('/'.$this->link($this->poll(), ['is_active' => false])->code)->assertStatus(403)->assertSee('Ссылка недействительна');
        $this->get('/'.$this->link($this->poll(), ['expires_at' => now()->subHour()])->code)->assertStatus(403)->assertSee('Ссылка недействительна');

        $this->get('/'.$this->link($this->poll('closed'))->code)->assertStatus(403)->assertSee('Опрос не проводится');
        $this->get('/'.$this->link($this->poll('published', ['ends_at' => now()->subDay()]))->code)->assertStatus(403);
        $future = $this->poll('published', ['starts_at' => now()->addDay()]);
        $this->get('/'.$this->link($future)->code)->assertStatus(403)->assertSee('Начало');

        $limited = $this->poll();
        $ll = $this->link($limited, ['max_uses' => 1]);
        $this->response($limited, $ll, [$limited->questions[1]->id => 3]);
        $this->get('/'.$ll->code)->assertStatus(403)->assertSee('Лимит прохождений исчерпан');

        $ok = $this->link($this->poll());
        $this->get('/'.$ok->code)->assertOk()->assertSee('Завершить опрос');
        $this->withCookie('done_'.$ok->id, '1')->get('/'.$ok->code)->assertOk()->assertSee('Вы уже прошли этот опрос');
    }

    public function test_checks_run_in_table_order(): void
    {
        // Ссылка деактивирована И опрос закрыт: сработать должна строка 3, а не 4.
        $link = $this->link($this->poll('closed'), ['is_active' => false]);
        $this->get('/'.$link->code)->assertStatus(403)->assertSee('Ссылка недействительна');
    }

    public function test_successful_submission_saves_answers_and_shows_thanks_once(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;

        $this->get('/'.$link->code);
        $token = FormIssue::firstOrFail()->token;

        $this->post('/'.$link->code, ['form_token' => $token, 'answers' => [$q1->id => $q1->options[1]->id, $q2->id => 4]])
            ->assertRedirect('/'.$link->code)
            ->assertCookie('done_'.$link->id);

        $this->assertSame(1, PollResponse::count());
        $this->assertSame(1, $link->fresh()->opens_count);
        $this->get('/'.$link->code)->assertSee('Спасибо за прохождение опроса');
    }

    public function test_option_or_question_from_another_poll_is_validation_error_not_500(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $foreign = $this->poll();
        [$q1, $q2] = $poll->questions;

        $this->get('/'.$link->code);
        $token = FormIssue::firstOrFail()->token;
        $url = '/'.$link->code;

        $this->from($url)->post($url, ['form_token' => $token, 'answers' => [$q1->id => $foreign->questions[0]->options[0]->id, $q2->id => 3]])
            ->assertSessionHasErrors('answers.'.$q1->id);
        $this->from($url)->post($url, ['form_token' => $token, 'answers' => [$q1->id => $q1->options[0]->id, $q2->id => 3, $foreign->questions[0]->id => 1]])
            ->assertSessionHasErrors('form');
        $this->from($url)->post($url, ['form_token' => $token, 'answers' => [$q1->id => [1, 2], $q2->id => 99]])
            ->assertSessionHasErrors(['answers.'.$q1->id, 'answers.'.$q2->id]);

        $this->assertSame(0, PollResponse::count());
    }

    public function test_required_question_is_validated_on_server_and_answers_are_kept(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $this->get('/'.$link->code);
        $token = FormIssue::firstOrFail()->token;

        $this->from('/'.$link->code)->post('/'.$link->code, ['form_token' => $token, 'answers' => [$poll->questions[1]->id => 5]])
            ->assertSessionHasErrors('answers.'.$poll->questions[0]->id)
            ->assertSessionHasInput('answers.'.$poll->questions[1]->id, 5);
    }

    public function test_link_limit_is_not_exceeded_and_same_browser_cannot_repeat(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll, ['max_uses' => 1]);
        [$q1, $q2] = $poll->questions;
        $answers = [$q1->id => $q1->options[0]->id, $q2->id => 2];

        $this->get('/'.$link->code);
        $first = FormIssue::firstOrFail()->token;
        $second = FormIssue::create(['short_link_id' => $link->id, 'token' => 'second-browser-token', 'issued_at' => now()])->token;

        $this->post('/'.$link->code, ['form_token' => $first, 'answers' => $answers])->assertRedirect();
        $this->post('/'.$link->code, ['form_token' => $second, 'answers' => $answers])->assertStatus(403)->assertSee('Лимит прохождений исчерпан');

        $this->assertSame(1, PollResponse::count());
        $this->withCookie('done_'.$link->id, '1')->get('/'.$link->code)->assertStatus(403); // лимит раньше, чем «уже прошли»
    }

    public function test_resubmitting_same_form_does_not_create_second_record(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;
        $this->get('/'.$link->code);
        $payload = ['form_token' => FormIssue::firstOrFail()->token, 'answers' => [$q1->id => $q1->options[0]->id, $q2->id => 2]];

        $this->post('/'.$link->code, $payload);
        $this->post('/'.$link->code, $payload); // двойной клик / повторная отправка

        $this->assertSame(1, PollResponse::count());
    }

    public function test_fast_submission_is_marked_suspicious_using_server_time(): void
    {
        $poll = $this->poll(); // 2 вопроса -> порог 4 с * 2 = 8 с
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;

        $this->get('/'.$link->code);
        $this->travel(3)->seconds();
        $this->post('/'.$link->code, ['form_token' => FormIssue::firstOrFail()->token, 'answers' => [$q1->id => $q1->options[0]->id, $q2->id => 2]]);

        $this->assertTrue(PollResponse::firstOrFail()->is_suspicious);
        $this->assertSame(3, PollResponse::first()->duration_seconds);
    }

    public function test_more_than_ten_submissions_per_minute_from_one_ip_give_429(): void
    {
        $link = $this->link($this->poll());
        for ($i = 0; $i < 10; $i++) {
            $this->post('/'.$link->code, ['form_token' => 'x'])->assertStatus(302);
        }
        $this->post('/'.$link->code, ['form_token' => 'x'])->assertStatus(429);
    }

    public function test_shuffled_option_order_is_fixed_on_server(): void
    {
        $poll = $this->poll('published', ['shuffle_options' => true]);
        $link = $this->link($poll);

        $this->get('/'.$link->code);
        $issue = FormIssue::firstOrFail();
        $stored = $issue->option_order[$poll->questions[0]->id];
        $this->assertEqualsCanonicalizing($poll->questions[0]->options->pluck('id')->all(), $stored);

        // Перезагрузка с той же cookie - тот же порядок и та же выдача.
        $this->withCookie('issue_'.$link->id, $issue->token)->get('/'.$link->code);
        $this->assertSame(1, FormIssue::count());
    }
}
