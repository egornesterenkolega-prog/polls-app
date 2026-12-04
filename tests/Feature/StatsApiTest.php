<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Services\StatsService;
use App\Support\Percent;
use App\Support\Plural;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class StatsApiTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    private function token(): string
    {
        [, $plain] = ApiToken::issue($this->admin(), 'test');

        return $plain;
    }

    public function test_largest_remainder_gives_34_33_33_and_sum_is_100(): void
    {
        $this->assertSame([34, 33, 33], array_values(Percent::largestRemainder([1, 1, 1])));
        $this->assertSame(100, array_sum(Percent::largestRemainder([10, 20, 5, 3])));
        $this->assertSame([26, 53, 13, 8], array_values(Percent::largestRemainder([10, 20, 5, 3])));
    }

    public function test_russian_plural_forms(): void
    {
        $this->assertSame('1 ответ', Plural::answers(1));
        $this->assertSame('3 ответа', Plural::answers(3));
        $this->assertSame('5 ответов', Plural::answers(5));
        $this->assertSame('21 ответ', Plural::answers(21));
        $this->assertSame('111 ответов', Plural::answers(111));
    }

    public function test_changing_option_text_keeps_saved_text_but_stats_show_current(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;
        $option = $q1->options[0];
        $response = $this->response($poll, $link, [$q1->id => $option->id, $q2->id => 5]);

        $option->update(['text' => 'Багровый']);

        $this->assertSame('Красный', $response->fresh()->snapshot['questions'][0]['options'][0]['text']);
        $stats = app(StatsService::class)->forPoll($poll);
        $this->assertSame('Багровый', $stats['questions'][0]['options'][0]['text']);
        $this->get("/admin/polls/{$poll->id}/responses/{$response->id}")->assertSee('Красный')->assertDontSee('Багровый');
    }

    public function test_excluded_responses_are_not_counted(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;
        $this->response($poll, $link, [$q1->id => $q1->options[0]->id, $q2->id => 5]);
        $this->response($poll, $link, [$q1->id => $q1->options[0]->id, $q2->id => 1])->forceFill(['is_excluded' => true])->save();

        $stats = app(StatsService::class)->forPoll($poll);
        $this->assertSame(1, $stats['poll']['responses_count']);
        $this->assertSame(5, $stats['questions'][1]['median']);
    }

    public function test_stats_query_count_does_not_depend_on_number_of_questions(): void
    {
        $count = function (int $extra) {
            $poll = $this->poll();
            $link = $this->link($poll);
            for ($i = 0; $i < $extra; $i++) {
                $poll->questions()->create(['type' => 'text', 'text' => "Текст $i", 'is_required' => false, 'position' => 10 + $i]);
            }
            $this->response($poll, $link, [$poll->questions[0]->id => $poll->questions[0]->options[0]->id]);
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(StatsService::class)->forPoll($poll->fresh());

            return count(DB::getQueryLog());
        };

        $this->assertSame($count(0), $count(8));
    }

    public function test_api_requires_valid_token_and_returns_404_for_missing_poll(): void
    {
        $poll = $this->poll();
        $this->getJson("/api/polls/{$poll->id}/stats")->assertStatus(401);
        $this->getJson("/api/polls/{$poll->id}/stats", ['Authorization' => 'Bearer wrong'])->assertStatus(401);

        $plain = $this->token();
        $h = ['Authorization' => "Bearer $plain"];
        $this->getJson('/api/polls/9999/stats', $h)->assertNotFound();

        ApiToken::query()->update(['revoked_at' => now()]);
        $this->getJson("/api/polls/{$poll->id}/stats", $h)->assertStatus(401);
    }

    public function test_api_json_structure_matches_specification(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;
        $this->response($poll, $link, [$q1->id => $q1->options[0]->id, $q2->id => 4]);
        $h = ['Authorization' => 'Bearer '.$this->token()];

        $this->getJson("/api/polls/{$poll->id}/stats", $h)
            ->assertOk()
            ->assertJsonStructure([
                'poll' => ['id', 'title', 'status', 'responses_count'],
                'questions' => [
                    '*' => ['id', 'type', 'text', 'answered'],
                ],
            ])
            ->assertJsonPath('poll.responses_count', 1)
            ->assertJsonPath('questions.0.options.0.count', 1)
            ->assertJsonPath('questions.0.options.0.percent', 100)
            ->assertJsonPath('questions.1.average', 4)
            ->assertJsonPath('questions.1.median', 4)
            ->assertJsonPath('questions.1.distribution.4', 1);
    }

    public function test_api_is_limited_to_60_requests_per_minute_per_token(): void
    {
        $poll = $this->poll();
        $h = ['Authorization' => 'Bearer '.$this->token()];

        for ($i = 0; $i < 60; $i++) {
            $this->getJson("/api/polls/{$poll->id}/stats", $h)->assertOk();
        }
        $this->getJson("/api/polls/{$poll->id}/stats", $h)->assertStatus(429);
    }
}
