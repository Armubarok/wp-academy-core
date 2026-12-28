<?php
/**
 * WpdbSectionRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Section\WpdbSectionRepository;
use WPAcademy\Domain\Section\Section;

class WpdbSectionRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbSectionRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $wpdb->query("TRUNCATE TABLE {$wpdb->prefix}academy_sections");
        $this->repository = new WpdbSectionRepository($wpdb);
    }

    public function tearDown(): void
    {
        global $wpdb;
        $wpdb->query("TRUNCATE TABLE {$wpdb->prefix}academy_sections");
        parent::tearDown();
    }

    public function testCreatePersistsToDatabase()
    {
        $section = new Section(
            1, // courseId
            'Integration Test Section',
            'Description',
            2 // sortOrder
        );

        $savedSection = $this->repository->create($section);
        
        $this->assertNotNull($savedSection->getId());
        $this->assertGreaterThan(0, $savedSection->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_sections WHERE id = %d", $savedSection->getId()));
        
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->course_id);
        $this->assertSame('Integration Test Section', $row->title);
        $this->assertSame('Description', $row->description);
        $this->assertEquals(2, $row->sort_order);
    }

    public function testFindReturnsSection()
    {
        global $wpdb;
        $wpdb->insert("{$wpdb->prefix}academy_sections", [
            'course_id' => 3,
            'title' => 'Factory Section',
            'description' => 'Factory Desc',
            'sort_order' => 5,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $section = $this->repository->find($id);
        
        $this->assertNotNull($section);
        $this->assertSame($id, $section->getId());
        $this->assertSame(3, $section->getCourseId());
        $this->assertSame('Factory Section', $section->getTitle());
        $this->assertSame('Factory Desc', $section->getDescription());
        $this->assertSame(5, $section->getSortOrder());
    }

    public function testFindByCourseReturnsSectionsOrdered()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_sections";
        
        $wpdb->insert($table, ['course_id' => 10, 'title' => 'S1', 'sort_order' => 3, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['course_id' => 10, 'title' => 'S2', 'sort_order' => 1, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        // Unrelated course
        $wpdb->insert($table, ['course_id' => 99, 'title' => 'S3', 'sort_order' => 0, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $sections = $this->repository->findByCourse(10);
        
        $this->assertCount(2, $sections);
        
        // Ordered by sort_order ASC
        $this->assertSame($id2, $sections[0]->getId());
        $this->assertSame($id1, $sections[1]->getId());
    }

    public function testUpdateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_sections";
        
        $wpdb->insert($table, [
            'course_id' => 5,
            'title' => 'Old Title',
            'description' => 'Old Desc',
            'sort_order' => 1,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $section = new Section(
            5,
            'New Title',
            'New Desc',
            2,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            $id
        );
        
        $this->repository->update($section);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame('New Title', $row->title);
        $this->assertSame('New Desc', $row->description);
        $this->assertEquals(2, $row->sort_order);
    }

    public function testDeleteRemovesFromDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_sections";
        
        $wpdb->insert($table, [
            'course_id' => 1,
            'title' => 'Title',
            'sort_order' => 1,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $this->repository->delete($id);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertNull($row);
    }
}
