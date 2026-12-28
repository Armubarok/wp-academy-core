<?php
/**
 * Student Quiz Controller.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Domain\Quiz\QuizAttemptAnswer;

class StudentQuizController
{
    private QuizService $quizService;
    private QuizAttemptService $quizAttemptService;
    private QuestionService $questionService;
    private QuestionOptionService $questionOptionService;

    public function __construct(
        QuizService $quizService,
        QuizAttemptService $quizAttemptService,
        QuestionService $questionService,
        QuestionOptionService $questionOptionService
    ) {
        $this->quizService = $quizService;
        $this->quizAttemptService = $quizAttemptService;
        $this->questionService = $questionService;
        $this->questionOptionService = $questionOptionService;
    }

    public function init(): void
    {
        add_action('wp_ajax_wp_academy_start_quiz', [$this, 'handleStartQuiz']);
        add_action('wp_ajax_wp_academy_submit_quiz', [$this, 'handleSubmitQuiz']);
    }

    public function handleStartQuiz(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_send_json_error(['message' => 'Method not allowed.'], 405);
        }

        check_ajax_referer('wp_academy_quiz_mutation', 'nonce');

        $userId = get_current_user_id();
        if ($userId <= 0) {
            wp_send_json_error(['message' => 'Unauthorized'], 401);
        }

        $quizId = isset($_POST['quiz_id']) ? (int) $_POST['quiz_id'] : 0;
        // Ignored: $courseId = isset($_POST['course_id']) ? (int) $_POST['course_id'] : 0;

        try {
            $quiz = $this->quizService->getQuiz($quizId);
            $attempt = $this->quizAttemptService->createAttempt($userId, $quiz);

            wp_send_json_success([
                'attempt_id' => $attempt->getId()
            ]);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function handleSubmitQuiz(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_send_json_error(['message' => 'Method not allowed.'], 405);
        }

        check_ajax_referer('wp_academy_quiz_mutation', 'nonce');

        $userId = get_current_user_id();
        if ($userId <= 0) {
            wp_send_json_error(['message' => 'Unauthorized'], 401);
        }

        $quizId = isset($_POST['quiz_id']) ? (int) $_POST['quiz_id'] : 0;
        $attemptId = isset($_POST['attempt_id']) ? (int) $_POST['attempt_id'] : 0;
        $rawAnswers = isset($_POST['answers']) && is_array($_POST['answers']) ? wp_unslash($_POST['answers']) : [];

        try {
            // Attempt is resolved and validated in saveAttemptAnswers
            $quiz = $this->quizService->getQuiz($quizId);
            
            // Build the QuizAttemptAnswer array without assuming structural validity
            // Structural validity (does question belong to quiz? does option belong to question?)
            // will be strictly verified inside saveAttemptAnswers before persistence.
            $answersToSave = [];
            
            foreach ($rawAnswers as $qIdStr => $submittedVal) {
                $qId = (int) $qIdStr;
                $optId = is_numeric($submittedVal) ? (int) $submittedVal : null;
                $answerText = is_string($submittedVal) ? sanitize_textarea_field($submittedVal) : null;
                
                $answersToSave[] = new QuizAttemptAnswer(
                    0,
                    $attemptId,
                    $qId,
                    $optId,
                    $answerText,
                    0, // Server-side scoring updates these later
                    false
                );
            }

            // Save answers and submit
            $this->quizAttemptService->saveAttemptAnswers($userId, $attemptId, $quiz, $answersToSave, $this->questionService, $this->questionOptionService);
            $this->quizAttemptService->submitAttempt($userId, $attemptId, $quiz);

            wp_send_json_success(['message' => 'Quiz submitted successfully.']);
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }
}
