<?php
/**
 * Curriculum Transfer Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Course
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Course;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Course\CurriculumTransferService;

class CurriculumTransferServiceTest extends TestCase
{
    private CurriculumTransferService $service;

    protected function setUp(): void
    {
        $this->service = new CurriculumTransferService();
    }

    public function testJsonExportAndImportPreserveNestedCurriculum(): void
    {
        $curriculum = $this->curriculum();

        $decoded = $this->service->decode($this->service->encodeJson($curriculum), 'json');

        $this->assertSame($curriculum, $decoded);
    }

    public function testCsvExportAndImportPreserveLessonsAndQuizAnswers(): void
    {
        $decoded = $this->service->decode($this->service->encodeCsv($this->curriculum()), 'csv');

        $this->assertSame('Topic One', $decoded['sections'][0]['title']);
        $this->assertSame('Lesson One', $decoded['sections'][0]['lessons'][0]['title']);
        $this->assertSame(
            'Correct answer',
            $decoded['sections'][0]['quizzes'][0]['questions'][0]['options'][0]['option_text']
        );
        $this->assertTrue($decoded['sections'][0]['quizzes'][0]['questions'][0]['options'][0]['is_correct']);
    }

    public function testRejectsUnsupportedSchemaVersions(): void
    {
        $curriculum = $this->curriculum();
        $curriculum['schema_version'] = 2;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('version is not supported');
        $this->service->encodeJson($curriculum);
    }

    public function testAllowsLocalHttpMediaUrls(): void
    {
        $curriculum = $this->curriculum();
        $curriculum['course']['thumbnail_url'] = 'http://localhost/wp-content/uploads/course.jpg';

        $decoded = $this->service->decode($this->service->encodeJson($curriculum), 'json');

        $this->assertSame('http://localhost/wp-content/uploads/course.jpg', $decoded['course']['thumbnail_url']);
    }

    public function testAcceptsJsonFilesWithUtf8Bom(): void
    {
        $json = $this->service->encodeJson($this->curriculum());

        $decoded = $this->service->decode("\xEF\xBB\xBF" . $json, 'json');

        $this->assertSame('Course One', $decoded['course']['title']);
    }

    public function testRejectsUnsafeMediaSchemesAndOversizedFiles(): void
    {
        $curriculum = $this->curriculum();
        $curriculum['course']['thumbnail_url'] = 'javascript:alert(1)';
        try {
            $this->service->encodeJson($curriculum);
            $this->fail('Unsafe media URLs must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('HTTP or HTTPS', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('5 MB or smaller');
        $this->service->decode(str_repeat('x', 5 * 1024 * 1024 + 1), 'json');
    }

    public function testRejectsCsvRowsThatReferenceUnknownTopics(): void
    {
        $csv = implode("\n", [
            '"row_type","topic_key","title","description","excerpt","content","sort_order","status","pricing_mode","price","drip_enabled","drip_delay_days","video_provider","video_url","video_media_url","materials_json","featured_image_url","preview_video_provider","preview_video_url","preview_video_media_url","pass_percentage","attempt_limit","questions_json","cert_enabled"',
            '"course","","Course","","","","","","free","0","","","","","","","","","","","","","","0"',
            '"lesson","missing-topic","Lesson","","","Content","1","draft","inherit","0","0","0","","","","[]","","","","","","","",""',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('refers to a topic that has not been defined');
        $this->service->decode($csv, 'csv');
    }

    /**
     * @return array<string, mixed>
     */
    private function curriculum(): array
    {
        return [
            'format' => 'wp-academy-curriculum',
            'schema_version' => 1,
            'course' => [
                'title' => 'Course One',
                'description' => 'Course description',
                'excerpt' => 'Short summary',
                'pricing_mode' => 'free',
                'price' => 0.0,
                'thumbnail_url' => 'https://academy.test/course.jpg',
                'preview_video_provider' => 'youtube',
                'preview_video_url' => 'https://youtube.com/watch?v=abc123',
                'preview_video_media_url' => '',
                'cert_enabled' => false,
            ],
            'sections' => [
                [
                    'title' => 'Topic One',
                    'description' => 'Topic description',
                    'sort_order' => 1,
                    'featured_image_url' => 'https://academy.test/topic.jpg',
                    'preview_video_provider' => '',
                    'preview_video_url' => '',
                    'preview_video_media_url' => '',
                    'lessons' => [
                        [
                            'title' => 'Lesson One',
                            'content' => 'Lesson notes',
                            'status' => 'draft',
                            'sort_order' => 1,
                            'pricing_mode' => 'inherit',
                            'price' => 0.0,
                            'drip_enabled' => false,
                            'drip_delay_days' => 0,
                            'video_provider' => '',
                            'video_url' => '',
                            'video_media_url' => '',
                            'materials' => [
                                ['url' => 'https://academy.test/handout.pdf', 'title' => 'Handout'],
                            ],
                        ],
                    ],
                    'quizzes' => [
                        [
                            'title' => 'Quiz One',
                            'sort_order' => 1,
                            'pass_percentage' => 80,
                            'attempt_limit' => null,
                            'questions' => [
                                [
                                    'question_type' => 'single_choice',
                                    'question_text' => 'Which answer is correct?',
                                    'points' => 1,
                                    'options' => [
                                        ['option_text' => 'Correct answer', 'is_correct' => true],
                                        ['option_text' => 'Incorrect answer', 'is_correct' => false],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
