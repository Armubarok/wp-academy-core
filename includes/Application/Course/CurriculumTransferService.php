<?php
/**
 * Curriculum JSON and CSV transfer.
 *
 * @package WPAcademy\Application\Course
 */

declare(strict_types=1);

namespace WPAcademy\Application\Course;

use InvalidArgumentException;
use JsonException;
use RuntimeException;

class CurriculumTransferService
{
    private const FORMAT = 'wp-academy-curriculum';
    private const VERSION = 1;
    private const MAX_BYTES = 5242880;
    private const MAX_SECTIONS = 100;
    private const MAX_ITEMS = 500;
    private const MAX_QUESTIONS = 100;
    private const MAX_OPTIONS = 20;

    private const CSV_HEADERS = [
        'row_type',
        'topic_key',
        'title',
        'description',
        'excerpt',
        'content',
        'sort_order',
        'status',
        'pricing_mode',
        'price',
        'drip_enabled',
        'drip_delay_days',
        'video_provider',
        'video_url',
        'video_media_url',
        'materials_json',
        'featured_image_url',
        'preview_video_provider',
        'preview_video_url',
        'preview_video_media_url',
        'pass_percentage',
        'attempt_limit',
        'questions_json',
        'cert_enabled',
    ];

    /**
     * @param array<string, mixed> $curriculum
     */
    public function encodeJson(array $curriculum): string
    {
        try {
            $contents = (string) json_encode(
                $this->normalize($curriculum),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException('The curriculum could not be encoded as JSON.', 0, $e);
        }
        $this->assertSize($contents);
        return $contents;
    }

    /**
     * @param array<string, mixed> $curriculum
     */
    public function encodeCsv(array $curriculum): string
    {
        $data = $this->normalize($curriculum);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('A temporary stream could not be opened for CSV export.');
        }

        fputcsv($stream, self::CSV_HEADERS, ',', '"', '\\');
        $course = $data['course'];
        $this->writeCsvRow($stream, [
            'row_type' => 'course',
            'title' => $course['title'],
            'description' => $course['description'],
            'excerpt' => $course['excerpt'],
            'pricing_mode' => $course['pricing_mode'],
            'price' => (string) $course['price'],
            'featured_image_url' => $course['thumbnail_url'],
            'preview_video_provider' => $course['preview_video_provider'],
            'preview_video_url' => $course['preview_video_url'],
            'preview_video_media_url' => $course['preview_video_media_url'],
            'cert_enabled' => $course['cert_enabled'] ? '1' : '0',
        ]);

        foreach ($data['sections'] as $sectionIndex => $section) {
            $topicKey = 'topic-' . ($sectionIndex + 1);
            $this->writeCsvRow($stream, [
                'row_type' => 'topic',
                'topic_key' => $topicKey,
                'title' => $section['title'],
                'description' => $section['description'],
                'sort_order' => (string) $section['sort_order'],
                'featured_image_url' => $section['featured_image_url'],
                'preview_video_provider' => $section['preview_video_provider'],
                'preview_video_url' => $section['preview_video_url'],
                'preview_video_media_url' => $section['preview_video_media_url'],
            ]);

            foreach ($section['lessons'] as $lesson) {
                $this->writeCsvRow($stream, [
                    'row_type' => 'lesson',
                    'topic_key' => $topicKey,
                    'title' => $lesson['title'],
                    'content' => $lesson['content'],
                    'sort_order' => (string) $lesson['sort_order'],
                    'status' => $lesson['status'],
                    'pricing_mode' => $lesson['pricing_mode'],
                    'price' => (string) $lesson['price'],
                    'drip_enabled' => $lesson['drip_enabled'] ? '1' : '0',
                    'drip_delay_days' => (string) $lesson['drip_delay_days'],
                    'video_provider' => $lesson['video_provider'],
                    'video_url' => $lesson['video_url'],
                    'video_media_url' => $lesson['video_media_url'],
                    'materials_json' => $this->encodeJsonValue($lesson['materials']),
                ]);
            }

            foreach ($section['quizzes'] as $quiz) {
                $this->writeCsvRow($stream, [
                    'row_type' => 'quiz',
                    'topic_key' => $topicKey,
                    'title' => $quiz['title'],
                    'sort_order' => (string) $quiz['sort_order'],
                    'pass_percentage' => (string) $quiz['pass_percentage'],
                    'attempt_limit' => $quiz['attempt_limit'] === null ? '' : (string) $quiz['attempt_limit'],
                    'questions_json' => $this->encodeJsonValue($quiz['questions']),
                ]);
            }
        }

        rewind($stream);
        $contents = stream_get_contents($stream);
        fclose($stream);
        if (!is_string($contents)) {
            throw new RuntimeException('The CSV export could not be read from its temporary stream.');
        }

        $contents = "\xEF\xBB\xBF" . $contents;
        $this->assertSize($contents);
        return $contents;
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $contents, string $format): array
    {
        if (strlen($contents) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Curriculum files must be 5 MB or smaller.');
        }

        if ($format === 'json') {
            if (strncmp($contents, "\xEF\xBB\xBF", 3) === 0) {
                $contents = substr($contents, 3);
            }
            try {
                $decoded = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new InvalidArgumentException('The JSON file is invalid.', 0, $e);
            }
            if (!is_array($decoded)) {
                throw new InvalidArgumentException('The JSON file must contain a curriculum object.');
            }

            return $this->normalize($decoded);
        }

        if ($format === 'csv') {
            return $this->normalize($this->decodeCsv($contents));
        }

        throw new InvalidArgumentException('Choose a JSON or CSV curriculum file.');
    }

    /**
     * @param array<string, mixed> $curriculum
     * @return array<string, mixed>
     */
    private function normalize(array $curriculum): array
    {
        if (($curriculum['format'] ?? '') !== self::FORMAT || (int) ($curriculum['schema_version'] ?? 0) !== self::VERSION) {
            throw new InvalidArgumentException('This curriculum file version is not supported.');
        }

        $course = $curriculum['course'] ?? null;
        $sections = $curriculum['sections'] ?? null;
        if (!is_array($course) || !is_array($sections) || count($sections) > self::MAX_SECTIONS) {
            throw new InvalidArgumentException('The curriculum file has an invalid course or topic list.');
        }

        $title = $this->text($course['title'] ?? '', 255, 'Course title');
        if ($title === '') {
            throw new InvalidArgumentException('The curriculum file needs a course title.');
        }

        $pricingMode = (string) ($course['pricing_mode'] ?? 'paid');
        if (!in_array($pricingMode, ['free', 'paid'], true)) {
            throw new InvalidArgumentException('The course pricing mode is invalid.');
        }

        $normalized = [
            'format' => self::FORMAT,
            'schema_version' => self::VERSION,
            'course' => [
                'title' => $title,
                'description' => $this->text($course['description'] ?? '', 100000, 'Course description'),
                'excerpt' => $this->text($course['excerpt'] ?? '', 5000, 'Course summary'),
                'pricing_mode' => $pricingMode,
                'price' => $this->decimal($course['price'] ?? 0, 'Course price'),
                'thumbnail_url' => $this->url($course['thumbnail_url'] ?? '', 'Course image'),
                'preview_video_provider' => $this->text($course['preview_video_provider'] ?? '', 32, 'Course preview provider'),
                'preview_video_url' => $this->url($course['preview_video_url'] ?? '', 'Course preview URL'),
                'preview_video_media_url' => $this->url($course['preview_video_media_url'] ?? '', 'Course preview media'),
                'cert_enabled' => $this->boolean($course['cert_enabled'] ?? false, 'Certificate setting'),
            ],
            'sections' => [],
        ];

        $itemCount = 0;
        foreach ($sections as $sectionIndex => $section) {
            if (!is_array($section)) {
                throw new InvalidArgumentException('A topic entry is invalid.');
            }
            $lessons = $section['lessons'] ?? [];
            $quizzes = $section['quizzes'] ?? [];
            if (!is_array($lessons) || !is_array($quizzes)) {
                throw new InvalidArgumentException('A topic contains an invalid lesson or quiz list.');
            }

            $itemCount += count($lessons) + count($quizzes);
            if ($itemCount > self::MAX_ITEMS) {
                throw new InvalidArgumentException('A curriculum may contain up to 500 lessons and quizzes.');
            }

            $normalizedSection = [
                'title' => $this->text($section['title'] ?? '', 255, 'Topic title'),
                'description' => $this->text($section['description'] ?? '', 10000, 'Topic description'),
                'sort_order' => max(1, (int) ($section['sort_order'] ?? ($sectionIndex + 1))),
                'featured_image_url' => $this->url($section['featured_image_url'] ?? '', 'Topic image'),
                'preview_video_provider' => $this->text($section['preview_video_provider'] ?? '', 32, 'Topic preview provider'),
                'preview_video_url' => $this->url($section['preview_video_url'] ?? '', 'Topic preview URL'),
                'preview_video_media_url' => $this->url($section['preview_video_media_url'] ?? '', 'Topic preview media'),
                'lessons' => [],
                'quizzes' => [],
            ];
            if ($normalizedSection['title'] === '') {
                throw new InvalidArgumentException('Every topic needs a title.');
            }

            foreach ($lessons as $lesson) {
                if (!is_array($lesson)) {
                    throw new InvalidArgumentException('A lesson entry is invalid.');
                }
                $lessonPricing = (string) ($lesson['pricing_mode'] ?? 'inherit');
                if (!in_array($lessonPricing, ['inherit', 'free', 'paid'], true)) {
                    throw new InvalidArgumentException('A lesson pricing mode is invalid.');
                }
                $status = (string) ($lesson['status'] ?? 'draft');
                if (!in_array($status, ['draft', 'publish'], true)) {
                    throw new InvalidArgumentException('A lesson status is invalid.');
                }
                $materials = $lesson['materials'] ?? [];
                if (!is_array($materials) || count($materials) > 50) {
                    throw new InvalidArgumentException('A lesson may reference up to 50 material files.');
                }

                $normalizedMaterials = [];
                foreach ($materials as $material) {
                    if (!is_array($material)) {
                        throw new InvalidArgumentException('A lesson material entry is invalid.');
                    }
                    $normalizedMaterials[] = [
                        'url' => $this->url($material['url'] ?? '', 'Lesson material URL'),
                        'title' => $this->text($material['title'] ?? '', 255, 'Lesson material title'),
                    ];
                }
                $normalizedSection['lessons'][] = [
                    'title' => $this->requiredText($lesson['title'] ?? '', 255, 'Lesson title'),
                    'content' => $this->text($lesson['content'] ?? '', 100000, 'Lesson content'),
                    'status' => $status,
                    'sort_order' => max(1, (int) ($lesson['sort_order'] ?? 1)),
                    'pricing_mode' => $lessonPricing,
                    'price' => $this->decimal($lesson['price'] ?? 0, 'Lesson price'),
                    'drip_enabled' => $this->boolean($lesson['drip_enabled'] ?? false, 'Lesson drip setting'),
                    'drip_delay_days' => max(0, min(3650, (int) ($lesson['drip_delay_days'] ?? 0))),
                    'video_provider' => $this->text($lesson['video_provider'] ?? '', 32, 'Lesson video provider'),
                    'video_url' => $this->url($lesson['video_url'] ?? '', 'Lesson video URL'),
                    'video_media_url' => $this->url($lesson['video_media_url'] ?? '', 'Lesson video media'),
                    'materials' => $normalizedMaterials,
                ];
            }

            foreach ($quizzes as $quiz) {
                if (!is_array($quiz)) {
                    throw new InvalidArgumentException('A quiz entry is invalid.');
                }
                $questions = $quiz['questions'] ?? [];
                if (!is_array($questions) || count($questions) > self::MAX_QUESTIONS) {
                    throw new InvalidArgumentException('A quiz may contain up to 100 questions.');
                }
                $normalizedQuestions = [];
                foreach ($questions as $question) {
                    if (!is_array($question)) {
                        throw new InvalidArgumentException('A quiz question entry is invalid.');
                    }
                    $questionType = (string) ($question['question_type'] ?? 'single_choice');
                    if (!in_array($questionType, ['single_choice', 'multiple_choice', 'true_false'], true)) {
                        throw new InvalidArgumentException('A quiz question type is invalid.');
                    }
                    $options = $question['options'] ?? [];
                    if (!is_array($options) || count($options) > self::MAX_OPTIONS) {
                        throw new InvalidArgumentException('A question may contain up to 20 options.');
                    }
                    $normalizedOptions = [];
                    foreach ($options as $option) {
                        if (!is_array($option)) {
                            throw new InvalidArgumentException('A quiz answer option is invalid.');
                        }
                        $normalizedOptions[] = [
                            'option_text' => $this->requiredText($option['option_text'] ?? '', 2000, 'Answer option'),
                            'is_correct' => $this->boolean($option['is_correct'] ?? false, 'Correct answer setting'),
                        ];
                    }
                    $normalizedQuestions[] = [
                        'question_type' => $questionType,
                        'question_text' => $this->requiredText($question['question_text'] ?? '', 10000, 'Question text'),
                        'points' => max(0, min(100000, (int) ($question['points'] ?? 1))),
                        'options' => $normalizedOptions,
                    ];
                }
                $attemptLimit = $quiz['attempt_limit'] ?? null;
                if ($attemptLimit !== null && $attemptLimit !== '' && !is_numeric($attemptLimit)) {
                    throw new InvalidArgumentException('A quiz attempt limit is invalid.');
                }
                $normalizedSection['quizzes'][] = [
                    'title' => $this->requiredText($quiz['title'] ?? '', 255, 'Quiz title'),
                    'sort_order' => max(1, (int) ($quiz['sort_order'] ?? 1)),
                    'pass_percentage' => max(0, min(100, (int) ($quiz['pass_percentage'] ?? 80))),
                    'attempt_limit' => $attemptLimit === null || $attemptLimit === '' ? null : max(1, min(10000, (int) $attemptLimit)),
                    'questions' => $normalizedQuestions,
                ];
            }
            $normalized['sections'][] = $normalizedSection;
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeCsv(string $contents): array
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('A temporary stream could not be opened for CSV import.');
        }
        fwrite($stream, $contents);
        rewind($stream);
        $headers = fgetcsv($stream, 0, ',', '"', '\\');
        if (!is_array($headers) || $headers === []) {
            fclose($stream);
            throw new InvalidArgumentException('The CSV file is empty.');
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        if ($headers !== self::CSV_HEADERS) {
            fclose($stream);
            throw new InvalidArgumentException('The CSV columns do not match the WP Academy curriculum format.');
        }

        $course = null;
        $sections = [];
        $sectionIndexes = [];
        $rowNumber = 1;
        while (($values = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
            $rowNumber++;
            if ($values === [null] || $values === []) {
                continue;
            }
            if (count($values) !== count(self::CSV_HEADERS)) {
                fclose($stream);
                throw new InvalidArgumentException(sprintf('CSV row %d has the wrong number of columns.', $rowNumber));
            }
            $row = array_combine(self::CSV_HEADERS, $values);
            if (!is_array($row)) {
                fclose($stream);
                throw new InvalidArgumentException(sprintf('CSV row %d could not be read.', $rowNumber));
            }
            $row = array_map(static function ($value): string {
                return is_string($value) ? $value : '';
            }, $row);

            if ($row['row_type'] === 'course') {
                if ($course !== null) {
                    fclose($stream);
                    throw new InvalidArgumentException('The CSV file must contain only one course row.');
                }
                $course = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'excerpt' => $row['excerpt'],
                    'pricing_mode' => $row['pricing_mode'],
                    'price' => $row['price'],
                    'thumbnail_url' => $row['featured_image_url'],
                    'preview_video_provider' => $row['preview_video_provider'],
                    'preview_video_url' => $row['preview_video_url'],
                    'preview_video_media_url' => $row['preview_video_media_url'],
                    'cert_enabled' => $row['cert_enabled'],
                ];
                continue;
            }

            if ($row['row_type'] === 'topic') {
                $topicKey = $row['topic_key'];
                if ($topicKey === '' || isset($sectionIndexes[$topicKey])) {
                    fclose($stream);
                    throw new InvalidArgumentException(sprintf('CSV row %d has a missing or duplicate topic key.', $rowNumber));
                }
                $sectionIndexes[$topicKey] = count($sections);
                $sections[] = [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'sort_order' => $row['sort_order'],
                    'featured_image_url' => $row['featured_image_url'],
                    'preview_video_provider' => $row['preview_video_provider'],
                    'preview_video_url' => $row['preview_video_url'],
                    'preview_video_media_url' => $row['preview_video_media_url'],
                    'lessons' => [],
                    'quizzes' => [],
                ];
                continue;
            }

            if (!isset($sectionIndexes[$row['topic_key']])) {
                fclose($stream);
                throw new InvalidArgumentException(sprintf('CSV row %d refers to a topic that has not been defined.', $rowNumber));
            }
            $sectionIndex = $sectionIndexes[$row['topic_key']];
            if ($row['row_type'] === 'lesson') {
                $materials = $this->decodeJsonCell($row['materials_json'], 'lesson materials', $rowNumber);
                if (!is_array($materials)) {
                    fclose($stream);
                    throw new InvalidArgumentException(sprintf('CSV row %d has invalid lesson materials.', $rowNumber));
                }
                $sections[$sectionIndex]['lessons'][] = [
                    'title' => $row['title'],
                    'content' => $row['content'],
                    'sort_order' => $row['sort_order'],
                    'status' => $row['status'],
                    'pricing_mode' => $row['pricing_mode'],
                    'price' => $row['price'],
                    'drip_enabled' => $row['drip_enabled'],
                    'drip_delay_days' => $row['drip_delay_days'],
                    'video_provider' => $row['video_provider'],
                    'video_url' => $row['video_url'],
                    'video_media_url' => $row['video_media_url'],
                    'materials' => $materials,
                ];
                continue;
            }
            if ($row['row_type'] === 'quiz') {
                $questions = $this->decodeJsonCell($row['questions_json'], 'quiz questions', $rowNumber);
                if (!is_array($questions)) {
                    fclose($stream);
                    throw new InvalidArgumentException(sprintf('CSV row %d has invalid quiz questions.', $rowNumber));
                }
                $sections[$sectionIndex]['quizzes'][] = [
                    'title' => $row['title'],
                    'sort_order' => $row['sort_order'],
                    'pass_percentage' => $row['pass_percentage'],
                    'attempt_limit' => $row['attempt_limit'],
                    'questions' => $questions,
                ];
                continue;
            }

            fclose($stream);
            throw new InvalidArgumentException(sprintf('CSV row %d has an unknown row type.', $rowNumber));
        }
        fclose($stream);

        if (!is_array($course)) {
            throw new InvalidArgumentException('The CSV file needs one course row before its topics.');
        }

        return [
            'format' => self::FORMAT,
            'schema_version' => self::VERSION,
            'course' => $course,
            'sections' => $sections,
        ];
    }

    /**
     * @param resource $stream
     * @param array<string, string> $values
     */
    private function writeCsvRow($stream, array $values): void
    {
        $row = [];
        foreach (self::CSV_HEADERS as $header) {
            $row[] = isset($values[$header]) ? (string) $values[$header] : '';
        }
        fputcsv($stream, $row, ',', '"', '\\');
    }

    /**
     * @return mixed
     */
    private function decodeJsonCell(string $value, string $label, int $rowNumber)
    {
        if ($value === '') {
            return [];
        }
        try {
            return json_decode($value, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException(sprintf('CSV row %d contains invalid %s JSON.', $rowNumber, $label), 0, $e);
        }
    }

    /**
     * @param mixed $value
     */
    private function text($value, int $maxLength, string $label): string
    {
        if (!is_scalar($value)) {
            throw new InvalidArgumentException($label . ' must be plain text.');
        }
        $text = (string) $value;
        if (strlen($text) > $maxLength) {
            throw new InvalidArgumentException($label . ' is too long.');
        }
        return $text;
    }

    /**
     * @param mixed $value
     */
    private function requiredText($value, int $maxLength, string $label): string
    {
        $text = trim($this->text($value, $maxLength, $label));
        if ($text === '') {
            throw new InvalidArgumentException($label . ' cannot be empty.');
        }
        return $text;
    }

    /**
     * @param mixed $value
     */
    private function url($value, string $label): string
    {
        $url = $this->text($value, 2048, $label);
        if ($url !== '') {
            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            if (!in_array($scheme, ['http', 'https'], true) || parse_url($url, PHP_URL_HOST) === null) {
                throw new InvalidArgumentException($label . ' must be an HTTP or HTTPS URL.');
            }
        }
        return $url;
    }

    private function assertSize(string $contents): void
    {
        if (strlen($contents) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Curriculum files must be 5 MB or smaller.');
        }
    }

    /**
     * @param mixed $value
     */
    private function decimal($value, string $label): float
    {
        if (!is_numeric($value) || (float) $value < 0) {
            throw new InvalidArgumentException($label . ' must be a non-negative number.');
        }
        return (float) $value;
    }

    /**
     * @param mixed $value
     */
    private function boolean($value, string $label): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false' || $value === '') {
            return false;
        }
        throw new InvalidArgumentException($label . ' must be true or false.');
    }

    /**
     * @param mixed $value
     */
    private function encodeJsonValue($value): string
    {
        try {
            return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('A nested curriculum field could not be encoded.', 0, $e);
        }
    }
}
