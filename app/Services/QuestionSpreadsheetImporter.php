<?php

namespace App\Services;

use App\Support\SubjectQuestionData;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class QuestionSpreadsheetImporter
{
    private const HEADERS_WITHOUT_OPTION_E = [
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
    ];

    private const HEADERS_WITH_OPTION_E = [
        'No',
        'Topik Materi',
        'Pertanyaan / Soal',
        'Gambar',
        'Opsi A',
        'Opsi B',
        'Opsi C',
        'Opsi D',
        'Opsi E',
        'Kunci',
        'Teks Jawaban Benar',
        'Pembahasan Singkat',
        'Catatan',
    ];

    public function __construct(
        private readonly SubjectQuestionData $questionData,
        private readonly QuestionImageStorage $imageStorage,
    ) {}

    /**
     * @return array{
     *     questions: array<int, array<string, mixed>>,
     *     images: array<int, array{contents: string, spreadsheet_row: int}>,
     *     row_errors: array<int, array{row: int, messages: array<int, string>}>
     * }
     */
    public function parse(UploadedFile $file): array
    {
        $path = $file->getRealPath();

        if ($path === false) {
            return $this->failed(1, 'The uploaded file could not be read.');
        }

        try {
            $reader = IOFactory::createReader(IOFactory::READER_XLSX);
            $reader->setReadDataOnly(false);
            $reader->setAllowExternalImages(false);
            $spreadsheet = $reader->load($path);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray(null, true, true, false);
        } catch (SpreadsheetException) {
            return $this->failed(1, 'The workbook could not be read. Upload a valid .xlsx template.');
        }

        $headers = array_map($this->cellText(...), $rows[0] ?? []);
        $headers = $this->trimTrailingEmpty($headers);
        $headers = array_map(
            static fn (string $header): string => $header === 'Gambar / Ilustrasi' ? 'Gambar' : $header,
            $headers,
        );
        $hasIndexColumn = strtolower($headers[0] ?? '') === 'index';

        if ($hasIndexColumn) {
            array_shift($headers);
        }

        $hasOptionE = $headers === self::HEADERS_WITH_OPTION_E;

        if (! $hasOptionE && $headers !== self::HEADERS_WITHOUT_OPTION_E) {
            return $this->failed(
                1,
                'The header row does not match the required question template. Keep the provided column names and order.',
            );
        }

        $imageColumn = array_search('Gambar', $headers, true) + 1 + (int) $hasIndexColumn;
        $rowErrors = [];
        $imagesByRow = $this->readImages($worksheet, $imageColumn, $rowErrors);
        $questions = [];
        $sourceRows = [];

        foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
            $row = array_map($this->cellText(...), $row);

            if ($hasIndexColumn) {
                array_shift($row);
            }

            $row = array_pad(array_slice($row, 0, count($headers)), count($headers), '');
            $excelRow = $rowIndex + 1;
            $imageCell = $row[3];
            $questionCells = $row;
            unset($questionCells[3]);

            if (count(array_filter($questionCells, static fn (string $cell): bool => $cell !== '')) === 0) {
                if (isset($imagesByRow[$excelRow])) {
                    $this->addRowError($rowErrors, $excelRow, 'The image is not attached to a question row.');
                }

                continue;
            }

            if ($imageCell !== '' && ! in_array($imageCell, ['-', '—'], true)) {
                $this->addRowError($rowErrors, $excelRow, 'Place the picture as an embedded image in the Gambar cell.');
            }

            $questionIndex = count($questions);
            $answerKeyIndex = $hasOptionE ? 9 : 8;
            $answerOptions = [
                'A' => $row[4],
                'B' => $row[5],
                'C' => $row[6],
                'D' => $row[7],
            ];

            if ($hasOptionE && $row[8] !== '') {
                $answerOptions['E'] = $row[8];
            }

            $questions[] = [
                'question_id' => null,
                'question_number' => $row[0],
                'topic' => $row[1],
                'question' => $row[2],
                'answer_options' => $answerOptions,
                'answer_key' => strtoupper($row[$answerKeyIndex]),
                'key_answers' => $row[$answerKeyIndex + 1],
                'short_explanation' => $row[$answerKeyIndex + 2],
                'notes' => $row[$answerKeyIndex + 3],
            ];
            $sourceRows[$questionIndex] = $excelRow;
        }

        if ($questions === []) {
            return $this->failed(2, 'The spreadsheet does not contain any question rows.');
        }

        $validator = $this->questionData->validator($questions);

        if ($validator->fails()) {
            foreach ($validator->errors()->getMessages() as $field => $messages) {
                if (preg_match('/^questions\.(\d+)\./', $field, $matches) !== 1) {
                    continue;
                }

                $questionIndex = (int) $matches[1];
                $excelRow = $sourceRows[$questionIndex] ?? 2;
                foreach ($messages as $message) {
                    $this->addRowError($rowErrors, $excelRow, $message);
                }
            }
        }

        $questionIndexByRow = array_flip($sourceRows);
        $images = [];

        foreach ($imagesByRow as $excelRow => $contents) {
            if (! array_key_exists($excelRow, $questionIndexByRow)) {
                $this->addRowError($rowErrors, $excelRow, 'The image is not attached to a question row.');

                continue;
            }

            $images[$questionIndexByRow[$excelRow]] = [
                'contents' => $contents,
                'spreadsheet_row' => $excelRow,
            ];
        }

        if ($rowErrors !== []) {
            ksort($rowErrors);

            return [
                'questions' => [],
                'images' => [],
                'row_errors' => array_values($rowErrors),
            ];
        }

        return [
            'questions' => $validator->validated()['questions'],
            'images' => $images,
            'row_errors' => [],
        ];
    }

    /**
     * @param  array<int, array{row: int, messages: array<int, string>}>  $rowErrors
     * @return array<int, string>
     */
    private function readImages(Worksheet $worksheet, int $imageColumn, array &$rowErrors): array
    {
        $imagesByRow = [];
        $drawings = array_merge(
            iterator_to_array($worksheet->getDrawingCollection()),
            iterator_to_array($worksheet->getInCellDrawingCollection()),
        );

        foreach ($drawings as $drawing) {
            $coordinate = $drawing->getCoordinates();

            if (preg_match('/^([A-Z]+)(\d+)$/i', $coordinate, $matches) !== 1) {
                $this->addRowError($rowErrors, 1, 'A workbook image has an invalid cell position.');

                continue;
            }

            $excelRow = (int) $matches[2];

            if ($excelRow < 2) {
                continue;
            }

            if (Coordinate::columnIndexFromString($matches[1]) !== $imageColumn) {
                $this->addRowError($rowErrors, $excelRow, 'Move the embedded image into the Gambar column.');

                continue;
            }

            if (array_key_exists($excelRow, $imagesByRow)) {
                $this->addRowError($rowErrors, $excelRow, 'Each question may have only one image.');

                continue;
            }

            $contents = $this->drawingContents($drawing);

            if ($contents === null) {
                $this->addRowError($rowErrors, $excelRow, 'The embedded image could not be read.');

                continue;
            }

            $imageError = $this->imageStorage->validationError($contents);

            if ($imageError !== null) {
                $this->addRowError($rowErrors, $excelRow, $imageError);

                continue;
            }

            $imagesByRow[$excelRow] = $contents;
        }

        return $imagesByRow;
    }

    private function drawingContents(BaseDrawing $drawing): ?string
    {
        if ($drawing instanceof Drawing) {
            return $drawing->getIsURL() ? null : $drawing->getContents();
        }

        if (! $drawing instanceof MemoryDrawing || $drawing->getImageResource() === null) {
            return null;
        }

        ob_start();

        try {
            call_user_func($drawing->getRenderingFunction(), $drawing->getImageResource());
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        return is_string($contents) && $contents !== '' ? $contents : null;
    }

    /**
     * @param  array<int, array{row: int, messages: array<int, string>}>  $rowErrors
     */
    private function addRowError(array &$rowErrors, int $row, string $message): void
    {
        $rowErrors[$row] ??= ['row' => $row, 'messages' => []];
        $rowErrors[$row]['messages'][] = $message;
    }

    /**
     * @return array{
     *     questions: array{},
     *     images: array{},
     *     row_errors: array<int, array{row: int, messages: array<int, string>}>
     * }
     */
    private function failed(int $row, string $message): array
    {
        return [
            'questions' => [],
            'images' => [],
            'row_errors' => [
                ['row' => $row, 'messages' => [$message]],
            ],
        ];
    }

    private function cellText(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * @param  array<int, string>  $cells
     * @return array<int, string>
     */
    private function trimTrailingEmpty(array $cells): array
    {
        while ($cells !== [] && end($cells) === '') {
            array_pop($cells);
        }

        return $cells;
    }
}
