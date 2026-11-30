<?php

use App\Models\ClassGrade;
use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function studentExamQuestionSet(int $count = 5): array
{
    return collect(range(1, $count))
        ->map(fn (int $number): array => [
            'question_id' => (string) Str::uuid(),
            'question_number' => $number,
            'topic' => 'Topic '.$number,
            'question' => 'Question '.$number,
            'answer_options' => [
                'A' => 'Wrong A '.$number,
                'B' => 'Correct '.$number,
                'C' => 'Wrong C '.$number,
                'D' => 'Wrong D '.$number,
            ],
            'answer_key' => 'B',
            'key_answers' => 'Correct '.$number,
            'short_explanation' => null,
            'notes' => null,
        ])
        ->all();
}

function studentExamGrade(): ClassGrade
{
    return ClassGrade::create([
        'class_name' => 'Grade One',
        'class_number' => 1,
        'school_category' => 'Elementary',
    ]);
}

function studentExamSubject(ClassGrade $classGrade, int $questionCount = 5, string $name = 'Mathematics'): Subject
{
    return Subject::create([
        'subject_name' => $name,
        'class_grade_id' => $classGrade->id,
        'questions' => studentExamQuestionSet($questionCount),
    ]);
}

function studentExamAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function finishedStudentExamAttempt(
    User $student,
    string $subjectName,
    string $classGradeName,
    int $points,
    int $elapsedSeconds,
): ExamAttempt {
    $finishedAt = now();

    return $student->examAttempts()->create([
        'student_name' => $student->name,
        'class_grade_name' => $classGradeName,
        'subject_name' => $subjectName,
        'questions' => [],
        'answers' => [],
        'started_at' => $finishedAt->copy()->subSeconds($elapsedSeconds),
        'submitted_at' => $finishedAt,
        'elapsed_seconds' => $elapsedSeconds,
        'correct_count' => min(5, intdiv($points, 5)),
        'points_awarded' => $points,
    ]);
}

it('redirects guests from student subjects to login', function () {
    $this->get(route('student.subjects.index'))
        ->assertRedirect(route('login'));
});

it('keeps student pages and grade assignments out of non-admin accounts', function () {
    $student = User::factory()->create();

    $this->actingAs($student)
        ->get(route('admin.students.index'))
        ->assertForbidden();

    $this->actingAs(studentExamAdmin())
        ->get(route('student.subjects.index'))
        ->assertForbidden();
});

it('redirects students to their subject list after signing in', function () {
    $student = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $student->email,
        'password' => 'password',
    ])->assertRedirect(route('student.subjects.index'));
});

it('shows only subjects assigned to the students class grade', function () {
    $classGrade = studentExamGrade();
    $otherGrade = ClassGrade::create([
        'class_name' => 'Grade Two',
        'class_number' => 2,
        'school_category' => 'Elementary',
    ]);
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    studentExamSubject($classGrade, name: 'Mathematics');
    studentExamSubject($otherGrade, name: 'Biology');

    $this->actingAs($student)
        ->get(route('student.subjects.index'))
        ->assertOk()
        ->assertSee('Mathematics')
        ->assertDontSee('Biology');
});

it('does not let students start exams from another class grade', function () {
    $classGrade = studentExamGrade();
    $otherGrade = ClassGrade::create([
        'class_name' => 'Grade Two',
        'class_number' => 2,
        'school_category' => 'Elementary',
    ]);
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($otherGrade);

    $this->actingAs($student)
        ->post(route('student.exams.start', $subject))
        ->assertNotFound();

    $this->assertDatabaseCount('exam_attempts', 0);
});

it('allows admins to assign a class grade to a student', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create();

    $this->actingAs(studentExamAdmin())
        ->put(route('admin.students.update', $student), [
            'class_grade_id' => $classGrade->id,
        ])
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('status', 'Student class grade updated.');

    expect($student->fresh()->class_grade_id)->toBe($classGrade->id);
});

it('prevents deleting a class grade assigned to a student', function () {
    $classGrade = studentExamGrade();
    User::factory()->create(['class_grade_id' => $classGrade->id]);

    $this->actingAs(studentExamAdmin())
        ->deleteJson(route('admin.class-grades.destroy', $classGrade))
        ->assertConflict();

    $this->assertModelExists($classGrade);
});

it('starts an exam with five unique questions and records their exposure', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade, questionCount: 8);

    $this->actingAs($student)
        ->post(route('student.exams.start', $subject))
        ->assertRedirect();

    $attempt = ExamAttempt::query()->firstOrFail();
    $questionIds = array_column($attempt->questions, 'question_id');

    expect(count($attempt->questions))->toBe(5)
        ->and(count(array_unique($questionIds)))->toBe(5)
        ->and($attempt->student_name)->toBe($student->name)
        ->and($attempt->class_grade_name)->toBe('Grade One · Elementary');

    $this->assertDatabaseCount('user_question_exposures', 5);

    $this->get(route('student.exams.show', $attempt))
        ->assertOk()
        ->assertDontSee('answer_key')
        ->assertDontSee('key_answers');
});

it('resumes an unfinished exam instead of selecting another question set', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade, questionCount: 10);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();

    $this->actingAs($student)
        ->post(route('student.exams.start', $subject))
        ->assertRedirect(route('student.exams.show', $attempt));

    $this->assertDatabaseCount('exam_attempts', 1);
    $this->assertDatabaseCount('user_question_exposures', 5);
});

it('keeps cooldowns per student and releases questions after seven days', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);
    $questionId = $subject->questions[0]['question_id'];

    $student->questionExposures()->create([
        'question_id' => $questionId,
        'last_shown_at' => now()->subDay(),
    ]);

    $this->actingAs($student)
        ->get(route('student.subjects.index'))
        ->assertSee('4/5 ready')
        ->assertSee('Not available yet');

    $this->actingAs($otherStudent)
        ->get(route('student.subjects.index'))
        ->assertSee('5/5 ready');

    $this->travelTo(now()->addDays(6));

    $this->actingAs($student)
        ->get(route('student.subjects.index'))
        ->assertSee('5/5 ready');
});

it('does not start an exam when fewer than five questions are eligible', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade, questionCount: 4);

    $this->actingAs($student)
        ->from(route('student.subjects.index'))
        ->post(route('student.exams.start', $subject))
        ->assertRedirect(route('student.subjects.index'))
        ->assertSessionHasErrors('subject');

    $this->assertDatabaseCount('exam_attempts', 0);
    $this->assertDatabaseCount('user_question_exposures', 0);
});

it('does not allow another student to view an exam attempt', function () {
    $classGrade = studentExamGrade();
    $owner = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($owner)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();

    $this->actingAs($otherStudent)
        ->get(route('student.exams.show', $attempt))
        ->assertNotFound();
});

it('awards five points per correct answer without a partial-score bonus', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = [];

    foreach ($attempt->questions as $index => $question) {
        $answers[$question['question_id']] = $index < 3 ? 'B' : 'A';
    }

    $this->travelTo($attempt->started_at->copy()->addMinutes(9));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->correct_count)->toBe(3)
        ->and($attempt->fresh()->points_awarded)->toBe(15)
        ->and($student->fresh()->total_points)->toBe(15);
});

it('awards the perfect-score bonus when submitted before ten minutes', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->travelTo($attempt->started_at->copy()->addMinutes(9)->addSeconds(59));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->points_awarded)->toBe(30)
        ->and($student->fresh()->total_points)->toBe(30);
});

it('does not award the perfect-score bonus at exactly ten minutes', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->travelTo($attempt->started_at->copy()->addMinutes(10));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->points_awarded)->toBe(25)
        ->and($attempt->fresh()->elapsed_seconds)->toBe(600)
        ->and($student->fresh()->total_points)->toBe(25);
});

it('rejects answers for questions outside the attempt', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_map(
        fn (int $_): string => (string) Str::uuid(),
        range(1, 5),
    ), 'A');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertSessionHasErrors('answers');

    expect($attempt->fresh()->submitted_at)->toBeNull();
});

it('returns the saved result when the same attempt is submitted again', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertRedirect(route('student.exams.result', $attempt));
    $savedPoints = $attempt->fresh()->points_awarded;
    $savedTotalPoints = $student->fresh()->total_points;

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt))
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->points_awarded)->toBe($savedPoints);
    expect($student->fresh()->total_points)->toBe($savedTotalPoints);
    $this->assertDatabaseCount('exam_attempts', 1);
});

it('shows account details and the stored student point balance on the profile', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create([
        'name' => 'Profile Student',
        'class_grade_id' => $classGrade->id,
    ]);
    $student->forceFill(['total_points' => 135])->save();

    $this->actingAs($student)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('Profile Student')
        ->assertSee($student->email)
        ->assertSee('Grade One')
        ->assertSee('135')
        ->assertSee(route('profile.show'));
});

it('shows only the signed-in students completed exam history', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['name' => 'History Student', 'class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['name' => 'Other Student', 'class_grade_id' => $classGrade->id]);
    finishedStudentExamAttempt($student, 'Mathematics', 'Grade One · Elementary', 25, 125);
    finishedStudentExamAttempt($otherStudent, 'Science', 'Grade One · Elementary', 15, 95);

    $this->actingAs($student)
        ->get(route('student.history.index'))
        ->assertOk()
        ->assertSee('History Student')
        ->assertSee('Grade One · Elementary')
        ->assertSee('Mathematics')
        ->assertSee('25')
        ->assertSee('02:05')
        ->assertDontSee('Other Student')
        ->assertDontSee('Science');
});

it('allows admins to view all completed exam history snapshots', function () {
    $classGrade = studentExamGrade();
    $firstStudent = User::factory()->create(['name' => 'First Student', 'class_grade_id' => $classGrade->id]);
    $secondStudent = User::factory()->create(['name' => 'Second Student', 'class_grade_id' => $classGrade->id]);
    finishedStudentExamAttempt($firstStudent, 'Mathematics', 'Grade One · Elementary', 30, 580);
    finishedStudentExamAttempt($secondStudent, 'Science', 'Grade One · Elementary', 10, 620);

    $this->actingAs(studentExamAdmin())
        ->get(route('admin.exam-history.index'))
        ->assertOk()
        ->assertSee('First Student')
        ->assertSee('Second Student')
        ->assertSee('Mathematics')
        ->assertSee('Science')
        ->assertSee('09:40');
});

it('shows disabled management links and rejects student access to admin pages', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);

    $this->actingAs($student)
        ->get(route('student.subjects.index'))
        ->assertOk()
        ->assertSee('aria-disabled="true"', false)
        ->assertDontSee(route('admin.class-grades.index'))
        ->assertDontSee(route('admin.subjects.index'));

    $this->get(route('admin.class-grades.index'))->assertForbidden();
    $this->get(route('admin.subjects.index'))->assertForbidden();
    $this->get(route('admin.exam-history.index'))->assertForbidden();
});

it('does not allow admins to open a student history page', function () {
    $this->actingAs(studentExamAdmin())
        ->get(route('student.history.index'))
        ->assertForbidden();
});
