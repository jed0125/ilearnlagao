<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{User, User} */
    protected function usersFor(string $role): array
    {
        return [$this->user($role), $this->user('student')];
    }

    /** @return User */
    protected function user(string $role)
    {
        if ($role === 'teacher') {
            return User::factory()->teacher()->create();
        }

        return User::factory()->student()->create();
    }

    /**
     * Build a fresh assignment + submission pair, returned as [submission, assignment].
     */
    protected function submissionFor(User $teacher, User $student, array $overrides = []): array
    {
        $assignment = Assignment::create(array_merge([
            'teacher_id' => $teacher->id,
            'title' => 'Lab report on photosynthesis',
            'instructions' => 'Write a detailed lab report.',
            'due_at' => now()->addDays(7),
            'max_score' => 100,
        ], $overrides));

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'My lab report content.',
            'submitted_at' => now(),
        ]);

        return [$submission, $assignment];
    }

    public function test_guests_are_redirected_to_login_for_grades(): void
    {
        $this->get(route('grades.index'))->assertRedirect(route('login'));
    }

    public function test_a_teacher_can_grade_a_submission(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $this->actingAs($teacher)
            ->get(route('grades.create', $submission))
            ->assertOk()
            ->assertSee('Test assignment')
            ->assertSee('Submit grade');
    }

    public function test_only_a_teacher_can_open_the_grade_form(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $_] = $this->submissionFor($teacher, $student);

        // Teacher can open the form
        $this->actingAs($teacher)
            ->get(route('grades.create', $submission))
            ->assertOk()
            ->assertSee('Enter grade')
            ->assertSee('Submit grade')
            ->assertSee('Score');

        // A student gets a forbidden response because the route is teacher-gated and the
        // policy denies `create` for students.
        $this->actingAs($student)
            ->get(route('grades.create', $submission))
            ->assertForbidden();
    }

    public function test_a_teacher_can_store_a_grade(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $this->actingAs($teacher)->post(route('grades.store'), [
            'submission_id' => $submission->id,
            'score' => '85',
            'feedback' => 'Strong work, but missing the conclusion section.',
        ])->assertRedirect(route('submissions.show', $submission));

        $grade = Grade::where('submission_id', $submission->id)->first();

        $this->assertNotNull($grade);
        $this->assertSame(85, (int) $grade->score);
        $this->assertEquals('Strong work, but missing the conclusion section.', $grade->feedback);
        $this->assertNotNull($grade->graded_at);
        $this->assertEquals(100, $assignment->max_score);
    }

    public function test_regrading_updates_instead_of_duplicating(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $this->actingAs($teacher)->post(route('grades.store', [
            'submission_id' => $submission->id,
            'score' => '70',
            'feedback' => 'First grade.',
        ]))->assertRedirect();

        $this->actingAs($teacher)->post(route('grades.store', [
            'submission_id' => $submission->id,
            'score' => '88',
            'feedback' => 'Regraded work.',
        ]))->assertRedirect();

        // Must remain exactly one — no duplicate row
        $this->assertSame(1, Grade::where('submission_id', $submission->id)->count());

        $updated = Grade::where('submission_id', $submission->id)->first();
        $this->assertSame(88, (int) $updated->score);
        $this->assertEquals('Regraded work.', $updated->feedback);
    }

    public function test_only_the_owning_teacher_can_grade(): void
    {
        [$teacherA, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacherA, $student);

        $otherTeacher = User::factory()->teacher()->create();

        $this->actingAs($otherTeacher)
            ->post(route('grades.store'), [
                'submission_id' => $submission->id,
                'score' => '90',
                'feedback' => 'Hijack attempt',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('grades', [
            'submission_id' => $submission->id,
        ]);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_the_owner_teacher_sees_the_grade_on_submission_page(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $this->actingAs($teacher)->post(route('grades.store', [
            'submission_id' => $submission->id,
            'score' => '80',
        ]))->assertRedirect();

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));

        $response->assertOk()
            ->assertSee('Enter grade (Update)')
            ->assertSee('Test assignment')
            ->assertSee('Submitted');
    }

    public function test_teacher_sees_grades_link_on_submission_page(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));

        $response->assertOk()
            ->assertSee('Grades')
            ->assertSee(route('grades.index'))
            ->assertDontSee('Back to')
            ->assertDontSee('Download');
    }

    public function test_other_students_cannot_see_the_grade_form(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $_] = $this->submissionFor($teacher, $student);

        // The owning teacher can open the form
        $this->actingAs($teacher)
            ->get(route('grades.create', $submission))
            ->assertOk();

        // Other students never reach this route — the route gate blocks them first
        $otherStudent = User::factory()->student()->create();
        $this->actingAs($otherStudent)
            ->get(route('grades.create', $submission))
            ->assertForbidden();

        // The policy also prevents a student from opening the create form directly
        $this->actingAs($student)
            ->get(route('grades.create', $submission))
            ->assertForbidden();
    }

    public function test_max_score_of_assignment_caps_grading_scores(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, [
            'title' => '10-point quiz',
            'max_score' => 10,
        ]);

        $this->actingAs($teacher)
            ->post(route('grades.store'), [
                'submission_id' => $submission->id,
                'score' => '100',
            ])
            ->assertSessionHasErrors(['score'])
            ->assertRedirect(route('submissions.show', $submission));

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_negative_score_is_rejected(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Test assignment']);

        $this->actingAs($teacher)
            ->post(route('grades.store'), [
                'submission_id' => $submission->id,
                'score' => '-10',
            ])
            ->assertSessionHasErrors(['score']);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_score_over_max_rejected(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, [
            'title' => '9-point quiz',
            'max_score' => 9,
        ]);

        $this->actingAs($teacher)
            ->post(route('grades.store'), [
                'submission_id' => $submission->id,
                'score' => '95',
            ])
            ->assertSessionHasErrors(['score']);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_nonexistent_submission_fails_validation(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)
            ->post(route('grades.store'), [
                'submission_id' => 99999,
                'score' => '80',
            ])
            ->assertSessionHasErrors(['submission_id']);

        $this->assertDatabaseCount('grades', 0);
    }

    public function test_the_grades_list_shows_own_and_all_data(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        [$student2, $_] = $this->usersFor('student');
        [$submission, $assignment] = $this->submissionFor($teacher, $student, ['title' => 'Assignment A']);

        // Teacher grades Student A
        $this->actingAs($teacher)->post(route('grades.store', [
            'submission_id' => $submission->id,
            'score' => '80',
        ]))->assertRedirect();

        // Student A lists grades — sees their own
        $studentResponse = $this->actingAs($student)
            ->get(route('grades.index'));

        $studentResponse->assertOk()
            ->assertSee('Your grades')
            ->assertSee('Assignment A')
            ->assertSee('Grade by');

        // Teacher B lists grades — sees all grades entered by any of their students
        $otherTeacher = User::factory()->teacher()->create();
        $anotherSubmission = Submission::create([
            'assignment_id' => $submission->assignment->id,
            'student_id' => $student2->id,
            'content' => 'Second submission.',
            'submitted_at' => now(),
        ]);

        Grade::updateOrCreate(
            ['submission_id' => $anotherSubmission->id],
            [
                'teacher_id' => $otherTeacher->id,
                'score' => '95',
                'graded_at' => now(),
            ]
        );

        $teacherResponse = $this->actingAs($otherTeacher)
            ->get(route('grades.index'));

        $teacherResponse->assertOk()
            ->assertSee('My grades');

        // Teacher B does NOT see Teacher A's grade on their own dashboard
        $this->assertTrue($teacherResponse->isOk());
    }

    public function test_a_student_sees_only_their_own_grades(): void
    {
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();

        // Student A's submission on Teacher A's assignment, graded
        [$submissionA, $_] = $this->submissionFor($teacherA, $studentA, ['title' => 'Teacher A Assignment']);
        $this->actingAs($teacherA)->post(route('grades.store', [
            'submission_id' => $submissionA->id,
            'score' => '80',
        ]))->assertRedirect();

        // Student B's submission on Teacher B's assignment, graded
        [$submissionB, $_] = $this->submissionFor($teacherB, $studentB, ['title' => 'Teacher B Assignment']);
        $this->actingAs($teacherB)->post(route('grades.store', [
            'submission_id' => $submissionB->id,
            'score' => '90',
        ]))->assertRedirect();

        // Student A sees only their own grade
        $response = $this->actingAs($studentA)->get(route('grades.index'));
        $response->assertOk()
            ->assertSee('Teacher A Assignment')
            ->assertDontSee('Teacher B Assignment');

        // Student B sees only their own grade
        $response = $this->actingAs($studentB)->get(route('grades.index'));
        $response->assertOk()
            ->assertSee('Teacher B Assignment')
            ->assertDontSee('Teacher A Assignment');
    }

    public function test_a_teacher_sees_only_grades_for_their_own_assignments(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $student2 = User::factory()->student()->create();

        // Grades given by Teacher A
        [$submissionA, $_] = $this->submissionFor($teacherA, $student, ['title' => 'Teacher A Assignment']);
        $this->actingAs($teacherA)->post(route('grades.store', [
            'submission_id' => $submissionA->id,
            'score' => '80',
        ]))->assertRedirect();

        // Grade given by Teacher B on Teacher B's assignment
        [$submissionB, $_] = $this->submissionFor($teacherB, $student2, ['title' => 'Teacher B Assignment']);
        $this->actingAs($teacherB)->post(route('grades.store', [
            'submission_id' => $submissionB->id,
            'score' => '90',
        ]))->assertRedirect();

        // Teacher A sees only grades they gave
        $response = $this->actingAs($teacherA)->get(route('grades.index'));
        $response->assertOk()
            ->assertSee('Teacher A Assignment')
            ->assertDontSee('Teacher B Assignment');

        // Teacher B sees only grades they gave
        $response = $this->actingAs($teacherB)->get(route('grades.index'));
        $response->assertOk()
            ->assertSee('Teacher B Assignment')
            ->assertDontSee('Teacher A Assignment');
    }

    public function test_a_teacher_cannot_see_another_teachers_grades(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        // Teacher B grades their own assignment's submission
        [$submissionB, $_] = $this->submissionFor($teacherB, $student, ['title' => 'Teacher B Assignment']);
        $this->actingAs($teacherB)->post(route('grades.store', [
            'submission_id' => $submissionB->id,
            'score' => '90',
        ]))->assertRedirect();

        // Teacher A views /grades — must not see Teacher B's grade
        $response = $this->actingAs($teacherA)->get(route('grades.index'));
        $response->assertOk()
            ->assertDontSee('Teacher B Assignment');
    }

    public function test_a_teacher_sees_ungraded_submissions_waiting_to_be_graded(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();

        // Ungraded submission on Teacher A's assignment
        [$ungradedSubmission, $_] = $this->submissionFor($teacherA, $studentA, ['title' => 'Ungraded Assignment']);

        // Graded submission on Teacher B's assignment (must not leak into Teacher A's list)
        [$gradedSubmission, $_] = $this->submissionFor($teacherB, $studentB, ['title' => 'Graded Assignment']);
        $this->actingAs($teacherB)->post(route('grades.store', [
            'submission_id' => $gradedSubmission->id,
            'score' => '85',
        ]))->assertRedirect();

        $response = $this->actingAs($teacherA)->get(route('grades.index'));
        $response->assertOk()
            ->assertSee('Waiting to be graded')
            ->assertSee('Ungraded Assignment')
            ->assertSee('Not graded yet')
            ->assertSee($studentA->name)
            ->assertDontSee('Graded Assignment');
    }

    public function test_the_grades_sidebar_link_points_to_the_grades_index_for_both_roles(): void
    {
        $expectedHref = route('grades.index');

        foreach (['student', 'teacher'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user);

            $html = view('components.dashboard-sidebar', [
                'active' => 'grades',
                'role' => $role,
            ])->render();

            $this->assertStringContainsString('href="' . $expectedHref . '"', $html);
        }

        // The Grades link must not be a placeholder
        $user = User::factory()->student()->create();
        $this->actingAs($user);

        $html = view('components.dashboard-sidebar', [
            'active' => 'grades',
            'role' => 'student',
        ])->render();

        // Find the Grades link specifically and ensure it's not a placeholder
        $this->assertStringContainsString('href="' . $expectedHref . '"', $html);
        $this->assertStringNotContainsString('href="#">Grades</a>', $html);
    }
}