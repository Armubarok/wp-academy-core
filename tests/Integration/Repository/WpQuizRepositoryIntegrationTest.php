<?php
/**
 * WpQuizRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Quiz\WpQuizRepository;
use WPAcademy\Domain\Quiz\Quiz;

class WpQuizRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpQuizRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        $this->repository = new WpQuizRepository();
    }

    public function testCreatePersistsToDatabase()
    {
        $quiz = new Quiz(
            999999, // Fake ID
            1, // Section ID
            80, // Pass percentage
            3, // Attempt limit
            1 // Sort order
        );

        $savedQuiz = $this->repository->create($quiz);
        
        $this->assertGreaterThan(0, $savedQuiz->getId());
        $this->assertNotSame(999999, $savedQuiz->getId());

        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID = %d", $savedQuiz->getId()));
        $this->assertNotNull($row);
        $this->assertSame('wp_academy_quiz', $row->post_type);

        $sectionId = get_post_meta($savedQuiz->getId(), '_wp_academy_section_id', true);
        $passPercentage = get_post_meta($savedQuiz->getId(), '_wp_academy_pass_percentage', true);
        $attemptLimit = get_post_meta($savedQuiz->getId(), '_wp_academy_attempt_limit', true);
        $sortOrder = get_post_meta($savedQuiz->getId(), '_wp_academy_sort_order', true);

        $this->assertEquals(1, $sectionId);
        $this->assertEquals(80, $passPercentage);
        $this->assertEquals(3, $attemptLimit);
        $this->assertEquals(1, $sortOrder);
    }
    
    public function testFindByIdReturnsQuiz()
    {
        $postId = $this->factory->post->create([
            'post_type' => 'wp_academy_quiz',
            'post_title' => 'Factory Quiz'
        ]);
        
        update_post_meta($postId, '_wp_academy_section_id', 2);
        update_post_meta($postId, '_wp_academy_pass_percentage', 70);
        update_post_meta($postId, '_wp_academy_attempt_limit', 5);
        update_post_meta($postId, '_wp_academy_sort_order', 2);
        
        $quiz = $this->repository->findById($postId);
        
        $this->assertNotNull($quiz);
        $this->assertSame($postId, $quiz->getId());
        $this->assertSame(2, $quiz->getSectionId());
        $this->assertSame(70, $quiz->getPassPercentage());
        $this->assertSame(5, $quiz->getAttemptLimit());
        $this->assertSame(2, $quiz->getSortOrder());
    }

    public function testFindBySectionIdReturnsQuizzes()
    {
        $sectionId = 10;
        
        $postId1 = $this->factory->post->create(['post_type' => 'wp_academy_quiz']);
        update_post_meta($postId1, '_wp_academy_section_id', $sectionId);
        update_post_meta($postId1, '_wp_academy_pass_percentage', 60);
        
        $postId2 = $this->factory->post->create(['post_type' => 'wp_academy_quiz']);
        update_post_meta($postId2, '_wp_academy_section_id', $sectionId);
        update_post_meta($postId2, '_wp_academy_pass_percentage', 60);
        
        // Unrelated section quiz
        $postId3 = $this->factory->post->create(['post_type' => 'wp_academy_quiz']);
        update_post_meta($postId3, '_wp_academy_section_id', 99);
        update_post_meta($postId3, '_wp_academy_pass_percentage', 60);
        
        $quizzes = $this->repository->findBySectionId($sectionId);
        
        $this->assertCount(2, $quizzes);
        $ids = array_map(fn($q) => $q->getId(), $quizzes);
        $this->assertContains($postId1, $ids);
        $this->assertContains($postId2, $ids);
        $this->assertNotContains($postId3, $ids);
    }

    public function testUpdateModifiesDatabase()
    {
        $postId = $this->factory->post->create(['post_type' => 'wp_academy_quiz']);
        update_post_meta($postId, '_wp_academy_section_id', 1);
        update_post_meta($postId, '_wp_academy_pass_percentage', 50);
        
        $quiz = new Quiz(
            $postId,
            1,
            90,
            2,
            3
        );
        
        $this->repository->update($quiz);
        
        $passPercentage = get_post_meta($postId, '_wp_academy_pass_percentage', true);
        $attemptLimit = get_post_meta($postId, '_wp_academy_attempt_limit', true);
        
        $this->assertEquals(90, $passPercentage);
        $this->assertEquals(2, $attemptLimit);
    }

}
