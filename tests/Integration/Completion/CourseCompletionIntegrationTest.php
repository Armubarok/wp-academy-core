<?php
/**
 * Course Completion Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Completion;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Infrastructure\Progress\WpdbProgressRepository;
use WPAcademy\Infrastructure\Completion\WpdbCompletionRepository;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Section\Section;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;

class CourseCompletionIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        if (!function_exists('get_post')) {
            eval('function get_post($id) { global $mockPosts; return $mockPosts[$id] ?? null; }');
            eval('function get_post_meta($id, $key, $single) { global $mockPostMeta; return $mockPostMeta[$id][$key] ?? null; }');
        }
    }

    private function createMockWpdb()
    {
        $mock = $this->getMockBuilder(\wpdb::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['insert', 'update', 'get_row', 'get_results', 'prepare'])
            ->getMock();

        $mock->prefix = 'wp_';
        $mock->insert_id = 999;
        
        $mock->method('prepare')->willReturnCallback(function($query) { return $query; });

        return $mock;
    }

    public function testIntegrationFlow()
    {
        $wpdb = $this->createMockWpdb();
        
        // Setup Wpdb Mocks
        $wpdb->method('insert')->willReturn(1);
        
        // Progress Repo will return progress if queried
        $progress1 = Progress::createNew(1, 201); $progress1->complete();
        $progress2 = Progress::createNew(1, 202); $progress2->complete();
        $progress3 = Progress::createNew(1, 203); $progress3->updateProgress(50); // Not complete yet
        
        // First completion eval: completion repo returns null
        $wpdb->method('get_row')->willReturnCallback(function($q, $type) use ($progress1, $progress2, $progress3) {
            if (strpos((string)$q, 'academy_progress') !== false) {
                if (strpos((string)$q, '201') !== false) return $this->progToRow($progress1);
                if (strpos((string)$q, '202') !== false) return $this->progToRow($progress2);
                if (strpos((string)$q, '203') !== false) return $this->progToRow($progress3);
            }
            return null; // For completions
        });

        $wpdb->method('get_results')->willReturnCallback(function($q, $type) use ($progress1, $progress2, $progress3) {
            return [
                $this->progToRow($progress1),
                $this->progToRow($progress2),
                $this->progToRow($progress3)
            ];
        });

        $progressRepo = new WpdbProgressRepository($wpdb);
        $completionRepo = new WpdbCompletionRepository($wpdb);
        
        // Mock Structure
        $resolver = $this->createMock(ContentStructureResolver::class);
        $section = new Section(100, 'Section 1', null, 1, null, null, 100);
        $resolver->method('getSectionsForCourse')->willReturn([$section]);
        $resolver->method('getLessonsForSections')->willReturn([
            100 => [201, 202, 203]
        ]);
        
        $accessManager = $this->createMock(AccessManager::class);
        $progressService = new ProgressService($progressRepo, $accessManager);
        $service = new CourseCompletionService($resolver, $progressService, $completionRepo);
        
        // 1. Evaluate with 2/3 complete
        $result = $service->evaluateCourseCompletion(1, 100);
        $this->assertNull($result);
        
        // 2. Complete the third lesson
        $progress3->complete();
        
        // 3. Evaluate again (now 3/3)
        $resultComplete = $service->evaluateCourseCompletion(1, 100);
        
        $this->assertNotNull($resultComplete);
        $this->assertEquals(1, $resultComplete->getUserId());
        $this->assertEquals(100, $resultComplete->getCourseId());
        $this->assertEquals(999, $resultComplete->getId()); // from insert_id mock
    }
    
    private function progToRow(Progress $p) {
        return [
            'id' => $p->getId() ?? rand(1,100),
            'user_id' => $p->getUserId(),
            'lesson_id' => $p->getLessonId(),
            'progress_percent' => $p->getProgressPercent(),
            'started_at' => $p->getStartedAt()->format('Y-m-d H:i:s'),
            'last_accessed_at' => $p->getLastAccessedAt()->format('Y-m-d H:i:s'),
            'completed_at' => $p->getCompletedAt() ? $p->getCompletedAt()->format('Y-m-d H:i:s') : null,
            'created_at' => $p->getCreatedAt()->format('Y-m-d H:i:s'),
            'updated_at' => $p->getUpdatedAt()->format('Y-m-d H:i:s'),
        ];
    }
}
