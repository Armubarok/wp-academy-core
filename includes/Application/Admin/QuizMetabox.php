<?php
/**
 * Quiz Metaboxes.
 *
 * @package WPAcademy\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Application\Admin;

use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuestionOptionService;
use WPAcademy\Domain\Quiz\QuestionRepositoryInterface;

use WPAcademy\Application\Section\SectionService;

class QuizMetabox
{
    private const POST_TYPE = 'wp_academy_quiz';
    private const NONCE_ACTION = 'wp_academy_quiz_metabox_save';
    private const NONCE_NAME = 'wp_academy_quiz_nonce';

    private InstructorAuthorization $authorization;
    private QuizService $quizService;
    private QuestionService $questionService;
    private QuestionRepositoryInterface $questionRepo;
    private QuestionOptionService $questionOptionService;
    private ?SectionService $sectionService;

    public function __construct(
        InstructorAuthorization $authorization,
        QuizService $quizService,
        QuestionService $questionService,
        QuestionRepositoryInterface $questionRepo,
        QuestionOptionService $questionOptionService,
        ?SectionService $sectionService = null
    ) {
        $this->authorization = $authorization;
        $this->quizService = $quizService;
        $this->questionService = $questionService;
        $this->questionRepo = $questionRepo;
        $this->questionOptionService = $questionOptionService;
        $this->sectionService = $sectionService;
    }

    /**
     * Initialize WordPress hooks.
     *
     * @return void
     */
    public function init(): void
    {
        add_action('add_meta_boxes', [$this, 'addMetaBoxes']);
        add_action('save_post_' . self::POST_TYPE, [$this, 'savePost'], 10, 2);
        add_action('admin_notices', [$this, 'renderSavedNotices']);
    }

    public function renderSavedNotices(): void
    {
        if (!function_exists('get_transient') || !function_exists('get_current_user_id')) {
            return;
        }
        $key = 'wpa_quiz_notice_' . get_current_user_id();
        $message = get_transient($key);
        if (is_string($message) && $message !== '') {
            delete_transient($key);
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html($message) . '</p></div>';
        }
    }

    private function queueErrorNotice(string $message): void
    {
        if (function_exists('set_transient') && function_exists('get_current_user_id')) {
            set_transient('wpa_quiz_notice_' . get_current_user_id(), $message, 60);
        }
    }

    /**
     * Register metaboxes.
     *
     * @return void
     */
    public function addMetaBoxes(): void
    {
        add_meta_box(
            'wp_academy_quiz_settings',
            esc_html__('Quiz Settings', 'wp-academy-core'),
            [$this, 'renderSettingsMetabox'],
            self::POST_TYPE,
            'normal',
            'high'
        );

        add_meta_box(
            'wp_academy_quiz_questions',
            esc_html__('Quiz Questions', 'wp-academy-core'),
            [$this, 'renderQuestionsMetabox'],
            self::POST_TYPE,
            'normal',
            'default'
        );
    }

    /**
     * Render Quiz Settings metabox.
     *
     * @param \WP_Post $post
     */
    public function renderSettingsMetabox(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        try {
            $quiz = $this->quizService->getQuiz($post->ID);
        } catch (\Exception $e) {
            // New quiz or not found. Default values.
            $quiz = null;
        }

        $sectionId = $quiz ? $quiz->getSectionId() : 0;
        $passPercentage = $quiz ? $quiz->getPassPercentage() : 80;
        if ($quiz && $sectionId === 0 && $passPercentage === 0) {
            $passPercentage = 80;
        }
        $attemptLimit = $quiz ? $quiz->getAttemptLimit() : '';
        $sortOrder = ($quiz && $quiz->getSortOrder() > 0) ? $quiz->getSortOrder() : 1;

        // Fetch courses and sections for dropdown if SectionService available
        $sectionsByCourse = [];
        if ($this->sectionService !== null) {
            $queryArgs = [
                'post_type'      => 'wp_academy_course',
                'post_status'    => ['publish', 'draft'],
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            ];
            if (!current_user_can('edit_others_academy_courses')) {
                $queryArgs['author'] = get_current_user_id();
            }
            $courses = get_posts($queryArgs);
            foreach ($courses as $c) {
                $cSecs = $this->sectionService->getSectionsByCourse($c->ID);
                if (!empty($cSecs)) {
                    $sectionsByCourse[$c->ID] = [
                        'course_title' => $c->post_title,
                        'sections'     => $cSecs,
                    ];
                }
            }
        }

        ?>
        <table class="form-table">
            <tr>
                <th><label for="wp_academy_section_id"><?php esc_html_e('Curriculum Section', 'wp-academy-core'); ?></label></th>
                <td>
                    <?php if (!empty($sectionsByCourse)): ?>
                        <select id="wp_academy_section_id" name="wp_academy_section_id" style="min-width: 280px;">
                            <option value="0"><?php esc_html_e('&mdash; Select Section &mdash;', 'wp-academy-core'); ?></option>
                            <?php foreach ($sectionsByCourse as $cId => $data): ?>
                                <optgroup label="<?php echo esc_attr($data['course_title']); ?>">
                                    <?php foreach ($data['sections'] as $sec): ?>
                                        <option value="<?php echo esc_attr((string) $sec->getId()); ?>" <?php selected($sectionId, $sec->getId()); ?>>
                                            <?php echo esc_html($sec->getTitle() . ' (ID: ' . $sec->getId() . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="number" id="wp_academy_section_id" name="wp_academy_section_id" value="<?php echo esc_attr((string)$sectionId); ?>" />
                    <?php endif; ?>
                    <p class="description"><?php esc_html_e('The curriculum section this quiz belongs to.', 'wp-academy-core'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="wp_academy_pass_percentage"><?php esc_html_e('Pass Percentage', 'wp-academy-core'); ?></label></th>
                <td>
                    <input type="number" id="wp_academy_pass_percentage" name="wp_academy_pass_percentage" min="0" max="100" value="<?php echo esc_attr((string)$passPercentage); ?>" />
                </td>
            </tr>
            <tr>
                <th><label for="wp_academy_attempt_limit"><?php esc_html_e('Attempt Limit', 'wp-academy-core'); ?></label></th>
                <td>
                    <input type="number" id="wp_academy_attempt_limit" name="wp_academy_attempt_limit" min="1" value="<?php echo esc_attr((string)$attemptLimit); ?>" />
                    <p class="description"><?php esc_html_e('Leave blank for unlimited attempts.', 'wp-academy-core'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="wp_academy_sort_order"><?php esc_html_e('Sort Order', 'wp-academy-core'); ?></label></th>
                <td>
                    <input type="number" id="wp_academy_sort_order" name="wp_academy_sort_order" min="1" value="<?php echo esc_attr((string)$sortOrder); ?>" />
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render Questions metabox.
     *
     * @param \WP_Post $post
     */
    public function renderQuestionsMetabox(\WP_Post $post): void
    {
        $questions = $this->questionRepo->findByQuizId($post->ID);
        
        echo '<h4>' . esc_html__('Existing Questions', 'wp-academy-core') . '</h4>';
        if (empty($questions)) {
            echo '<p>' . esc_html__('No questions found.', 'wp-academy-core') . '</p>';
        } else {
            foreach ($questions as $q) {
                $qId = $q->getId();
                echo '<div style="border:1px solid #ccc; padding:10px; margin-bottom:10px; background:#fff;">';
                echo '<input type="hidden" name="wp_academy_q_ids[]" value="' . esc_attr((string)$qId) . '" />';
                echo '<p><strong>' . esc_html__('Question Text', 'wp-academy-core') . ':</strong><br/>';
                echo '<textarea name="wp_academy_q_text[' . esc_attr((string)$qId) . ']" rows="2" style="width:100%;">' . esc_textarea($q->getQuestionText()) . '</textarea></p>';
                
                echo '<p><strong>' . esc_html__('Type', 'wp-academy-core') . ':</strong> ';
                echo '<select name="wp_academy_q_type[' . esc_attr((string)$qId) . ']">';
                echo '<option value="single_choice" ' . selected($q->getQuestionType(), 'single_choice', false) . '>' . esc_html__('Single Choice', 'wp-academy-core') . '</option>';
                echo '<option value="multiple_choice" ' . selected($q->getQuestionType(), 'multiple_choice', false) . '>' . esc_html__('Multiple Choice', 'wp-academy-core') . '</option>';
                echo '<option value="true_false" ' . selected($q->getQuestionType(), 'true_false', false) . '>' . esc_html__('True/False', 'wp-academy-core') . '</option>';
                echo '</select> ';
                
                echo '<strong>' . esc_html__('Points', 'wp-academy-core') . ':</strong> ';
                echo '<input type="number" name="wp_academy_q_points[' . esc_attr((string)$qId) . ']" value="' . esc_attr((string)$q->getPoints()) . '" min="0" style="width:60px;" /> ';
                
                echo '<strong>' . esc_html__('Sort Order', 'wp-academy-core') . ':</strong> ';
                echo '<input type="number" name="wp_academy_q_sort[' . esc_attr((string)$qId) . ']" value="' . esc_attr((string)$q->getSortOrder()) . '" style="width:60px;" />';
                echo '</p>';

                // Options
                echo '<hr style="margin:10px 0;"/>';
                echo '<strong>' . esc_html__('Options', 'wp-academy-core') . '</strong>';
                $options = $this->questionOptionService->getOptionsByQuestion($qId);
                
                if (!empty($options)) {
                    echo '<ul style="margin-top:5px;">';
                    foreach ($options as $opt) {
                        $optId = $opt->getId();
                        echo '<li style="margin-bottom:5px;">';
                        echo '<input type="hidden" name="wp_academy_opt_ids[' . esc_attr((string)$qId) . '][]" value="' . esc_attr((string)$optId) . '" />';
                        echo '<input type="text" name="wp_academy_opt_text[' . esc_attr((string)$optId) . ']" value="' . esc_attr($opt->getOptionText()) . '" style="width:50%;" /> ';
                        
                        $isMultiple = $q->getQuestionType() === 'multiple_choice';
                        $inputType = $isMultiple ? 'checkbox' : 'radio';
                        $inputName = $isMultiple ? 'wp_academy_opt_correct[' . esc_attr((string)$qId) . '][]' : 'wp_academy_opt_correct[' . esc_attr((string)$qId) . ']';
                        
                        echo '<label><input type="' . esc_attr($inputType) . '" name="' . esc_attr($inputName) . '" value="' . esc_attr((string)$optId) . '" ' . checked($opt->isCorrect(), true, false) . ' /> ' . esc_html__('Correct', 'wp-academy-core') . '</label> ';
                        
                        echo '<label style="color:#d63638; margin-left:10px;"><input type="checkbox" name="wp_academy_delete_opts[]" value="' . esc_attr((string)$optId) . '" /> ' . esc_html__('Delete Option', 'wp-academy-core') . '</label>';
                        echo '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p><em>' . esc_html__('No options yet.', 'wp-academy-core') . '</em></p>';
                }

                // Add Option
                echo '<p><input type="text" name="wp_academy_new_opt_text[' . esc_attr((string)$qId) . ']" placeholder="' . esc_attr__('New option text...', 'wp-academy-core') . '" style="width:50%;" /> ';
                $isMultiple = $q->getQuestionType() === 'multiple_choice';
                $inputType = $isMultiple ? 'checkbox' : 'radio';
                $inputName = $isMultiple ? 'wp_academy_new_opt_correct[' . esc_attr((string)$qId) . '][]' : 'wp_academy_new_opt_correct[' . esc_attr((string)$qId) . ']';
                echo '<label><input type="' . esc_attr($inputType) . '" name="' . esc_attr($inputName) . '" value="1" /> ' . esc_html__('Correct', 'wp-academy-core') . '</label></p>';

                // Delete Question
                echo '<hr style="margin:10px 0;"/>';
                echo '<label style="color:#d63638;"><input type="checkbox" name="wp_academy_delete_questions[]" value="' . esc_attr((string)$qId) . '" /> <strong>' . esc_html__('Delete this Question', 'wp-academy-core') . '</strong></label>';

                echo '</div>';
            }
        }

        echo '<h4>' . esc_html__('Add New Question', 'wp-academy-core') . '</h4>';
        ?>
        <table class="form-table">
            <tr>
                <th><label for="wp_academy_new_q_text"><?php esc_html_e('Question Text', 'wp-academy-core'); ?></label></th>
                <td><textarea id="wp_academy_new_q_text" name="wp_academy_new_q_text" rows="2" style="width:100%;"></textarea></td>
            </tr>
            <tr>
                <th><label for="wp_academy_new_q_type"><?php esc_html_e('Question Type', 'wp-academy-core'); ?></label></th>
                <td>
                    <select id="wp_academy_new_q_type" name="wp_academy_new_q_type">
                        <option value="single_choice"><?php esc_html_e('Single Choice', 'wp-academy-core'); ?></option>
                        <option value="multiple_choice"><?php esc_html_e('Multiple Choice', 'wp-academy-core'); ?></option>
                        <option value="true_false"><?php esc_html_e('True/False', 'wp-academy-core'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="wp_academy_new_q_points"><?php esc_html_e('Points', 'wp-academy-core'); ?></label></th>
                <td><input type="number" id="wp_academy_new_q_points" name="wp_academy_new_q_points" min="0" value="1" /></td>
            </tr>
            <tr>
                <th><?php esc_html_e('Initial Options', 'wp-academy-core'); ?></th>
                <td>
                    <div id="wpa-new-q-options"></div>
                    <button type="button" class="button" id="wpa-add-new-q-option"><?php esc_html_e('Add Option', 'wp-academy-core'); ?></button>
                    <p class="description"><?php esc_html_e('Add options now so the new question and its answer choices save together.', 'wp-academy-core'); ?></p>
                </td>
            </tr>
        </table>
        <script>
            (function() {
                var container = document.getElementById('wpa-new-q-options');
                var addBtn = document.getElementById('wpa-add-new-q-option');
                var typeSelect = document.getElementById('wp_academy_new_q_type');
                if (!container || !addBtn) {
                    return;
                }
                var idx = 0;
                addBtn.addEventListener('click', function() {
                    var row = document.createElement('div');
                    row.style.marginBottom = '6px';
                    var input = document.createElement('input');
                    input.type = 'text';
                    input.name = 'wp_academy_new_q_opts[' + idx + ']';
                    input.placeholder = 'Option text';
                    input.style.width = '55%';
                    var label = document.createElement('label');
                    label.style.marginLeft = '8px';
                    var check = document.createElement('input');
                    check.type = (typeSelect && typeSelect.value === 'multiple_choice') ? 'checkbox' : 'radio';
                    check.name = (typeSelect && typeSelect.value === 'multiple_choice') ? 'wp_academy_new_q_opt_correct[]' : 'wp_academy_new_q_opt_correct';
                    check.value = String(idx);
                    label.appendChild(check);
                    label.appendChild(document.createTextNode(' Correct'));
                    var removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'button-link';
                    removeBtn.style.marginLeft = '8px';
                    removeBtn.style.color = '#b32d2e';
                    removeBtn.textContent = 'Remove';
                    removeBtn.addEventListener('click', function() {
                        container.removeChild(row);
                    });
                    row.appendChild(input);
                    row.appendChild(label);
                    row.appendChild(removeBtn);
                    container.appendChild(row);
                    idx++;
                });
            })();
        </script>
        <?php
    }

    /**
     * Handle saving the Quiz metabox data.
     *
     * @param int $postId
     * @param \WP_Post $post
     * @return void
     */
    public function savePost(int $postId, \WP_Post $post): void
    {
        // 1. Verify Nonce
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME])), self::NONCE_ACTION)) {
            return;
        }

        // 2. Prevent autosave/revisions
        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($postId)) {
            return;
        }

        // 3. Check capabilities
        if (!current_user_can('edit_academy_courses')) {
            return;
        }

        // 4. Sanitize Input
        $sectionId = isset($_POST['wp_academy_section_id']) ? absint($_POST['wp_academy_section_id']) : 0;
        $passPercentage = isset($_POST['wp_academy_pass_percentage']) ? absint($_POST['wp_academy_pass_percentage']) : 80;
        $attemptLimitRaw = isset($_POST['wp_academy_attempt_limit']) ? sanitize_text_field(wp_unslash($_POST['wp_academy_attempt_limit'])) : '';
        $attemptLimit = $attemptLimitRaw === '' ? null : absint($attemptLimitRaw);
        $sortOrder = isset($_POST['wp_academy_sort_order']) ? absint($_POST['wp_academy_sort_order']) : 1;

        if ($sectionId <= 0) {
            // Persist default sort order and pass percentage notice cleanly after redirect.
            $this->queueErrorNotice('Select a Curriculum Section before saving quiz settings.');
            return;
        }

        // 5. Authorize via Section ownership (resolves to Course)
        try {
            $this->authorization->authorize($sectionId, 'wp_academy_section');
        } catch (\Exception $e) {
            $this->queueErrorNotice('Unauthorized section selection.');
            return;
        }

        // 6. Persist Quiz Settings via QuizService
        try {
            $this->quizService->getQuiz($postId);
            $this->quizService->updateQuiz($postId, $sectionId, $passPercentage, $attemptLimit, $sortOrder);
        } catch (\RuntimeException $e) {
            try {
                $this->quizService->updateQuiz($postId, $sectionId, $passPercentage, $attemptLimit, $sortOrder);
            } catch (\Exception $updateEx) {
                // Ignore for now, let repository create/update meta natively if needed
            }
        }

        // 7. Update Existing Questions
        if (isset($_POST['wp_academy_q_ids']) && is_array($_POST['wp_academy_q_ids'])) {
            foreach ($_POST['wp_academy_q_ids'] as $qIdRaw) {
                $qId = absint($qIdRaw);
                if ($qId > 0) {
                    try {
                        $q = $this->questionService->getQuestion($qId);
                        if ($q->getQuizId() === $postId) {
                            $qText = isset($_POST['wp_academy_q_text'][$qId]) ? sanitize_textarea_field(wp_unslash($_POST['wp_academy_q_text'][$qId])) : $q->getQuestionText();
                            $qType = isset($_POST['wp_academy_q_type'][$qId]) ? sanitize_text_field(wp_unslash($_POST['wp_academy_q_type'][$qId])) : $q->getQuestionType();
                            $qPoints = isset($_POST['wp_academy_q_points'][$qId]) ? absint($_POST['wp_academy_q_points'][$qId]) : $q->getPoints();
                            $qSort = isset($_POST['wp_academy_q_sort'][$qId]) ? absint($_POST['wp_academy_q_sort'][$qId]) : $q->getSortOrder();
                            
                            $this->questionService->updateQuestion($qId, $postId, $qType, $qText, $qPoints, $qSort);

                            // Update Existing Options for this question
                            if (isset($_POST['wp_academy_opt_ids'][$qId]) && is_array($_POST['wp_academy_opt_ids'][$qId])) {
                                $correctRaw = $_POST['wp_academy_opt_correct'][$qId] ?? [];
                                $correctArray = is_array($correctRaw) ? array_map('absint', $correctRaw) : [absint($correctRaw)];
                                
                                foreach ($_POST['wp_academy_opt_ids'][$qId] as $optIdRaw) {
                                    $optId = absint($optIdRaw);
                                    if ($optId > 0) {
                                        try {
                                            $opt = $this->questionOptionService->getOption($optId);
                                            if ($opt->getQuestionId() === $qId) {
                                                $optText = isset($_POST['wp_academy_opt_text'][$optId]) ? sanitize_text_field(wp_unslash($_POST['wp_academy_opt_text'][$optId])) : $opt->getOptionText();
                                                $isCorrect = in_array($optId, $correctArray, true);
                                                
                                                $this->questionOptionService->updateOption($optId, $qId, $optText, $isCorrect, $opt->getSortOrder());
                                            }
                                        } catch (\Exception $e) {}
                                    }
                                }
                            }

                            // Add New Option for this question
                            $newOptText = isset($_POST['wp_academy_new_opt_text'][$qId]) ? sanitize_text_field(wp_unslash($_POST['wp_academy_new_opt_text'][$qId])) : '';
                            if (!empty($newOptText)) {
                                $newOptCorrectRaw = $_POST['wp_academy_new_opt_correct'][$qId] ?? [];
                                $isCorrect = !empty($newOptCorrectRaw); // either array with '1' or string '1'
                                try {
                                    $this->questionOptionService->createOption($qId, $newOptText, $isCorrect, 99);
                                } catch (\Exception $e) {}
                            }
                        }
                    } catch (\Exception $e) {}
                }
            }
        }

        // 8. Handle Option Deletions
        if (isset($_POST['wp_academy_delete_opts']) && is_array($_POST['wp_academy_delete_opts'])) {
            foreach ($_POST['wp_academy_delete_opts'] as $optIdRaw) {
                $optId = absint($optIdRaw);
                if ($optId > 0) {
                    try {
                        $opt = $this->questionOptionService->getOption($optId);
                        $q = $this->questionService->getQuestion($opt->getQuestionId());
                        if ($q->getQuizId() === $postId) {
                            $this->questionOptionService->deleteOption($optId);
                        }
                    } catch (\Exception $e) {}
                }
            }
        }

        // 9. Handle Question Deletions
        if (isset($_POST['wp_academy_delete_questions']) && is_array($_POST['wp_academy_delete_questions'])) {
            foreach ($_POST['wp_academy_delete_questions'] as $qIdRaw) {
                $qId = absint($qIdRaw);
                if ($qId > 0) {
                    try {
                        $q = $this->questionService->getQuestion($qId);
                        if ($q->getQuizId() === $postId) {
                            $this->questionService->deleteQuestion($qId);
                        }
                    } catch (\RuntimeException $e) {
                        $this->queueErrorNotice($e->getMessage());
                    } catch (\Exception $e) {}
                }
            }
        }

        $newQText = isset($_POST['wp_academy_new_q_text']) ? sanitize_textarea_field(wp_unslash($_POST['wp_academy_new_q_text'])) : '';
        if (!empty($newQText)) {
            $newQType = isset($_POST['wp_academy_new_q_type']) ? sanitize_text_field(wp_unslash($_POST['wp_academy_new_q_type'])) : 'single_choice';
            $newQPoints = isset($_POST['wp_academy_new_q_points']) ? absint($_POST['wp_academy_new_q_points']) : 1;

            try {
                $createdQuestion = $this->questionService->createQuestion(
                    $postId,
                    $newQType,
                    $newQText,
                    $newQPoints,
                    99
                );

                if (!empty($_POST['wp_academy_new_q_opts']) && is_array($_POST['wp_academy_new_q_opts'])) {
                    $correctRaw = $_POST['wp_academy_new_q_opt_correct'] ?? [];
                    $correctIndexes = is_array($correctRaw) ? array_map('strval', $correctRaw) : [(string) $correctRaw];
                    $sortIdx = 1;
                    foreach ($_POST['wp_academy_new_q_opts'] as $optKey => $optTextRaw) {
                        $optText = trim(sanitize_text_field(wp_unslash($optTextRaw)));
                        if ($optText === '') {
                            continue;
                        }
                        $isCorrect = in_array((string) $optKey, $correctIndexes, true);
                        $this->questionOptionService->createOption($createdQuestion->getId(), $optText, $isCorrect, $sortIdx);
                        $sortIdx++;
                    }
                }
            } catch (\Exception $e) {}
        }
    }
}
