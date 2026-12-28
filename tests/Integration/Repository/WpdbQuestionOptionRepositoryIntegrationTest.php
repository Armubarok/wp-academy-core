<?php
/**
 * WpdbQuestionOptionRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionOptionRepository;
use WPAcademy\Domain\Quiz\QuestionOption;

class WpdbQuestionOptionRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbQuestionOptionRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbQuestionOptionRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $option = new QuestionOption(
            1, // Fake ID
            1, // Question ID
            'A Content Management System',
            true, // isCorrect
            1 // sortOrder
        );

        $id = $this->repository->create($option);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_question_options WHERE id = %d", $id));
        $this->assertNotNull($row);
        $this->assertEquals(1, $row->question_id);
        $this->assertSame('A Content Management System', $row->option_text);
        $this->assertEquals(1, $row->is_correct);
        $this->assertEquals(1, $row->sort_order);
    }
    
    public function testFindByIdReturnsOption()
    {
        global $wpdb;
        $wpdb->insert("{$wpdb->prefix}academy_question_options", [
            'question_id' => 3,
            'option_text' => 'Factory Option',
            'is_correct' => 0,
            'sort_order' => 5,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $option = $this->repository->findById($id);
        
        $this->assertNotNull($option);
        $this->assertSame($id, $option->getId());
        $this->assertSame(3, $option->getQuestionId());
        $this->assertSame('Factory Option', $option->getOptionText());
        $this->assertFalse($option->isCorrect());
        $this->assertSame(5, $option->getSortOrder());
    }

    public function testFindByQuestionIdReturnsOptionsOrdered()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_question_options";
        
        $wpdb->insert($table, ['question_id' => 10, 'option_text' => 'O1', 'is_correct' => 1, 'sort_order' => 3, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id1 = $wpdb->insert_id;
        
        $wpdb->insert($table, ['question_id' => 10, 'option_text' => 'O2', 'is_correct' => 0, 'sort_order' => 1, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        $id2 = $wpdb->insert_id;
        
        // Unrelated question
        $wpdb->insert($table, ['question_id' => 99, 'option_text' => 'O3', 'is_correct' => 0, 'sort_order' => 0, 'created_at' => current_time('mysql'), 'updated_at' => current_time('mysql')]);
        
        $options = $this->repository->findByQuestionId(10);
        
        $this->assertCount(2, $options);
        
        // Ordered by sort_order ASC
        $this->assertSame($id2, $options[0]->getId());
        $this->assertSame($id1, $options[1]->getId());
    }

    public function testUpdateModifiesDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_question_options";
        
        $wpdb->insert($table, [
            'question_id' => 5,
            'option_text' => 'Old Text',
            'is_correct' => 0,
            'sort_order' => 1,
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql')
        ]);
        
        $id = $wpdb->insert_id;
        
        $option = new QuestionOption(
            $id,
            5,
            'New Text',
            true,
            2
        );
        
        $this->repository->update($option);
        
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id));
        
        $this->assertSame('New Text', $row->option_text);
        $this->assertEquals(1, $row->is_correct);
        $this->assertEquals(2, $row->sort_order);
    }

    public function testDeleteRemovesFromDatabase()
    {
        global $wpdb;
        $table = "{$wpdb->prefix}academy_question_options";
        
        $wpdb->insert($table, [
            'question_id' => 1,
            'option_text' => 'Text',
            'is_correct' => 1,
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
