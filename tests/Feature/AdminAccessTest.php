<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_guest_is_redirected_to_login_form(): void
    {
        foreach (['/admin/polls', '/admin/categories', '/admin/audit', '/admin/tokens'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->get('/admin/login')->assertOk();
    }

    public function test_analyst_gets_403_on_every_mutating_route(): void
    {
        $analyst = $this->analyst();
        $poll = $this->poll('draft');
        $category = $poll->category;
        $link = $this->link($poll);

        $this->actingAs($analyst);
        $this->post('/admin/categories', ['title' => 'Новая категория'])->assertForbidden();
        $this->put("/admin/categories/{$category->id}", ['title' => 'Другое'])->assertForbidden();
        $this->delete("/admin/categories/{$category->id}")->assertForbidden();
        $this->post('/admin/polls', $this->pollPayload())->assertForbidden();
        $this->put("/admin/polls/{$poll->id}", $this->pollPayload())->assertForbidden();
        $this->delete("/admin/polls/{$poll->id}")->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/copy")->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'x'])->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/links/{$link->id}/toggle")->assertForbidden();
        $this->delete("/admin/polls/{$poll->id}/links/{$link->id}")->assertForbidden();
        $this->post('/admin/tokens', ['name' => 'x'])->assertForbidden();
        $this->get('/admin/tokens')->assertForbidden();

        $this->assertDatabaseMissing('categories', ['title' => 'Новая категория']);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'title' => $category->title]);
    }

    public function test_analyst_can_view_polls_stats_and_export(): void
    {
        $this->actingAs($this->analyst());
        $poll = $this->poll();

        $this->get('/admin/polls')->assertOk();
        $this->get('/admin/audit')->assertOk();
        $this->get("/admin/polls/{$poll->id}/stats")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses")->assertOk();
        $this->get("/admin/polls/{$poll->id}/responses/export")->assertOk();
    }

    public function test_login_is_blocked_after_five_failed_attempts_and_success_resets_counter(): void
    {
        $this->admin();
        RateLimiter::clear('login:admin|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->from('/admin/login')->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])
                ->assertSessionHasErrors('login');
        }
        // 6-я попытка с ВЕРНЫМ паролем блокируется и показывает, через сколько секунд повторить.
        $response = $this->from('/admin/login')->post('/admin/login', ['login' => 'admin', 'password' => 'toor']);
        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('с.', session('errors')->first('login'));
        $this->assertGuest();

        RateLimiter::clear('login:admin|127.0.0.1');
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }

    public function test_session_id_is_regenerated_on_login(): void
    {
        $this->admin();
        $this->get('/admin/login');
        $before = session()->getId();

        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_logout_works_only_via_post(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/logout')->assertStatus(405);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
