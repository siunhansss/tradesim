<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\LessonAttempt;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    private User $trader;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trader = User::factory()->create();
        $this->lesson = Lesson::query()->orderBy('position')->firstOrFail();
    }

    private function submission(?Lesson $lesson = null): array
    {
        $lesson ??= $this->lesson;

        return [
            'quiz_version' => $lesson->quiz_version,
            'answers' => array_map('strval', array_column($lesson->quiz, 'correct')),
        ];
    }

    private function content(): array
    {
        return $this->lesson->only($this->lesson->getFillable());
    }

    public function test_starter_course_is_ready_after_migration_and_all_lessons_can_be_completed(): void
    {
        $lessons = Lesson::query()->where('published', true)->orderBy('position')->get();
        $this->assertCount(18, $lessons);
        $this->assertCount(18, $lessons->pluck('title')->unique());
        $this->actingAs($this->trader)->get('/learn')->assertOk()->assertSee('0/18 bài đã hoàn thành')
            ->assertSee('Bắt đầu học')->assertSeeInOrder($lessons->pluck('title')->all());

        foreach ($lessons as $lesson) {
            $this->assertArrayHasKey($lesson->practice_route, Lesson::PRACTICE_ROUTES);
            $this->assertTrue(Route::has($lesson->practice_route));
            $this->assertNotEmpty($lesson->body);
            $this->assertNotEmpty($lesson->example);
            $this->assertNotEmpty($lesson->exercise);
            $this->assertCount(3, $lesson->quiz);
            $this->assertCount(3, array_unique(array_column($lesson->quiz, 'prompt')));
            foreach ($lesson->quiz as $question) {
                $this->assertCount(3, array_unique($question['choices']));
                $this->assertContains($question['correct'], [0, 1, 2]);
                $this->assertNotEmpty($question['explanation']);
            }

            $this->get("/learn/{$lesson->id}")->assertOk()->assertSee($lesson->objective)
                ->assertSee($lesson->quiz[0]['prompt'])->assertDontSee($lesson->quiz[0]['explanation']);
            $this->post("/learn/{$lesson->id}/quiz", $this->submission($lesson))->assertRedirect(route('learn.show', $lesson).'#quiz');
        }

        $this->assertSame(18, LessonAttempt::query()->where('user_id', $this->trader->id)->where('score', 3)->count());
        $this->get('/learn')->assertOk()->assertSee('18/18 bài đã hoàn thành')->assertSee('Ôn từ bài đầu');
    }

    public function test_upgrade_preserves_completed_lessons_and_admin_edits_and_resumes_at_lesson_nine(): void
    {
        // Mô phỏng tài khoản đã học xong 8 bài trên bản cũ.
        Lesson::query()->where('position', '>', 80)->delete();
        $this->lesson->update(['title' => 'Bài đầu do Admin chỉnh sửa']);
        $this->actingAs($this->trader);
        foreach (Lesson::all() as $lesson) {
            $this->post(route('learn.submit', $lesson), $this->submission($lesson))->assertRedirect();
        }
        $this->get('/learn')->assertSee('8/8 bài đã hoàn thành');

        $migration = require database_path('migrations/2026_12_25_000001_add_practical_lessons.php');
        $migration->up();

        $this->assertDatabaseCount('lessons', 18);
        $this->assertDatabaseCount('lesson_attempts', 8);
        $this->assertSame('Bài đầu do Admin chỉnh sửa', $this->lesson->fresh()->title);
        $ninth = Lesson::query()->where('position', 90)->sole();
        $this->get('/learn')->assertSee('8/18 bài đã hoàn thành')->assertSee('Tiếp tục học')
            ->assertViewHas('next', fn (Lesson $next) => $next->is($ninth));

        $this->post(route('learn.submit', $ninth), $this->submission($ninth))->assertRedirect();
        $this->get('/learn')->assertSee('9/18 bài đã hoàn thành');

        $ninth->update(['title' => 'Bài thực hành đã sửa', 'published' => false]);
        $migration->down();
        $migration->up();
        $this->assertDatabaseCount('lessons', 18);
        $this->assertDatabaseCount('lesson_attempts', 9);
        $this->assertSame('Bài thực hành đã sửa', $ninth->fresh()->title);
        $this->assertFalse($ninth->fresh()->published);
    }

    public function test_server_grades_only_the_signed_in_trader_and_keeps_best_score_on_retry(): void
    {
        $other = User::factory()->create();
        app(WalletService::class)->openWithInitialCapital($this->trader);
        $balance = $this->trader->wallet()->value('balance');
        $url = route('learn.show', $this->lesson);
        $data = $this->submission();
        $data['user_id'] = $other->id;
        $data['score'] = 3;
        $data['answers'][0] = ((int) $data['answers'][0] + 1) % 3;
        $this->actingAs($this->trader)->post($url.'/quiz', $data)->assertRedirect($url.'#quiz');
        $this->assertDatabaseHas('lesson_attempts', ['user_id' => $this->trader->id, 'score' => 2]);
        $this->get($url)->assertOk()->assertSee('Đúng 2/3 câu')->assertSee('Chưa đúng')
            ->assertSee($this->lesson->quiz[0]['explanation'])->assertSee('Bài tiếp theo');
        $this->get($url.'?retry=1')->assertOk()->assertSee('Nộp bài')->assertDontSee($this->lesson->quiz[0]['explanation']);

        $data['answers'][1] = ((int) $data['answers'][1] + 1) % 3;
        $this->post($url.'/quiz', $data)->assertRedirect();
        $this->get($url)->assertSee('Đúng 1/3 câu')->assertSee('Điểm cao nhất 2/3');
        $this->get('/learn')->assertSee('1/18 bài đã hoàn thành')->assertSee('2 lượt làm');
        $this->assertSame($balance, $this->trader->wallet()->value('balance'));
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($other)->get('/learn')->assertSee('0/18 bài đã hoàn thành');
        $this->get($url)->assertDontSee('Kết quả lần gần nhất')->assertDontSee($this->lesson->quiz[0]['explanation']);
    }

    public function test_incomplete_extra_or_invalid_answers_are_rejected(): void
    {
        $url = route('learn.submit', $this->lesson);
        $this->actingAs($this->trader);
        foreach ([[0, 1], [0, 1, 2, 1], [0, 1, 9], [0, 1, [1]], [1 => 0, 2 => 0, 3 => 0]] as $answers) {
            $this->post($url, ['quiz_version' => 1, 'answers' => $answers])->assertSessionHasErrors();
        }
        $this->post($url, ['answers' => [1, 2, 0]])->assertSessionHasErrors('quiz_version');
        $this->assertDatabaseCount('lesson_attempts', 0);
    }

    public function test_only_active_traders_can_submit_and_only_admins_can_edit(): void
    {
        $url = route('learn.submit', $this->lesson);
        $edit = route('admin.lessons.edit', $this->lesson);
        $this->post($url, $this->submission())->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->post($url, $this->submission())->assertForbidden();
        $this->actingAs(User::factory()->locked()->create())->post($url, $this->submission())->assertRedirect(route('login'));
        $this->actingAs($this->trader)->get($edit)->assertForbidden();
        $this->post('/admin/lessons', $this->content())->assertForbidden();
        $this->put(route('admin.lessons.update', $this->lesson), $this->content())->assertForbidden();
        $this->assertDatabaseCount('lesson_attempts', 0);
    }

    public function test_admin_can_create_draft_publish_edit_and_hide_it(): void
    {
        $admin = User::factory()->admin()->create();
        $data = $this->content();
        $data['title'] = 'Bài học thử nghiệm';
        $data['body'] = '<b>Văn bản thuần</b>';
        $data['published'] = '0';
        $data['quiz'][0]['correct'] = '0';
        $this->actingAs($admin)->post('/admin/lessons', $data)->assertRedirect(route('admin.lessons.index'));
        $draft = Lesson::query()->where('title', $data['title'])->sole();
        $this->assertSame(0, $draft->quiz[0]['correct']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'lesson.created', 'user_id' => $admin->id]);
        $this->get(route('admin.lessons.edit', $draft))->assertOk()->assertSee($data['title']);
        $this->actingAs($this->trader)->get('/learn')->assertDontSee($data['title']);
        $this->get("/learn/{$draft->id}")->assertNotFound();
        $this->post("/learn/{$draft->id}/quiz", $this->submission())->assertNotFound();

        $data['published'] = '1';
        $this->actingAs($admin)->put(route('admin.lessons.update', $draft), $data)->assertRedirect();
        $this->assertSame(1, $draft->fresh()->quiz_version);
        $this->actingAs($this->trader)->get("/learn/{$draft->id}")->assertOk()->assertSee($data['body'])
            ->assertDontSee($data['body'], false);
        $data['published'] = '0';
        $this->actingAs($admin)->put(route('admin.lessons.update', $draft), $data)->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'lesson.updated', 'user_id' => $admin->id]);
        $this->actingAs($this->trader)->get("/learn/{$draft->id}")->assertNotFound();
    }

    public function test_editing_a_quiz_invalidates_stale_submissions_and_preserves_prior_attempts(): void
    {
        $url = route('learn.submit', $this->lesson);
        $this->actingAs($this->trader)->post($url, $this->submission())->assertRedirect();
        $data = $this->content();
        $data['quiz'][0]['prompt'] = 'Câu hỏi phiên bản hai?';
        $this->actingAs(User::factory()->admin()->create())->put(route('admin.lessons.update', $this->lesson), $data)
            ->assertRedirect(route('admin.lessons.index'));
        $this->assertSame(2, $this->lesson->fresh()->quiz_version);
        $this->actingAs($this->trader)->post($url, $this->submission())->assertSessionHasErrors('quiz_version');
        $this->get('/learn')->assertSee('0/18 bài đã hoàn thành');
        $this->get(route('learn.show', $this->lesson))->assertSee($data['quiz'][0]['prompt'])->assertDontSee('Kết quả lần gần nhất');
        $this->assertSame(1, LessonAttempt::query()->count());
    }

    public function test_invalid_quiz_and_unlisted_practice_destinations_are_rejected(): void
    {
        $data = $this->content();
        $data['practice_route'] = 'admin.dashboard';
        $data['quiz'][0]['correct'] = 3;
        $data['quiz'][1]['choices'] = ['Thiếu'];
        unset($data['quiz'][2]['explanation']);
        $this->actingAs(User::factory()->admin()->create())->post('/admin/lessons', $data)
            ->assertSessionHasErrors(['practice_route', 'quiz.0.correct', 'quiz.1.choices', 'quiz.2.explanation']);
        $data = $this->content();
        $data['quiz'][1]['choices'] = ['Trùng', 'Trùng', 'Khác'];
        $this->post('/admin/lessons', $data)->assertSessionHasErrors('quiz.1.choices');
        $this->assertDatabaseCount('lessons', 18);
    }

    public function test_no_published_lesson_has_an_empty_state(): void
    {
        Lesson::query()->update(['published' => false]);
        $this->actingAs($this->trader)->get('/learn')->assertOk()->assertSee('Chưa có bài học được công bố.');
    }
}
