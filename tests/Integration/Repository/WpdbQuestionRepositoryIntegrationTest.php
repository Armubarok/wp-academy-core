<?php
/**
 * WpdbQuestionRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Quiz\WpdbQuestionRepository;
use WPAcademy\Domain\Quiz\Question;

class WpdbQuestionRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpdbQuestionRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $this->repository = new WpdbQuestionRepository($wpdb);
    }

    public function testCreatePersistsToDatabase()
    {
        $question = new Question(
            1, // Fake ID
            1, // Quiz ID
            'multiple_choice',
            'What is WordPress?',
            10,
            1
        );

        // This should fail naturally because WpdbQuestionRepository uses wp_wp_academy_questions
        // which does not exist. We do not use expectException to let it fail in the test suite as an error.
        $id = $this->repository->create($question);
        
        $this->assertGreaterThan(0, $id);

        global $wpdb;
        // The table it writes to is supposed to be wp_academy_questions, but it uses wp_wp_academy_questions.
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}academy_questions WHERE id = %d", $id));
        $this->assertNotNull($row);
    }
}
