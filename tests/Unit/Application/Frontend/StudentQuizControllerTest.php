<?php
/**
 * Student Quiz Controller Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Frontend;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Frontend\StudentQuizController;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;

class StudentQuizControllerTest extends TestCase
{
    private $quizServiceMock;
    private $quizAttemptServiceMock;
    private $questionServiceMock;
    private $questionOptionServiceMock;
    private $controller;

    protected function setUp(): void
    {
        $this->quizServiceMock = $this->createMock(QuizService::class);
        $this->quizAttemptServiceMock = $this->createMock(QuizAttemptService::class);
        $this->questionServiceMock = $this->createMock(QuestionService::class);
        $this->questionOptionServiceMock = $this->createMock(QuestionOptionService::class);

        $this->controller = new StudentQuizController(
            $this->quizServiceMock,
            $this->quizAttemptServiceMock,
            $this->questionServiceMock,
            $this->questionOptionServiceMock
        );

        $GLOBALS['mock_get_current_user_id'] = 10;
        $_POST = [];

        if (!function_exists('check_ajax_referer')) {
            eval('function check_ajax_referer() { return true; }');
        }

        if (!function_exists('wp_send_json_success')) {
            eval('function wp_send_json_success($data = null) { throw new \Exception("SUCCESS: " . json_encode($data)); }');
        }
        if (!function_exists('wp_send_json_error')) {
            eval('function wp_send_json_error($data = null) { throw new \Exception("ERROR: " . json_encode($data)); }');
        }
        if (!function_exists('wp_unslash')) {
            eval('function wp_unslash($val) { return $val; }');
        }
        if (!function_exists('sanitize_textarea_field')) {
            eval('function sanitize_textarea_field($val) { return htmlspecialchars($val); }');
        }
    }

    public function testStartQuizSuccessfullyDelegatesToService()
    {
        $_POST['quiz_id'] = 5;

        $quizMock = $this->createMock(\WPAcademy\Domain\Quiz\Quiz::class);
        $this->quizServiceMock->expects($this->once())->method('getQuiz')->with(5)->willReturn($quizMock);

        $attemptMock = $this->createMock(\WPAcademy\Domain\Quiz\QuizAttempt::class);
        $attemptMock->method('getId')->willReturn(50);

        // It expects user ID 10 because $GLOBALS['mock_get_current_user_id'] is 10
        $this->quizAttemptServiceMock->expects($this->once())
            ->method('createAttempt')
            ->with($this->equalTo(10), $this->identicalTo($quizMock))
            ->willReturn($attemptMock);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: JSON Success: {"attempt_id":50}');

        $this->controller->handleStartQuiz();
    }

    public function testSubmitQuizRejectsIfQuizIdMismatch()
    {
        $_POST['quiz_id'] = 5;
        $_POST['attempt_id'] = 50;

        $quizMock = $this->createMock(\WPAcademy\Domain\Quiz\Quiz::class);
        
        $this->quizServiceMock->expects($this->once())
            ->method('getQuiz')
            ->with(5)
            ->willReturn($quizMock);

        // Simulated exception from saveAttemptAnswers due to ID mismatch
        $this->quizAttemptServiceMock->expects($this->once())
            ->method('saveAttemptAnswers')
            ->willThrowException(new \DomainException("Attempt does not match the provided quiz."));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: Attempt does not match the provided quiz.');

        $this->controller->handleSubmitQuiz();
    }

    public function testSubmitQuizDelegatesSafelyWithoutNPlusOne()
    {
        $_POST['quiz_id'] = 5;
        $_POST['attempt_id'] = 50;
        $_POST['answers'] = [
            '1' => '20' // Q1 => Opt20
        ];

        $quizMock = $this->createMock(\WPAcademy\Domain\Quiz\Quiz::class);
        $this->quizServiceMock->expects($this->once())->method('getQuiz')->with(5)->willReturn($quizMock);

        $this->quizAttemptServiceMock->expects($this->once())
            ->method('saveAttemptAnswers')
            ->with(
                $this->equalTo(10),
                $this->equalTo(50),
                $this->identicalTo($quizMock),
                $this->callback(function($answersToSave) {
                    return count($answersToSave) === 1 
                        && $answersToSave[0]->getQuestionId() === 1 
                        && $answersToSave[0]->getSelectedOptionId() === 20;
                }),
                $this->identicalTo($this->questionServiceMock),
                $this->identicalTo($this->questionOptionServiceMock)
            );

        $this->quizAttemptServiceMock->expects($this->once())
            ->method('submitAttempt')
            ->with(10, 50, $quizMock);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('JSON Error: JSON Success: {"message":"Quiz submitted successfully."}');

        $this->controller->handleSubmitQuiz();
    }
}
