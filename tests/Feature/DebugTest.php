<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebugTest extends TestCase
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

    public function test_debug_grades_page(): void
    {
        [$teacher, $student] = $this->usersFor('teacher');
        $assignment = Assignment::create([
            'teacher_id' => $teacher->id,
            'title' => 'Test assignment',
            'instructions' => 'Write a detailed lab report.',
            'due_at' => now()->addDays(7),
            'max_score' => 100,
        ]);
        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'content' => 'My lab report content.',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($teacher)
            ->get(route('grades.create', $submission));

        echo PHP_EOL . "=== STATUS: " . $response->getStatusCode() . " ===" . PHP_EOL;
        echo "=== LENGTH: " . strlen($response->getContent()) . " ===" . PHP_EOL;
        echo "=== CONTAINS Test assignment: " . (strpos($response->getContent(), 'Test assignment') !== false ? 'YES' : 'NO') . " ===" . PHP_EOL;
        echo "=== CONTAINS Submit grade: " . (strpos($response->getContent(), 'Submit grade') !== false ? 'YES' : 'NO') . " ===" . PHP_EOL;

        $this->assertTrue(true); // always pass
    }
}
