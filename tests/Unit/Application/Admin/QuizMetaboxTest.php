<?php
/**
 * Quiz Metabox Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\QuizMetabox;
use WPAcademy\Application\Admin\InstructorAuthorization;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Domain\Quiz\Quiz;
use WPAcademy\Domain\Quiz\Question;
use WPAcademy\Domain\Quiz\QuestionOption;

class QuizMetaboxTest extends TestCase
{
    private $authorizationMock;
    private $quizServiceMock;
    private $questionServiceMock;
    private $questionRepoMock;
    private $questionOptionServiceMock;
    private $quizMetabox;

    protected function setUp(): void
    {
        $this->authorizationMock = $this->createMock(InstructorAuthorization::class);
        $this->quizServiceMock = $this->createMock(QuizService::class);
        $this->questionServiceMock = $this->createMock(QuestionService::class);
        $this->questionRepoMock = $this->createMock(QuestionRepositoryInterface::class);
        $this->questionOptionServiceMock = $this->createMock(QuestionOptionService::class);
        
        $this->quizMetabox = new QuizMetabox(
            $this->authorizationMock,
            $this->quizServiceMock,
            $this->questionServiceMock,
            $this->questionRepoMock,
            $this->questionOptionServiceMock
        );

        // Reset superglobals
        $_POST = [];

        // Mock WordPress functions if not exist
        if (!function_exists('wp_verify_nonce')) {
            eval('
                function wp_verify_nonce($nonce, $action) {
                    global $mock_wp_verify_nonce_result;
                    return $mock_wp_verify_nonce_result ?? true;
                }
            ');
        }

        if (!function_exists('wp_is_post_revision')) {
            eval('
                function wp_is_post_revision($post_id) {
                    global $mock_wp_is_post_revision_result;
                    return $mock_wp_is_post_revision_result ?? false;
                }
            ');
        }

        if (!function_exists('current_user_can')) {
            eval('
                function current_user_can($cap) {
                    global $mock_current_user_can_result;
                    return $mock_current_user_can_result ?? true;
                }
            ');
        }

        if (!function_exists('sanitize_text_field')) {
            eval('
                function sanitize_text_field($str) {
                    return $str;
                }
            ');
        }
        if (!function_exists('sanitize_textarea_field')) {
            eval('
                function sanitize_textarea_field($str) {
                    return $str;
                }
            ');
        }

        if (!function_exists('wp_unslash')) {
            eval('
                function wp_unslash($str) {
                    return $str;
                }
            ');
        }

        if (!function_exists('absint')) {
            eval('
                function absint($num) {
                    return abs((int) $num);
                }
            ');
        }
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_wp_is_post_revision_result']);
        unset($GLOBALS['mock_wp_verify_nonce_result']);
        unset($GLOBALS['mock_current_user_can_result']);
        unset($GLOBALS['mock_wp_post_meta']);
        parent::tearDown();
    }

    public function testSavePostFailsIfMissingNonce()
    {
        $_POST = [];
        $post = new \WP_Post(); $post->ID = 1;
        
        // No service methods should be called
        $this->quizServiceMock->expects($this->never())->method('updateQuiz');
        
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostFailsIfInvalidNonce()
    {
        global $mock_wp_verify_nonce_result;
        $_POST['wp_academy_quiz_nonce'] = 'badnonce';
        $mock_wp_verify_nonce_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->quizServiceMock->expects($this->never())->method('updateQuiz');
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostFailsIfRevision()
    {
        global $mock_wp_is_post_revision_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_wp_is_post_revision_result = true;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->quizServiceMock->expects($this->never())->method('updateQuiz');
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostFailsIfNoCapability()
    {
        global $mock_current_user_can_result, $mock_wp_verify_nonce_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = false;
        
        $post = new \WP_Post(); $post->ID = 1;
        $this->quizServiceMock->expects($this->never())->method('updateQuiz');
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostFailsIfSectionUnauthorized()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $_POST['wp_academy_section_id'] = '10';
        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize')
            ->willThrowException(new \Exception("Not authorized"));
            
        $post = new \WP_Post(); $post->ID = 1;
        $this->quizServiceMock->expects($this->never())->method('updateQuiz');
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostPersistsQuizConfiguration()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $_POST['wp_academy_section_id'] = '10';
        $_POST['wp_academy_pass_percentage'] = '75';
        $_POST['wp_academy_attempt_limit'] = '3';
        $_POST['wp_academy_sort_order'] = '2';

        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');
            
        $this->quizServiceMock->expects($this->once())
            ->method('getQuiz')
            ->willReturn(new Quiz(1, 10, 80, 5, 1));
            
        $this->quizServiceMock->expects($this->once())
            ->method('updateQuiz')
            ->with(1, 10, 75, 3, 2);

        $post = new \WP_Post(); $post->ID = 1;
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostDeletesAuthorizedQuestion()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $_POST['wp_academy_section_id'] = '10';
        $_POST['wp_academy_delete_questions'] = ['42'];

        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');

        $this->quizServiceMock->method('getQuiz')->willReturn(new Quiz(1, 10, 80, 5, 1));
        
        $q = new Question(42, 1, 'true_false', 'Is it?', 10, 1);
        $this->questionServiceMock->expects($this->once())
            ->method('getQuestion')
            ->with(42)
            ->willReturn($q);
            
        $this->questionServiceMock->expects($this->once())
            ->method('deleteQuestion')
            ->with(42);

        $post = new \WP_Post(); $post->ID = 1;
        $this->quizMetabox->savePost(1, $post);
    }

    public function testSavePostIgnoresQuestionDeletionFromAnotherQuiz()
    {
        global $mock_wp_verify_nonce_result, $mock_current_user_can_result;
        $_POST['wp_academy_quiz_nonce'] = 'goodnonce';
        $_POST['wp_academy_section_id'] = '10';
        $_POST['wp_academy_delete_questions'] = ['42'];

        $mock_wp_verify_nonce_result = true;
        $mock_current_user_can_result = true;

        $this->authorizationMock->expects($this->once())
            ->method('authorize');

        $this->quizServiceMock->method('getQuiz')->willReturn(new Quiz(1, 10, 80, 5, 1));
        
        $q = new Question(42, 999, 'true_false', 'Is it?', 10, 1); // belongs to quiz 999
        $this->questionServiceMock->expects($this->once())
            ->method('getQuestion')
            ->with(42)
            ->willReturn($q);
            
        // Must NOT delete
        $this->questionServiceMock->expects($this->never())->method('deleteQuestion');

        $post = new \WP_Post(); $post->ID = 1;
        $this->quizMetabox->savePost(1, $post);
    }
}
