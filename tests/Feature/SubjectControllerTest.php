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

function subjectQuestionPayload(
    ?string $questionId = null,
    string $keyAnswer = '2',
    bool $includeOptionE = false,
): array
{
    $answerOptions = [
        'A' => '1',
        'B' => '2',
        'C' => '3',
        'D' => '4',
    ];

    if ($includeOptionE) {
        $answerOptions['E'] = '5';
    }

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

function questionImageBytesWithDimensions(string $format, int $width, int $height): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 12, 24, 36));

    for ($x = 0; $x < $width; $x += max(1, intdiv($width, 32))) {
        $color = imagecolorallocate($image, ($x * 37) % 256, ($x * 19) % 256, ($x * 11) % 256);
        imagefilledrectangle($image, $x, 0, min($x + 31, $width - 1), $height - 1, $color);
    }

    ob_start();

    $encoded = match ($format) {
        'jpg' => imagejpeg($image, null, 100),
        'png' => imagepng($image),
        'gif' => imagegif($image),
        'webp' => imagewebp($image, null, 100),
        default => false,
    };
    $contents = ob_get_clean();
    unset($image);

    if (! $encoded || ! is_string($contents)) {
        throw new RuntimeException('Unable to generate a question image fixture.');
    }

    return $contents;
}

function animatedQuestionGifBytes(): string
{
    $gif = questionImageBytesWithDimensions('gif', 1, 1);
    $offset = 13;
    $packed = ord($gif[10]);

    if (($packed & 0x80) !== 0) {
        $offset += 3 * (1 << (($packed & 0x07) + 1));
    }

    $trailerOffset = strrpos($gif, "\x3B");

    if (($gif[$offset] ?? null) !== "\x2C" || $trailerOffset === false) {
        throw new RuntimeException('Unable to generate an animated GIF fixture.');
    }

    $frame = substr($gif, $offset, $trailerOffset - $offset);

    return substr($gif, 0, $offset).$frame.$frame."\x3B";
}

function questionWorkbookWithEmbeddedImage(
    string $correctAnswerText = '2',
    ?string $imageContents = null,
    bool $includeOptionE = false,
    string $answerKey = 'B',
    string $imageHeader = 'Gambar',
): UploadedFile {
    $imagePath = tempnam(sys_get_temp_dir(), 'question-image-');
    $workbookPath = tempnam(sys_get_temp_dir(), 'question-workbook-');

    if ($imagePath === false || $workbookPath === false) {
        throw new RuntimeException('Unable to create temporary spreadsheet fixture files.');
    }

    $spreadsheet = new Spreadsheet;

    try {
        file_put_contents($imagePath, $imageContents ?? questionImageBytes());

        $worksheet = $spreadsheet->getActiveSheet();
        $headers = [
            'No',
            'Topik Materi',
            'Pertanyaan / Soal',
            $imageHeader,
            'Opsi A',
            'Opsi B',
            'Opsi C',
            'Opsi D',
        ];
        $questionRow = [1, 'Arithmetic', 'What is one plus one?', '-', '1', '2', '3', '4'];

        if ($includeOptionE) {
            array_splice($headers, 8, 0, ['Opsi E']);
            array_splice($questionRow, 8, 0, ['5']);
        }

        $worksheet->fromArray([
            array_merge($headers, ['Kunci', 'Teks Jawaban Benar', 'Pembahasan Singkat', 'Catatan']),
            array_merge($questionRow, [$answerKey, $correctAnswerText, 'Add one and one.', '']),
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

it('saves optional Option E and allows it as the correct answer', function () {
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

    $this->actingAs(createAdminUser())
        ->putJson(route('admin.subjects.questions.update', $subject), [
            'questions' => [subjectQuestionPayload(keyAnswer: '5', includeOptionE: true)],
        ])
        ->assertOk()
        ->assertJsonPath('questions.0.answer_options.E', '5')
        ->assertJsonPath('questions.0.answer_key', 'E')
        ->assertJsonPath('questions.0.key_answers', '5');

    $this->get(route('admin.subjects.questions.index', $subject))
        ->assertOk()
        ->assertSee("const letters = ['A', 'B', 'C', 'D', 'E'];", false)
        ->assertSee('Opsi E (optional)', false);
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

it('renders question image previews with the configured Supabase public URL', function () {
    $publicUrl = 'https://example.supabase.co/storage/v1/object/public/question-images';
    config(['filesystems.disks.supabase.url' => $publicUrl]);
    Storage::fake('supabase');

    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Three',
        'class_number' => 3,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $question = subjectQuestionPayload((string) Str::uuid());
    $question['image_path'] = "questions/{$subject->id}/example.png";
    $subject->update(['questions' => [$question]]);

    $this->actingAs(createAdminUser())
        ->get(route('admin.subjects.questions.index', $subject))
        ->assertOk()
        ->assertSee($publicUrl.'/questions/'.$subject->id.'/example.png')
        ->assertSee('aria-label="Question import progress"', false)
        ->assertSee("setImportProcessing(container, 'Upload complete. Server is processing the workbook.')", false)
        ->assertSee("progressBar.removeAttribute('aria-valuenow')", false);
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

it('rejects a duplicate optional Option E', function () {
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Three',
        'class_number' => 3,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $question = subjectQuestionPayload(keyAnswer: '2', includeOptionE: true);
    $question['answer_options']['E'] = '2';

    $this->actingAs(createAdminUser())
        ->putJson(route('admin.subjects.questions.update', $subject), [
            'questions' => [$question],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('questions.0.answer_options');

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
    Storage::fake('supabase');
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
    Storage::disk('supabase')->assertExists($imagePath);

    $savedImage = getimagesizefromstring(Storage::disk('supabase')->get($imagePath));
    expect($savedImage[0])->toBe(1)
        ->and($savedImage[1])->toBe(1)
        ->and($savedImage['mime'])->toBe('image/png');
});

it('imports a workbook without Option E using the illustration image header', function () {
    Storage::fake('supabase');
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
            'file' => questionWorkbookWithEmbeddedImage(imageHeader: 'Gambar / Ilustrasi'),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('imported_count', 1);

    $question = $subject->fresh()->questions[0];

    expect(array_keys($question['answer_options']))->toBe(['A', 'B', 'C', 'D'])
        ->and($question['answer_key'])->toBe('B')
        ->and($question['key_answers'])->toBe('2');
    Storage::disk('supabase')->assertExists($question['image_path']);
});

it('imports Option E from the extended spreadsheet template', function () {
    Storage::fake('supabase');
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
            'file' => questionWorkbookWithEmbeddedImage(
                correctAnswerText: '5',
                includeOptionE: true,
                answerKey: 'E',
            ),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('imported_count', 1);

    $question = $subject->fresh()->questions[0];

    expect($question['answer_options']['E'])->toBe('5')
        ->and($question['answer_key'])->toBe('E')
        ->and($question['key_answers'])->toBe('5');
});

it('resizes embedded workbook images before uploading them to Supabase', function () {
    Storage::fake('supabase');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Twelve',
        'class_number' => 12,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Mathematics',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $originalImageContents = questionImageBytesWithDimensions('jpg', 1440, 720);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.import', $subject), [
            'file' => questionWorkbookWithEmbeddedImage(imageContents: $originalImageContents),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('imported_count', 1);

    $imagePath = $subject->fresh()->questions[0]['image_path'];
    $savedImage = Storage::disk('supabase')->get($imagePath);
    $imageSize = getimagesizefromstring($savedImage);

    expect(pathinfo($imagePath, PATHINFO_EXTENSION))->toBe('jpg')
        ->and($imageSize[0])->toBe(720)
        ->and($imageSize[1])->toBe(360)
        ->and($imageSize['mime'])->toBe('image/jpeg')
        ->and(strlen($savedImage))->toBeLessThan(strlen($originalImageContents));
});

it('does not save embedded images when any imported question is invalid', function () {
    Storage::fake('supabase');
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
    expect(Storage::disk('supabase')->allFiles('questions'))->toBe([]);
});

it('replaces and removes an image through the question editor', function () {
    Storage::fake('supabase');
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
    $originalImageContents = questionImageBytesWithDimensions('jpg', 1440, 720);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([subjectQuestionPayload($questionId)], JSON_THROW_ON_ERROR),
            'image_files' => [
                0 => UploadedFile::fake()->createWithContent(
                    'replacement.jpg',
                    $originalImageContents,
                ),
            ],
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $replacementPath = $subject->fresh()->questions[0]['image_path'];
    Storage::disk('supabase')->assertExists($replacementPath);
    Storage::disk('public')->assertMissing($originalImagePath);
    $savedImageContents = Storage::disk('supabase')->get($replacementPath);
    $savedImage = getimagesizefromstring($savedImageContents);

    expect(pathinfo($replacementPath, PATHINFO_EXTENSION))->toBe('jpg')
        ->and($savedImage[0])->toBe(720)
        ->and($savedImage[1])->toBe(360)
        ->and($savedImage['mime'])->toBe('image/jpeg')
        ->and(strlen($savedImageContents))->toBeLessThan(strlen($originalImageContents));

    $question = subjectQuestionPayload($questionId);
    $question['remove_image'] = true;

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([$question], JSON_THROW_ON_ERROR),
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('questions.0.image_path', null);

    Storage::disk('supabase')->assertMissing($replacementPath);
});

it('does not upscale small images and applies JPEG compression quality', function () {
    Storage::fake('supabase');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Eleven',
        'class_number' => 11,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Science',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);
    $originalImageContents = questionImageBytesWithDimensions('jpg', 320, 160);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([subjectQuestionPayload()], JSON_THROW_ON_ERROR),
            'image_files' => [
                0 => UploadedFile::fake()->createWithContent('small.jpg', $originalImageContents),
            ],
        ], ['Accept' => 'application/json'])
        ->assertOk();

    $imagePath = $subject->fresh()->questions[0]['image_path'];
    $savedImage = Storage::disk('supabase')->get($imagePath);
    $imageSize = getimagesizefromstring($savedImage);

    expect($imageSize[0])->toBe(320)
        ->and($imageSize[1])->toBe(160)
        ->and($imageSize['mime'])->toBe('image/jpeg')
        ->and(strlen($savedImage))->toBeLessThan(strlen($originalImageContents));
});

it('rejects animated GIFs when the configured driver cannot preserve animation', function () {
    if (class_exists(Imagick::class)) {
        $this->markTestSkipped('The Imagick driver preserves animated GIFs.');
    }

    Storage::fake('supabase');
    $classGrade = ClassGrade::create([
        'class_name' => 'Grade Ten',
        'class_number' => 10,
        'school_category' => 'Elementary',
    ]);
    $subject = Subject::create([
        'subject_name' => 'Science',
        'class_grade_id' => $classGrade->id,
        'questions' => [],
    ]);

    $this->actingAs(createAdminUser())
        ->post(route('admin.subjects.questions.update', $subject), [
            '_method' => 'PUT',
            'questions' => json_encode([subjectQuestionPayload()], JSON_THROW_ON_ERROR),
            'image_files' => [
                0 => UploadedFile::fake()->createWithContent('animated.gif', animatedQuestionGifBytes()),
            ],
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image_files.0');

    expect($subject->fresh()->questions)->toBe([])
        ->and(Storage::disk('supabase')->allFiles('questions'))->toBe([]);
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
    Storage::fake('supabase');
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
