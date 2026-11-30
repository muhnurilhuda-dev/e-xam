<?php

use App\Models\ClassGrade;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

function createAdminUser(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function subjectQuestionPayload(?string $questionId = null, string $keyAnswer = '2'): array
{
    $answerOptions = [
        'A' => '1',
        'B' => '2',
        'C' => '3',
        'D' => '4',
    ];

    return [
        'question_id' => $questionId,
        'question_number' => 1,
        'topic' => 'Arithmetic',
        'question' => 'What is one plus one?',
        'answer_options' => $answerOptions,
        'answer_key' => array_search($keyAnswer, $answerOptions, true) ?: 'A',
        'key_answers' => $keyAnswer,
        'short_explanation' => 'Add one and one.',
        'notes' => null,
    ];
}

function questionImageBytes(): string
{
    return base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2cAAAAASUVORK5CYII=',
        true,
    ) ?: '';
}

function questionWorkbookWithEmbeddedImage(string $correctAnswerText = '2'): UploadedFile
{
    $imagePath = tempnam(sys_get_temp_dir(), 'question-image-');
    $workbookPath = tempnam(sys_get_temp_dir(), 'question-workbook-');

    if ($imagePath === false || $workbookPath === false) {
        throw new RuntimeException('Unable to create temporary spreadsheet fixture files.');
    }

    $spreadsheet = new Spreadsheet;

    try {
        file_put_contents($imagePath, questionImageBytes());

        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray([
            [
                'No',
                'Topik Materi',
                'Pertanyaan / Soal',
                'Gambar',
                'Opsi A',
                'Opsi B',
                'Opsi C',
                'Opsi D',
                'Kunci',
                'Teks Jawaban Benar',
                'Pembahasan Singkat',
                'Catatan',
            ],
            [1, 'Arithmetic', 'What is one plus one?', '-', '1', '2', '3', '4', 'B', $correctAnswerText, 'Add one and one.', ''],
        ]);

        $drawing = new Drawing;
        $drawing->setPath($imagePath);
        $drawing->setCoordinates('D2');
        $drawing->setWorksheet($worksheet);

        (new Xlsx($spreadsheet))->save($workbookPath);
        $contents = file_get_contents($workbookPath);

        if ($contents === false) {
            throw new RuntimeException('Unable to read the temporary spreadsheet fixture.');
        }

        return UploadedFile::fake()->createWithContent('questions.xlsx', $contents);
    } finally {
        $spreadsheet->disconnectWorksheets();
        unlink($imagePath);
        unlink($workbookPath);
    }
}

it('redirects guests away from the subjects page', function () {
    $this->get(route('admin.subjects.index'))
        ->assertRedirect(route('login'));
});

it('forbids authenticated non-admins from the subjects page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.subjects.index'))
        ->assertForbidden();
});

it('renders the subject manager for admins', function () {
    $this->actingAs(createAdminUser())
        ->get(route('admin.subjects.index'))
        ->assertOk()
        ->assertViewIs('admin.subjects')
        ->assertSee('Add subject')
        ->assertSee('Subjects');
});

it('creates subjects without embedding questions', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade One',
        'class_number' => 1,
        'school_category' => 'Elementary',
    ]);

    $response = $this->actingAs(createAdminUser())
        ->postJson(route('admin.subjects.store'), [
            'subject_name' => 'Mathematics',
            'class_grade_id' => $classGrade->id,
        ]);

    $response->assertCreated()
        ->assertJsonPath('subject.subject_name', 'Mathematics')
        ->assertJsonPath('subject.class_grade_id', $classGrade->id)
        ->assertJsonPath('subject.questions', []);

    $subject = Subject::query()->firstOrFail();

    expect($subject->questions)->toBe([]);
});

it('saves normalized question fields on the questions endpoint', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade One',
        'class_number' => 1,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);

    $response = $this->actingAs(createAdminUser())
        ->putJson(route('admin.subjects.questions.update', $subject), [
            'questions' => [subjectQuestionPayload()],
        ]);

    $response->assertOk()
        ->assertJsonPath('questions.0.question_number', 1)
        ->assertJsonPath('questions.0.topic', 'Arithmetic')
        ->assertJsonPath('questions.0.answer_key', 'B')
        ->assertJsonPath('questions.0.key_answers', '2');

    expect(Str::isUuid($subject->fresh()->questions[0]['question_id']))->toBeTrue();
});

it('allows subjects without questions', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Two',
        'class_number' => 2,
        'school_category' => 'Elementary',
    ]);

    $this->actingAs(createAdminUser())
        ->postJson(route('admin.subjects.store'), [
            'subject_name' => 'Science',
            'class_grade_id' => $classGrade->id,
            'questions' => [],
        ])
        ->assertCreated()
        ->assertJsonPath('subject.questions', []);
});

it('rejects a correct answer that does not match an answer option', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Three',
        'class_number' => 3,
        'school_category' => 'Elementary',
    ]);

    $this->actingAs(createAdminUser())
        ->postJson(route('admin.subjects.store'), [
            'subject_name' => 'Mathematics',
            'class_grade_id' => $classGrade->id,
        ])
        ->assertCreated();

    $subject = Subject::query()->firstOrFail();

    $this->actingAs(createAdminUser())
        ->putJson(route('admin.subjects.questions.update', $subject), [
            'questions' => [subjectQuestionPayload(keyAnswer: 'Not an option')],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('questions.0.key_answers');

    expect($subject->fresh()->questions)->toBe([]);
});

it('updates subjects and preserves existing question IDs', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Four',
        'class_number' => 4,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [subjectQuestionPayload((string) Str::uuid())],
    ]);
    $questionId = $subject->questions[0]['question_id'];

    $this->actingAs(createAdminUser())
        ->putJson(route('admin.subjects.questions.update', $subject), [
            'questions' => [subjectQuestionPayload($questionId, '3')],
        ])
        ->assertOk()
        ->assertJsonPath('questions.0.key_answers', '3')
        ->assertJsonPath('questions.0.answer_key', 'C');

    expect($subject->fresh()->questions[0]['question_id'])->toBe($questionId);
});

it('imports an embedded image from the Gambar column', function () {
    Storage::fake('public');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Six',
        'class_number' => 6,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.import', $subject), [
            'file' => questionWorkbookWithEmbeddedImage(),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('imported_count', 1);

    $imagePath = $subject->fresh()->questions[0]['image_path'];

    expect(str_starts_with($imagePath, "questions/{$subject->id}/"))->toBeTrue();
    Storage::disk('public')->assertExists($imagePath);
});

it('does not save embedded images when any imported question is invalid', function () {
    Storage::fake('public');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Nine',
        'class_number' => 9,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.import', $subject), [
            'file' => questionWorkbookWithEmbeddedImage('Not an option'),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonPath('row_errors.0.row', 2);

    expect($subject->fresh()->questions)->toBe([]);
    expect(Storage::disk('public')->allFiles('questions'))->toBe([]);
});

it('replaces and removes an image through the question editor', function () {
    Storage::fake('public');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Seven',
        'class_number' => 7,
        'school_category' => 'Elementary',
    ]);
    $questionId = (string) Str::uuid();
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $originalImagePath = "questions/{$subject->id}/".Str::uuid().'.png';
    Storage::disk('public')->put($originalImagePath, questionImageBytes());
    $question = subjectQuestionPayload($questionId);
    $question['image_path'] = $originalImagePath;
    $subject->update(['questions' => [$question]]);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([subjectQuestionPayload($questionId)], JSON_THROW_ON_ERROR),
            'image_files' => [
                0 => UploadedFile::fake()->createWithContent('replacement.png', questionImageBytes()),
            ],
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $replacementPath = $subject->fresh()->questions[0]['image_path'];
    Storage::disk('public')->assertExists($replacementPath);
    Storage::disk('public')->assertMissing($originalImagePath);

    $question = subjectQuestionPayload($questionId);
    $question['remove_image'] = true;

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([$question], JSON_THROW_ON_ERROR),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('questions.0.image_path', null);

    Storage::disk('public')->assertMissing($replacementPath);
});

it('deletes a subject', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Five',
        'class_number' => 5,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'History',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);

    $this->actingAs(createAdminUser())
        ->deleteJson(route('admin.subjects.destroy', $subject))
        ->assertOk()
        ->assertJsonPath('message', 'Subject deleted.');

    expect(Subject::query()->whereKey($subject->id)->exists())->toBeFalse();
});

it('removes question images when deleting a subject', function () {
    Storage::fake('public');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Eight',
        'class_number' => 8,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Science',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $imagePath = "questions/{$subject->id}/".Str::uuid().'.png';
    Storage::disk('public')->put($imagePath, questionImageBytes());
    $question = subjectQuestionPayload((string) Str::uuid());
    $question['image_path'] = $imagePath;
    $subject->update(['questions' => [$question]]);

    $this->actingAs(createAdminUser())
        ->deleteJson(route('admin.subjects.destroy', $subject))
        ->assertOk();

    Storage::disk('public')->assertMissing($imagePath);
});
