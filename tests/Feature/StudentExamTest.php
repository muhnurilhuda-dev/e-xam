<?php

use App\Models\ClassGrade;
use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

function studentExamEvidenceImage(string $name = 'evidence.png'): UploadedFile
{
    return UploadedFile::fake()->image($name, 24, 24);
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
        ->assertDontSee('Biology')
        ->assertSee('Five eligible questions are selected at random.')
        ->assertSee('seven-day question cooldown')
        ->assertSee('@submit.prevent="confirmStart()"', false);
});

it('shows a live running exam hero on the student menu', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade, name: 'Mathematics');

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $this->get(route('student.exams.show', $attempt))->assertOk();

    $this->get(route('student.subjects.index'))
        ->assertOk()
        ->assertSee('Your exam is still running')
        ->assertSee('Mathematics')
        ->assertSee('Grade One · Elementary')
        ->assertSee('Time elapsed')
        ->assertSee('Return to exam')
        ->assertSee(route('student.exams.show', $attempt), false)
        ->assertSee('elapsedLabel', false);
});

it('starts the stopwatch only when the exam page is first opened', function () {
    $this->travelTo(now());
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $attemptCreatedAt = $attempt->started_at->copy();

    expect($attempt->timer_started_at)->toBeNull();

    $this->travelTo($attemptCreatedAt->copy()->addSeconds(30));
    $pageOpenedAt = now();

    $this->get(route('student.subjects.index'))
        ->assertOk()
        ->assertSee('Timer starts on open')
        ->assertSee('Ready to open');

    $this->get(route('student.exams.show', $attempt))
        ->assertOk()
        ->assertSee('startedAt: Date.parse', false);

    $timerStartedAt = $attempt->fresh()->timer_started_at;

    expect($timerStartedAt->equalTo($pageOpenedAt))->toBeTrue();

    $this->travelTo($pageOpenedAt->copy()->addMinutes(2));
    $this->get(route('student.exams.show', $attempt))->assertOk();

    expect($attempt->fresh()->timer_started_at->equalTo($timerStartedAt))->toBeTrue();
});

it('does not allow submission before the exam page starts the stopwatch', function () {
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertSessionHasErrors([
            'exam' => 'Open the exam page before submitting so the stopwatch can start.',
        ]);

    expect($attempt->fresh()->submitted_at)->toBeNull()
        ->and($attempt->fresh()->timer_started_at)->toBeNull()
        ->and($student->fresh()->total_points)->toBe(0)
        ->and(Storage::disk('supabase')->allFiles('exam-evidence/'.$attempt->id))->toBe([]);
});

it('places the evidence picker under question navigation with removable image previews', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $response = $this->get(route('student.exams.show', $attempt));
    $html = $response->getContent();
    $questionNavigationPosition = strpos($html, 'aria-label="Question navigation"');
    $evidencePickerPosition = strpos($html, 'Choose images');

    $response->assertOk()
        ->assertSee('multiple', false)
        ->assertSee('removeEvidenceFile(image.id)', false)
        ->assertSee('openImagePreview(image, $el)', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('Evidence preview');

    expect($evidencePickerPosition)->toBeGreaterThan($questionNavigationPosition);
});

it('locks sidebar navigation and account controls while an exam is in progress', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $response = $this->get(route('student.exams.show', $attempt));
    $html = $response->getContent();

    $response->assertOk()
        ->assertSee('Exam in progress')
        ->assertSee('Navigation is locked while you complete this exam.', false)
        ->assertSee('backdrop-blur-md', false)
        ->assertSee('aria-label="Main navigation" inert', false)
        ->assertSee('disabled aria-disabled="true"', false)
        ->assertSee('title="Sign out is unavailable while an exam is in progress."', false)
        ->assertSee('examInProgress: true', false);

    expect(substr_count($html, 'href="'.route('profile.show').'"'))->toBe(1);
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
        ->assertSee('Question navigation')
        ->assertSee('Submit exam')
        ->assertSee('Review your answers')
        ->assertSee('@submit.prevent="confirmSubmit()"', false)
        ->assertSee('@click.prevent="confirmLeave($el.href)"', false)
        ->assertSee('The exam keeps running even if you go back or sign out.')
        ->assertSee('Leave running')
        ->assertSee('window.history.go(-2)', false)
        ->assertSee('currentIndex === 0', false)
        ->assertSee('answers['.$questionIds[0].']', false)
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

it('autosaves partial answers and restores them when reopening an exam', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $questionId = $attempt->questions[0]['question_id'];

    $this->putJson(route('student.exams.answers.save', $attempt), [
        'question_id' => $questionId,
        'answer' => 'B',
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Answer saved.');

    expect($attempt->fresh()->answers)->toBe([$questionId => 'B'])
        ->and($attempt->fresh()->evidence)->toBeNull();

    $this->get(route('student.exams.show', $attempt))
        ->assertOk()
        ->assertViewHas('answers', [$questionId => 'B'])
        ->assertSee('role="status" aria-live="polite"', false)
        ->assertSee('draftSaveLabel', false);
});

it('rejects draft answers outside the attempt questions or available options', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $questionId = $attempt->questions[0]['question_id'];

    $this->putJson(route('student.exams.answers.save', $attempt), [
        'question_id' => 'not-in-this-attempt',
        'answer' => 'B',
    ])->assertUnprocessable()->assertJsonValidationErrors('answer');

    $this->putJson(route('student.exams.answers.save', $attempt), [
        'question_id' => $questionId,
        'answer' => 'E',
    ])->assertUnprocessable()->assertJsonValidationErrors('answer');

    expect($attempt->fresh()->answers)->toBeNull();
});

it('restricts draft answer saves to the owner and open attempts', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $questionId = $attempt->questions[0]['question_id'];
    $payload = ['question_id' => $questionId, 'answer' => 'B'];

    $this->actingAs($otherStudent)
        ->putJson(route('student.exams.answers.save', $attempt), $payload)
        ->assertNotFound();

    $attempt->update(['submitted_at' => now()]);

    $this->actingAs($student)
        ->putJson(route('student.exams.answers.save', $attempt), $payload)
        ->assertConflict();

    expect($attempt->fresh()->answers)->toBeNull();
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

it('requires evidence images before an exam can be submitted', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), ['answers' => $answers])
        ->assertSessionHasErrors([
            'evidence' => 'Upload at least one evidence image before submitting your exam.',
        ]);

    expect($attempt->fresh()->submitted_at)->toBeNull()
        ->and($attempt->fresh()->evidence)->toBeNull()
        ->and($student->fresh()->total_points)->toBe(0);
});

it('rejects unsupported, oversized, and excessive evidence uploads', function () {
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');
    $tooManyImages = array_map(
        fn (int $index): UploadedFile => studentExamEvidenceImage('evidence-'.$index.'.png'),
        range(1, 6),
    );

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => $tooManyImages,
        ])
        ->assertSessionHasErrors('evidence');

    $this->post(route('student.exams.submit', $attempt), [
        'answers' => $answers,
        'evidence' => [UploadedFile::fake()->createWithContent('notes.txt', 'not an image')],
    ])->assertSessionHasErrors('evidence.0');

    $png = studentExamEvidenceImage();
    $pngContents = file_get_contents($png->getRealPath());
    $oversizedImage = UploadedFile::fake()->createWithContent(
        'oversized.png',
        $pngContents.str_repeat('0', 5 * 1024 * 1024),
    );

    $this->post(route('student.exams.submit', $attempt), [
        'answers' => $answers,
        'evidence' => [$oversizedImage],
    ])->assertSessionHasErrors('evidence.0');

    expect($attempt->fresh()->submitted_at)->toBeNull()
        ->and($attempt->fresh()->evidence)->toBeNull()
        ->and(Storage::disk('supabase')->allFiles('exam-evidence/'.$attempt->id))->toBe([]);
});

it('stores multiple original evidence images and displays them to the owner and admins', function () {
    $publicUrl = 'https://example.supabase.co/storage/v1/object/public/evidence';
    Storage::fake('supabase', ['url' => $publicUrl]);
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');
    $this->get(route('student.exams.show', $attempt))->assertOk();
    $evidence = [
        studentExamEvidenceImage('work-one.png'),
        studentExamEvidenceImage('work-two.jpg'),
    ];
    $originalContents = array_map(
        fn (UploadedFile $file): string => file_get_contents($file->getRealPath()),
        $evidence,
    );

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => $evidence,
        ])
        ->assertRedirect(route('student.exams.result', $attempt));

    $savedEvidence = $attempt->fresh()->evidence;
    expect($savedEvidence)->toHaveCount(2);

    $evidenceUrls = [];

    foreach ($savedEvidence as $index => $path) {
        expect(Storage::disk('supabase')->exists($path))->toBeTrue()
            ->and(Storage::disk('supabase')->get($path))->toBe($originalContents[$index]);
        $evidenceUrls[] = Storage::disk('supabase')->url($path);
    }

    $this->actingAs($student)
        ->get(route('student.history.show', $attempt))
        ->assertOk()
        ->assertSee('Submitted evidence')
        ->assertSee($evidenceUrls[0])
        ->assertSee($evidenceUrls[1]);

    $this->actingAs($otherStudent)
        ->get(route('student.history.show', $attempt))
        ->assertNotFound();

    $this->actingAs(studentExamAdmin())
        ->get(route('admin.exam-history.show', $attempt))
        ->assertOk()
        ->assertSee('Submitted evidence')
        ->assertSee($evidenceUrls[0])
        ->assertSee($evidenceUrls[1]);
});

it('awards five points per correct answer without a partial-score bonus', function () {
    $this->travelTo(now());
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = [];

    foreach ($attempt->questions as $index => $question) {
        $answers[$question['question_id']] = $index < 3 ? 'B' : 'A';
    }

    $this->get(route('student.exams.show', $attempt))->assertOk();
    $this->travelTo($attempt->fresh()->timer_started_at->copy()->addMinutes(59));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->correct_count)->toBe(3)
        ->and($attempt->fresh()->points_awarded)->toBe(15)
        ->and($student->fresh()->total_points)->toBe(15);
});

it('awards the perfect-score bonus when submitted before 60 minutes', function () {
    $this->travelTo(now());
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->get(route('student.exams.show', $attempt))->assertOk();
    $this->travelTo($attempt->fresh()->timer_started_at->copy()->addMinutes(59)->addSeconds(59));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->points_awarded)->toBe(30)
        ->and($student->fresh()->total_points)->toBe(30);
});

it('does not award the perfect-score bonus at exactly 60 minutes', function () {
    $this->travelTo(now());
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->get(route('student.exams.show', $attempt))->assertOk();
    $this->travelTo($attempt->fresh()->timer_started_at->copy()->addMinutes(60));
    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->points_awarded)->toBe(25)
        ->and($attempt->fresh()->elapsed_seconds)->toBe(3600)
        ->and($student->fresh()->total_points)->toBe(25);
});

it('accepts Option E in student exams and displays it in exam review', function () {
    $this->travelTo(now());
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $questions = array_map(static function (array $question): array {
        $question['answer_options']['E'] = 'Correct E '.$question['question_number'];
        $question['answer_key'] = 'E';
        $question['key_answers'] = $question['answer_options']['E'];

        return $question;
    }, studentExamQuestionSet());
    $subject = studentExamSubject($classGrade);
    $subject->update(['questions' => $questions]);

    $this->actingAs($student)
        ->post(route('student.exams.start', $subject))
        ->assertRedirect();

    $attempt = ExamAttempt::query()->firstOrFail();
    $this->get(route('student.exams.show', $attempt))
        ->assertOk()
        ->assertSee('value="E"', false);

    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'E');
    $this->travelTo($attempt->timer_started_at->copy()->addMinute());

    $this->post(route('student.exams.submit', $attempt), [
        'answers' => $answers,
        'evidence' => [studentExamEvidenceImage()],
    ])
        ->assertRedirect(route('student.exams.result', $attempt));

    expect($attempt->fresh()->correct_count)->toBe(5)
        ->and($attempt->fresh()->points_awarded)->toBe(30)
        ->and($student->fresh()->total_points)->toBe(30);

    $this->get(route('student.history.show', $attempt))
        ->assertOk()
        ->assertSee('Correct E')
        ->assertSee('Correct answer');
});

it('rejects answers for questions outside the attempt', function () {
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $this->get(route('student.exams.show', $attempt))->assertOk();
    $answers = array_fill_keys(array_map(
        fn (int $_): string => (string) Str::uuid(),
        range(1, 5),
    ), 'A');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertSessionHasErrors('answers');

    expect($attempt->fresh()->submitted_at)->toBeNull()
        ->and($attempt->fresh()->evidence)->toBeNull()
        ->and(Storage::disk('supabase')->allFiles('exam-evidence/'.$attempt->id))->toBe([]);
});

it('returns the saved result when the same attempt is submitted again', function () {
    $this->travelTo(now());
    Storage::fake('supabase');
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $this->get(route('student.exams.show', $attempt))->assertOk();
    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'B');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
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
    $attempt = finishedStudentExamAttempt($student, 'Mathematics', 'Grade One · Elementary', 25, 125);
    finishedStudentExamAttempt($otherStudent, 'Science', 'Grade One · Elementary', 15, 95);

    $this->actingAs($student)
        ->get(route('student.history.index'))
        ->assertOk()
        ->assertSee('History Student')
        ->assertSee('Grade One · Elementary')
        ->assertSee('Mathematics')
        ->assertSee('25')
        ->assertSee('02:05')
        ->assertSee(route('student.history.show', $attempt), false)
        ->assertDontSee('Other Student')
        ->assertDontSee('Science');
});

it('shows answer choices and explanations on a completed exam review', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $questions = studentExamQuestionSet();

    foreach ($questions as $index => $question) {
        $questions[$index]['short_explanation'] = 'Study explanation for question '.($index + 1).'.';
        $questions[$index]['notes'] = 'Study note for question '.($index + 1).'.';
    }
    $subject = studentExamSubject($classGrade);
    $questions[0]['image_path'] = "questions/{$subject->id}/review-image.png";
    $subject->update(['questions' => $questions]);
    $publicUrl = 'https://example.supabase.co/storage/v1/object/public/question-images';
    Storage::fake('supabase', ['url' => $publicUrl]);

    $this->actingAs($student)->post(route('student.exams.start', $subject));
    $attempt = ExamAttempt::query()->firstOrFail();
    $snapshot = $attempt->questions[0];
    $sourceQuestion = collect($questions)->firstWhere('question_id', $snapshot['question_id']);

    expect($snapshot['key_answers'])->toBe($sourceQuestion['key_answers'])
        ->and($snapshot['short_explanation'])->toBe($sourceQuestion['short_explanation'])
        ->and($snapshot['notes'])->toBe($sourceQuestion['notes']);

    $this->get(route('student.exams.show', $attempt))
        ->assertOk()
        ->assertSee($publicUrl.'/questions/'.$subject->id.'/review-image.png')
        ->assertSee('aria-label="Preview question image"', false)
        ->assertSee("'Question preview'", false)
        ->assertDontSee('Study explanation for question 1.')
        ->assertDontSee('Study note for question 1.');

    $answers = array_fill_keys(array_column($attempt->questions, 'question_id'), 'A');

    $this->actingAs($student)
        ->post(route('student.exams.submit', $attempt), [
            'answers' => $answers,
            'evidence' => [studentExamEvidenceImage()],
        ])
        ->assertRedirect(route('student.exams.result', $attempt));

    $this->get(route('student.history.show', $attempt))
        ->assertOk()
        ->assertViewIs('exam-history.show')
        ->assertSee('Your answer')
        ->assertSee('Correct answer')
        ->assertSee('Incorrect')
        ->assertSee('Wrong A 1')
        ->assertSee('Correct 1')
        ->assertSee('Study explanation for question 1.')
        ->assertSee('Study note for question 1.')
        ->assertSee('aria-label="Question navigation"', false)
        ->assertSee('Review question 1')
        ->assertSee('Preview image for question 1')
        ->assertSee('role="dialog"', false)
        ->assertSee('Close image preview')
        ->assertSee($publicUrl.'/questions/'.$subject->id.'/review-image.png');
});

it('recovers legacy explanations only while the matching question remains', function () {
    $classGrade = studentExamGrade();
    $student = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $questions = studentExamQuestionSet();

    foreach ($questions as $index => $question) {
        $questions[$index]['short_explanation'] = 'Legacy explanation '.($index + 1).'.';
        $questions[$index]['notes'] = 'Legacy note '.($index + 1).'.';
    }

    $subject = studentExamSubject($classGrade);
    $subject->update(['questions' => $questions]);
    $legacyQuestions = array_map(
        static fn (array $question): array => [
            'question_id' => $question['question_id'],
            'question_number' => $question['question_number'],
            'topic' => $question['topic'],
            'question' => $question['question'],
            'answer_options' => $question['answer_options'],
            'answer_key' => $question['answer_key'],
            'image_path' => null,
        ],
        $questions,
    );
    $attempt = finishedStudentExamAttempt($student, 'Mathematics', 'Grade One · Elementary', 25, 125);
    $attempt->update([
        'subject_id' => $subject->id,
        'questions' => $legacyQuestions,
        'answers' => array_fill_keys(array_column($legacyQuestions, 'question_id'), 'B'),
    ]);

    $this->actingAs($student)
        ->get(route('student.history.show', $attempt))
        ->assertOk()
        ->assertSee('Legacy explanation 1.')
        ->assertSee('Legacy note 1.');

    $subject->update(['questions' => studentExamQuestionSet()]);

    $this->get(route('student.history.show', $attempt))
        ->assertOk()
        ->assertSee('Explanation is unavailable for this history entry.');
});

it('limits exam review to the owner and completed attempts while allowing admins', function () {
    $classGrade = studentExamGrade();
    $owner = User::factory()->create(['name' => 'Review Owner', 'class_grade_id' => $classGrade->id]);
    $otherStudent = User::factory()->create(['class_grade_id' => $classGrade->id]);
    $subject = studentExamSubject($classGrade);
    $attempt = finishedStudentExamAttempt($owner, 'Mathematics', 'Grade One · Elementary', 25, 140);
    $attemptQuestions = $subject->questions;
    $attempt->update([
        'subject_id' => $subject->id,
        'questions' => $attemptQuestions,
        'answers' => array_fill_keys(array_column($attemptQuestions, 'question_id'), 'B'),
    ]);

    $this->actingAs($otherStudent)
        ->get(route('student.history.show', $attempt))
        ->assertNotFound();

    $admin = studentExamAdmin();

    $this->actingAs($admin)
        ->get(route('admin.exam-history.show', $attempt))
        ->assertOk()
        ->assertSee('Review Owner');

    $this->get(route('student.history.show', $attempt))->assertForbidden();

    $this->actingAs($owner)->post(route('student.exams.start', $subject));
    $unfinishedAttempt = ExamAttempt::query()
        ->where('user_id', $owner->id)
        ->whereNull('submitted_at')
        ->firstOrFail();

    $this->get(route('student.history.show', $unfinishedAttempt))->assertNotFound();

    $this->actingAs($admin)
        ->get(route('admin.exam-history.show', $unfinishedAttempt))
        ->assertNotFound();
});

it('allows admins to view all completed exam history snapshots', function () {
    $classGrade = studentExamGrade();
    $firstStudent = User::factory()->create(['name' => 'First Student', 'class_grade_id' => $classGrade->id]);
    $secondStudent = User::factory()->create(['name' => 'Second Student', 'class_grade_id' => $classGrade->id]);
    $firstAttempt = finishedStudentExamAttempt($firstStudent, 'Mathematics', 'Grade One · Elementary', 30, 580);
    finishedStudentExamAttempt($secondStudent, 'Science', 'Grade One · Elementary', 10, 620);

    $this->actingAs(studentExamAdmin())
        ->get(route('admin.exam-history.index'))
        ->assertOk()
        ->assertSee('First Student')
        ->assertSee('Second Student')
        ->assertSee('Mathematics')
        ->assertSee('Science')
        ->assertSee(route('admin.exam-history.show', $firstAttempt), false)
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
