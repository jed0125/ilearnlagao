<?php

namespace Tests\Feature;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LessonTest extends TestCase
{
    use RefreshDatabase;

    protected function lessonFor(User $teacher, array $overrides = []): Lesson
    {
        return Lesson::create(array_merge([
            'teacher_id' => $teacher->id,
            'title' => 'Cell structure',
            'subject' => 'Biology',
            'content' => 'All about cells.',
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('lessons.index'))->assertRedirect(route('login'));
    }

    public function test_a_teacher_sees_only_their_own_lessons_on_the_index(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();

        $mine = $this->lessonFor($teacher, ['title' => 'My lesson']);
        $this->lessonFor($other, ['title' => 'Their lesson']);

        $this->actingAs($teacher)
            ->get(route('lessons.index'))
            ->assertOk()
            ->assertSee('My lesson')
            ->assertDontSee('Their lesson')
            ->assertDontSee($mine->title . ' body marker');
    }

    public function test_a_student_sees_every_lesson_on_the_index(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();

        $this->lessonFor($teacherA, ['title' => 'Lesson from A']);
        $this->lessonFor($teacherB, ['title' => 'Lesson from B']);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('lessons.index'))
            ->assertOk()
            ->assertSee('Lesson from A')
            ->assertSee('Lesson from B');
    }

    public function test_a_teacher_sees_their_lessons_on_the_dashboard(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->lessonFor($teacher, ['title' => 'Dashboard lesson']);

        $this->actingAs($teacher)
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard lesson');
    }

    public function test_a_student_dashboard_lists_lesson_authors(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'Mara Villanueva']);
        $this->lessonFor($teacher, ['title' => 'Photosynthesis basics']);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Photosynthesis basics')
            ->assertSee('Mara Villanueva');
    }

    public function test_only_a_teacher_can_open_the_create_form(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('lessons.create'))
            ->assertOk()
            ->assertSee('Post a lesson', false);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('lessons.create'))
            ->assertForbidden();
    }

    public function test_a_teacher_can_post_a_lesson(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->post(route('lessons.store'), [
            'title' => 'Derivatives intro',
            'subject' => 'Calculus',
            'content' => 'Limits and rates of change.',
        ])->assertRedirect(route('lessons.index'));

        $this->assertDatabaseHas('lessons', [
            'teacher_id' => $teacher->id,
            'title' => 'Derivatives intro',
        ]);
    }

    public function test_posting_validates_input(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->post(route('lessons.store'), ['title' => '', 'subject' => '', 'content' => ''])
            ->assertSessionHasErrors(['title', 'subject', 'content']);

        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_a_student_cannot_post_a_lesson(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('lessons.store'), [
                'title' => 'Sneaky', 'subject' => 'None', 'content' => 'Nope',
            ])->assertForbidden();

        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_a_lesson_body_is_visible_on_the_show_page(): void
    {
        $lesson = $this->lessonFor(User::factory()->teacher()->create(), [
            'content' => 'Mitochondria are the powerhouse of the cell.',
        ]);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('lessons.show', $lesson))
            ->assertOk()
            ->assertSee('Mitochondria are the powerhouse of the cell.')
            ->assertSee($lesson->title)
            ->assertSee($lesson->subject);
    }

    public function test_a_teacher_can_edit_and_update_their_own_lesson(): void
    {
        $teacher = User::factory()->teacher()->create();
        $lesson = $this->lessonFor($teacher);

        $this->actingAs($teacher)->get(route('lessons.edit', $lesson))->assertOk();

        $this->actingAs($teacher)->put(route('lessons.update', $lesson), [
            'title' => 'Revised title',
            'subject' => 'Earth Science',
            'content' => 'Revised body.',
        ])->assertRedirect(route('lessons.index'));

        $this->assertDatabaseHas('lessons', [
            'id' => $lesson->id,
            'title' => 'Revised title',
        ]);
    }

    public function test_a_teacher_cannot_edit_another_teachers_lesson(): void
    {
        $lesson = $this->lessonFor(User::factory()->teacher()->create());

        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('lessons.edit', $lesson))
            ->assertForbidden();

        $this->actingAs(User::factory()->teacher()->create())
            ->put(route('lessons.update', $lesson), [
                'title' => 'Hijacked', 'subject' => 'X', 'content' => 'X',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('lessons', ['id' => $lesson->id, 'title' => 'Hijacked']);
    }

    public function test_a_teacher_can_delete_their_own_lesson(): void
    {
        $teacher = User::factory()->teacher()->create();
        $lesson = $this->lessonFor($teacher);

        $this->actingAs($teacher)
            ->delete(route('lessons.destroy', $lesson))
            ->assertRedirect(route('lessons.index'));

        $this->assertDatabaseMissing('lessons', ['id' => $lesson->id]);
    }

    public function test_a_teacher_cannot_delete_another_teachers_lesson(): void
    {
        $lesson = $this->lessonFor(User::factory()->teacher()->create());

        $this->actingAs(User::factory()->teacher()->create())
            ->delete(route('lessons.destroy', $lesson))
            ->assertForbidden();

        $this->assertDatabaseHas('lessons', ['id' => $lesson->id]);
    }

    public function test_a_student_cannot_reach_any_teacher_only_route(): void
    {
        $lesson = $this->lessonFor(User::factory()->teacher()->create());
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('lessons.create'))->assertForbidden();
        $this->actingAs($student)->post(route('lessons.store'), [])->assertForbidden();
        $this->actingAs($student)->get(route('lessons.edit', $lesson))->assertForbidden();
        $this->actingAs($student)->put(route('lessons.update', $lesson), [])->assertForbidden();
        $this->actingAs($student)->delete(route('lessons.destroy', $lesson))->assertForbidden();
    }

    public function test_deleting_a_teacher_cascades_to_their_lessons(): void
    {
        $teacher = User::factory()->teacher()->create();
        $lesson = $this->lessonFor($teacher);

        $teacher->delete();

        $this->assertDatabaseMissing('lessons', ['id' => $lesson->id]);
    }
}
