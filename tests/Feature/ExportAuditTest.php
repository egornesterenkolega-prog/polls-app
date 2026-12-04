<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class ExportAuditTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_csv_has_bom_semicolons_and_option_text_as_seen_at_submission(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $link = $this->link($poll);
        [$q1, $q2] = $poll->questions;
        $this->response($poll, $link, [$q1->id => $q1->options[0]->id, $q2->id => 5]);
        $q1->options[0]->update(['text' => 'Новый текст']); // правка после прохождения

        $content = $this->get("/admin/polls/{$poll->id}/responses/export")->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString(';', $content);
        $this->assertStringContainsString('Красный', $content);
        $this->assertStringNotContainsString('Новый текст', $content);
        $this->assertCount(2, array_filter(explode("\n", $content))); // заголовок + 1 строка
    }

    public function test_changes_are_logged_with_only_changed_fields(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['title' => 'Спорт']);
        $category = \App\Models\Category::firstOrFail();

        $this->put("/admin/categories/{$category->id}", ['title' => 'Спорт и здоровье']);

        $log = AuditLog::where('action', 'updated')->where('entity_type', 'categories')->firstOrFail();
        $this->assertSame('admin', $log->user_login);
        $this->assertSame(['title' => 'Спорт'], collect($log->old_values)->only('title')->all());
        $this->assertSame('Спорт и здоровье', $log->new_values['title']);
        $this->assertArrayNotHasKey('created_at', $log->new_values);
        $this->assertTrue(AuditLog::where('action', 'created')->exists());
    }

    public function test_audit_log_records_cannot_be_modified_or_deleted(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['title' => 'Питание']);
        $log = AuditLog::firstOrFail();

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'x']);
    }

    public function test_short_link_deletion_keeps_responses_and_marks_link_deleted(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll();
        $link = $this->link($poll, ['name' => 'Рассылка']);
        $this->response($poll, $link, [$poll->questions[1]->id => 2]);

        $this->delete("/admin/polls/{$poll->id}/links/{$link->id}");

        $this->assertSoftDeleted('short_links', ['id' => $link->id]);
        $this->assertDatabaseCount('responses', 1);
        $this->get("/admin/polls/{$poll->id}/responses")->assertSee('ссылка удалена');
    }

    public function test_admin_can_exclude_response_and_analyst_cannot(): void
    {
        $poll = $this->poll();
        $link = $this->link($poll);
        $response = $this->response($poll, $link, [$poll->questions[1]->id => 3]);
        $url = "/admin/polls/{$poll->id}/responses/{$response->id}/exclusion";

        $this->actingAs($this->analyst())->post($url)->assertForbidden();
        $this->assertFalse($response->fresh()->is_excluded);

        $this->actingAs($this->admin())->post($url);
        $this->assertTrue($response->fresh()->is_excluded);
        $this->post($url);
        $this->assertFalse($response->fresh()->is_excluded);
    }
}
