<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesPolls;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_titles_are_unique_ignoring_case_and_edge_spaces(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['title' => 'Спорт'])->assertSessionHasNoErrors();

        $this->post('/admin/categories', ['title' => '  спорт  '])->assertSessionHasErrors('title');
        $this->post('/admin/categories', ['title' => 'СПОРТ'])->assertSessionHasErrors('title');
        $this->post('/admin/categories', ['title' => 'ab'])->assertSessionHasErrors('title');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_category_with_polls_including_soft_deleted_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->poll('draft');
        $category = $poll->category;
        $poll->delete(); // мягкое удаление

        $this->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 опрос'));

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_database_foreign_key_restricts_category_deletion(): void
    {
        $poll = $this->poll('draft');

        $this->expectException(\Illuminate\Database\QueryException::class);
        // Минуем приложение: ограничение ON DELETE RESTRICT действует на уровне БД.
        \DB::table('categories')->where('id', $poll->category_id)->delete();
    }

    public function test_empty_category_can_be_deleted_and_list_shows_poll_counts_without_n_plus_one(): void
    {
        $this->actingAs($this->admin());
        $empty = $this->category('Пустая');
        for ($i = 0; $i < 4; $i++) {
            $this->poll('draft');
        }

        \DB::enableQueryLog();
        $this->get('/admin/categories')->assertOk();
        $selects = collect(\DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'from `categories`') || str_contains($q['query'], 'from "categories"'))->count();
        $this->assertSame(1, $selects);

        $this->delete("/admin/categories/{$empty->id}")->assertSessionHas('success');
        $this->assertNull(Category::find($empty->id));
    }
}
