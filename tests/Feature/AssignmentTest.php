<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function assignmentFor(User $teacher, array $overrides = []): Assignment
    {
        return Assignment::create(array_merge([
            'teacher_id' => $teacher->id,
            'title' => 'Lab report on photosynthesis',
            'instructions' => 'Write a detailed lab report.',
            'due_at' => now()->addDays(7),
        ], $overrides));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('assignments.index'))->assertRedirect(route('login'));
    }

    public function test_a_teacher_sees_only_their_own_assignments_on_the_index(): void
    {
        $teacher = User::factory()->teacher()->create();
        $other = User::factory()->teacher()->create();

        $mine = $this->assignmentFor($teacher, ['title' => 'My assignment']);
        $this->assignmentFor($other, ['title' => 'Their assignment']);

        $this->actingAs($teacher)
            ->get(route('assignments.index'))
            ->assertOk()
            ->assertSee('My assignment')
            ->assertDontSee('Their assignment');
    }

    public function test_a_student_sees_every_assignment_on_the_index(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();

        $this->assignmentFor($teacherA, ['title' => 'Assignment from A']);
        $this->assignmentFor($teacherB, ['title' => 'Assignment from B']);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('assignments.index'))
            ->assertOk()
            ->assertSee('Assignment from A')
            ->assertSee('Assignment from B');
    }

    public function test_only_a_teacher_can_open_the_create_form(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('assignments.create'))
            ->assertOk()
            ->assertSee('Create assignment', false);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('assignments.create'))
            ->assertForbidden();
    }

    public function test_a_teacher_can_create_an_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->actingAs($teacher)->post(route('assignments.store'), [
            'title' => 'Derivatives intro',
            'instructions' => 'Limits and rates of change.',
            'due_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('assignments.index'));

        $this->assertDatabaseHas('assignments', [
            'teacher_id' => $teacher->id,
            'title' => 'Derivatives intro',
        ]);
    }

    public function test_creating_an_assignment_validates_input(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
            ->post(route('assignments.store'), ['title' => '', 'instructions' => '', 'due_at' => ''])
            ->assertSessionHasErrors(['title', 'instructions', 'due_at']);

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_a_student_cannot_create_an_assignment(): void
    {
        $this->actingAs(User::factory()->student()->create())
            ->post(route('assignments.store'), [
                'title' => 'Sneaky', 'instructions' => 'None', 'due_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ])->assertForbidden();

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_an_assignment_is_visible_on_the_show_page(): void
    {
        $assignment = $this->assignmentFor(User::factory()->teacher()->create(), [
            'instructions' => 'Mitochondria are the powerhouse of the cell.',
        ]);

        $this->actingAs(User::factory()->student()->create())
            ->get(route('assignments.show', $assignment))
            ->assertOk()
            ->assertSee('Mitochondria are the powerhouse of the cell.')
            ->assertSee($assignment->title);
    }

    public function test_a_teacher_can_edit_and_update_their_own_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $assignment = $this->assignmentFor($teacher);

        $this->actingAs($teacher)->get(route('assignments.edit', $assignment))->assertOk();

        $this->actingAs($teacher)->put(route('assignments.update', $assignment), [
            'title' => 'Revised title',
            'instructions' => 'Revised instructions.',
            'due_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('assignments.index'));

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'title' => 'Revised title',
        ]);
    }

    public function test_a_teacher_cannot_edit_another_teachers_assignment(): void
    {
        $assignment = $this->assignmentFor(User::factory()->teacher()->create());

        $this->actingAs(User::factory()->teacher()->create())
            ->get(route('assignments.edit', $assignment))
            ->assertForbidden();

        $this->actingAs(User::factory()->teacher()->create())
            ->put(route('assignments.update', $assignment), [
                'title' => 'Hijacked', 'instructions' => 'X', 'due_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id, 'title' => 'Hijacked']);
    }

    public function test_a_teacher_can_delete_their_own_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $assignment = $this->assignmentFor($teacher);

        $this->actingAs($teacher)
            ->delete(route('assignments.destroy', $assignment))
            ->assertRedirect(route('assignments.index'));

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);
    }

    public function test_a_teacher_cannot_delete_another_teachers_assignment(): void
    {
        $assignment = $this->assignmentFor(User::factory()->teacher()->create());

        $this->actingAs(User::factory()->teacher()->create())
            ->delete(route('assignments.destroy', $assignment))
            ->assertForbidden();

        $this->assertDatabaseHas('assignments', ['id' => $assignment->id]);
    }

    public function test_a_student_cannot_reach_any_teacher_only_route(): void
    {
        $assignment = $this->assignmentFor(User::factory()->teacher()->create());
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('assignments.create'))->assertForbidden();
        $this->actingAs($student)->post(route('assignments.store'), [])->assertForbidden();
        $this->actingAs($student)->get(route('assignments.edit', $assignment))->assertForbidden();
        $this->actingAs($student)->put(route('assignments.update', $assignment), [])->assertForbidden();
        $this->actingAs($student)->delete(route('assignments.destroy', $assignment))->assertForbidden();
    }

    public function test_deleting_a_teacher_cascades_to_their_assignments(): void
    {
        $teacher = User::factory()->teacher()->create();
        $assignment = $this->assignmentFor($teacher);

        $teacher->delete();

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);
    }

    public function test_a_student_can_submit_text_before_due_date(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'content' => 'My lab report content.',
        ])->assertRedirect(route('assignments.show', $assignment));

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'My lab report content.',
        ]);
    }

    public function test_a_student_can_submit_a_file_before_due_date(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('report.pdf', 100);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'file' => $file,
        ])->assertRedirect(route('assignments.show', $assignment));

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($submission->file_path);
        Storage::disk('local')->assertExists($submission->file_path);
    }

    public function test_a_student_cannot_submit_after_due_date(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher, ['due_at' => now()->subDay()]);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'content' => 'Late submission.',
        ])->assertSessionHasErrors(['due_at']);

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_a_student_can_only_submit_once_per_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'content' => 'First submission.',
        ])->assertRedirect();

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'content' => 'Second submission.',
        ])->assertSessionHasErrors(['submission']);

        $this->assertDatabaseCount('submissions', 1);
    }

    public function test_submission_requires_content_or_file(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [])
            ->assertSessionHasErrors(['content']);

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_a_student_can_view_their_own_submission(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'My submission content.',
            'submitted_at' => now(),
        ]);

        $this->actingAs($student)
            ->get(route('submissions.show', $submission))
            ->assertOk()
            ->assertSee('My submission content.');
    }

    public function test_a_teacher_can_view_submissions_for_their_assignment(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'Student submission.',
            'submitted_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('submissions.show', $submission))
            ->assertOk()
            ->assertSee('Student submission.');
    }

    public function test_other_students_cannot_view_a_submission(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'Private submission.',
            'submitted_at' => now(),
        ]);

        $this->actingAs($otherStudent)
            ->get(route('submissions.show', $submission))
            ->assertForbidden();
    }

    public function test_a_student_can_download_their_own_file(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('report.pdf', 100);
        $path = $file->store('submissions', 'local');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $path,
            'submitted_at' => now(),
        ]);

        $this->actingAs($student)
            ->get(route('submissions.download', $submission))
            ->assertOk();
    }

    public function test_a_teacher_can_download_student_file_for_their_assignment(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('report.pdf', 100);
        $path = $file->store('submissions', 'local');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $path,
            'submitted_at' => now(),
        ]);

        $this->actingAs($teacher)
            ->get(route('submissions.download', $submission))
            ->assertOk();
    }

    public function test_other_students_cannot_download_a_file(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('report.pdf', 100);
        $path = $file->store('submissions', 'local');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $path,
            'submitted_at' => now(),
        ]);

        $this->actingAs($otherStudent)
            ->get(route('submissions.download', $submission))
            ->assertForbidden();
    }

    public function test_file_validation_rejects_invalid_types(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('script.exe', 100);

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'file' => $file,
        ])->assertSessionHasErrors(['file']);

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_file_validation_rejects_files_over_5mb(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('large.pdf', 6000); // 6 MB

        $this->actingAs($student)->post(route('submissions.store', $assignment), [
            'file' => $file,
        ])->assertSessionHasErrors(['file']);

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_another_teacher_cannot_see_submissions_on_someone_elses_assignment(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        
        $assignment = $this->assignmentFor($teacherA);
        Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'Secret submission.',
            'submitted_at' => now(),
        ]);

        // Teacher B tries to view Teacher A's assignment
        $response = $this->actingAs($teacherB)
            ->get(route('assignments.show', $assignment));
        
        // Should get 403 (policy denies view)
        $response->assertForbidden();
    }

    public function test_another_teacher_cannot_open_student_submission(): void
    {
        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        
        $assignment = $this->assignmentFor($teacherA);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'Private submission.',
            'submitted_at' => now(),
        ]);

        // Teacher B tries to view the submission
        $this->actingAs($teacherB)
            ->get(route('submissions.show', $submission))
            ->assertForbidden();
    }

    public function test_another_teacher_cannot_download_student_file(): void
    {
        Storage::fake('local');

        $teacherA = User::factory()->teacher()->create();
        $teacherB = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacherA);
        $file = UploadedFile::fake()->create('report.pdf', 100);
        $path = $file->store('submissions', 'local');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $path,
            'submitted_at' => now(),
        ]);

        // Teacher B tries to download the file
        $this->actingAs($teacherB)
            ->get(route('submissions.download', $submission))
            ->assertForbidden();
    }

    public function test_student_cannot_see_other_students_submissions_on_assignment_page(): void
    {
        $teacher = User::factory()->teacher()->create();
        $studentA = User::factory()->student()->create();
        $studentB = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        
        Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $studentA->id,
            'content' => 'Student A submission.',
            'submitted_at' => now(),
        ]);

        // Student B views the assignment page
        $response = $this->actingAs($studentB)
            ->get(route('assignments.show', $assignment));
        
        // Should see the assignment but NOT Student A's submission
        $response->assertOk()
            ->assertDontSee('Student A submission.');
    }

    public function test_teacher_sees_text_answer_on_submission_page(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => "Line 1\nLine 2\nLine 3",
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));
        
        $response->assertOk()
            ->assertSee('Line 1')
            ->assertSee('Line 2')
            ->assertSee('Line 3');
    }

    public function test_text_only_submission_shows_no_download_button(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'Just text, no file.',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));
        
        $response->assertOk()
            ->assertSee('Just text, no file.')
            ->assertDontSee('Download file');
    }

    public function test_file_only_submission_shows_no_empty_text_section(): void
    {
        Storage::fake('local');

        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $file = UploadedFile::fake()->create('report.pdf', 100);
        $path = $file->store('submissions', 'local');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'file_path' => $path,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));
        
        $response->assertOk()
            ->assertSee('Download file')
            ->assertDontSee('No content or file submitted.');
    }

    public function test_html_in_student_answer_is_escaped_in_submission_page(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $assignment = $this->assignmentFor($teacher);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => '<script>alert("xss")</script><b>bold</b>',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('submissions.show', $submission));
        
        // Should see escaped HTML entities, not raw HTML tags in the content
        $response->assertOk()
            ->assertSee('<script>alert("xss")</script>')
            ->assertSee('<b>bold</b>');
    }
}