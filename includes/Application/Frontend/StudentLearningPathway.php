<?php
/**
 * Student Learning Pathway.
 *
 * @package WPAcademy\Application\Frontend
 */

declare(strict_types=1);

namespace WPAcademy\Application\Frontend;

use WPAcademy\Application\Media\VideoMediaRenderer;
use WPAcademy\Application\Course\CourseService;
use WPAcademy\Application\Lesson\LessonService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Completion\CourseCompletionService;
use WPAcademy\Application\Quiz\QuizService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Quiz\QuestionService;
use WPAcademy\Application\Quiz\QuestionOptionService;

class StudentLearningPathway
{
    private EnrollmentService $enrollmentService;
    private CourseService $courseService;
    private LessonService $lessonService;
    private ProgressService $progressService;
    private AccessManager $accessManager;
    private ContentStructureResolver $structureResolver;
    private CourseCompletionService $completionService;
    private QuizService $quizService;
    private QuizAttemptService $quizAttemptService;
    private QuestionService $questionService;
    private QuestionOptionService $questionOptionService;
    private ?\WPAcademy\Application\Certificate\CertificateService $certificateService;

    public function __construct(
        EnrollmentService $enrollmentService,
        CourseService $courseService,
        LessonService $lessonService,
        ProgressService $progressService,
        AccessManager $accessManager,
        ContentStructureResolver $structureResolver,
        CourseCompletionService $completionService,
        QuizService $quizService,
        QuizAttemptService $quizAttemptService,
        QuestionService $questionService,
        QuestionOptionService $questionOptionService,
        ?\WPAcademy\Application\Certificate\CertificateService $certificateService = null
    ) {
        $this->enrollmentService = $enrollmentService;
        $this->courseService = $courseService;
        $this->lessonService = $lessonService;
        $this->progressService = $progressService;
        $this->accessManager = $accessManager;
        $this->structureResolver = $structureResolver;
        $this->completionService = $completionService;
        $this->quizService = $quizService;
        $this->quizAttemptService = $quizAttemptService;
        $this->questionService = $questionService;
        $this->questionOptionService = $questionOptionService;
        $this->certificateService = $certificateService;
    }

    public function init(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueScripts']);
        add_action('admin_post_wpa_download_lesson_material', [$this, 'downloadLessonMaterial']);
        add_action('admin_post_nopriv_wpa_download_lesson_material', [$this, 'downloadLessonMaterial']);
        add_shortcode('wp_academy_learning_pathway', [$this, 'renderShortcode']);
    }

    public function downloadLessonMaterial(): void
    {
        if (!is_user_logged_in()) {
            auth_redirect();
        }

        $lessonId = isset($_GET['lesson_id']) ? absint($_GET['lesson_id']) : 0;
        $attachmentId = isset($_GET['attachment_id']) ? absint($_GET['attachment_id']) : 0;
        $userId = get_current_user_id();
        $materialIds = get_post_meta($lessonId, '_wp_academy_material_attachment_ids', true);
        if ($lessonId <= 0 || $attachmentId <= 0 || !is_array($materialIds)
            || !in_array($attachmentId, array_map('absint', $materialIds), true)
            || !$this->accessManager->canAccessLesson($userId, $lessonId)
        ) {
            wp_die(esc_html__('You do not have access to this lesson material.', 'wp-academy-core'), '', ['response' => 403]);
        }

        $filePath = get_attached_file($attachmentId);
        if (!is_string($filePath) || !is_file($filePath) || !is_readable($filePath)) {
            wp_die(esc_html__('This lesson material is not available for download.', 'wp-academy-core'), '', ['response' => 404]);
        }

        $mimeType = (string) get_post_mime_type($attachmentId);
        $fileName = sanitize_file_name(wp_basename($filePath));
        nocache_headers();
        header('Content-Type: ' . ($mimeType !== '' ? $mimeType : 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . (string) filesize($filePath));
        readfile($filePath);
        exit;
    }

    public function enqueueScripts(): void
    {
        wp_register_style('wp-academy-frontend', plugins_url('assets/css/frontend.css', dirname(__DIR__, 2)), [], '2.1.0');
    }

    /**
     * @param array|string $atts WordPress passes an empty string when no attributes are supplied.
     */
    public function renderShortcode($atts = []): string
    {
        wp_enqueue_style('wp-academy-frontend');
        
        if (!is_user_logged_in()) {
            return '<div class="wpa-frontend-wrapper"><div class="wpa-alert wpa-alert-error">' . esc_html__('You must be logged in to access the learning pathway.', 'wp-academy') . '</div></div>';
        }

        wp_enqueue_script(
            'wpa-student-learning-pathway',
            plugin_dir_url(dirname(__DIR__, 2)) . 'assets/js/student-learning-pathway.js',
            [],
            '1.1.0',
            true
        );
        
        wp_enqueue_script(
            'wpa-student-quiz',
            plugin_dir_url(dirname(__DIR__, 2)) . 'assets/js/student-quiz.js',
            [],
            '1.0.0',
            true
        );

        wp_localize_script('wpa-student-learning-pathway', 'wpAcademyPathway', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('wp_academy_progress_mutation')
        ]);
        
        wp_localize_script('wpa-student-quiz', 'wpAcademyQuiz', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('wp_academy_quiz_mutation')
        ]);

        $userId = get_current_user_id();

        $courseId = isset($_GET['course_id']) ? absint($_GET['course_id']) : 0;
        $lessonId = isset($_GET['lesson_id']) ? absint($_GET['lesson_id']) : 0;
        $quizId = isset($_GET['quiz_id']) ? absint($_GET['quiz_id']) : 0;

        try {
            $html = '<div class="wpa-frontend-wrapper">';
            if ($quizId > 0 && $courseId > 0) {
                $html .= $this->renderQuiz($userId, $courseId, $quizId);
            } elseif ($lessonId > 0 && $courseId > 0) {
                $html .= $this->renderLesson($userId, $courseId, $lessonId);
            } elseif ($courseId > 0) {
                $html .= $this->renderCourse($userId, $courseId);
            } else {
                $html .= $this->renderCourseList($userId);
            }
            $html .= '</div>';
            return $html;
        } catch (\Throwable $e) {
            return '<div class="wpa-alert wpa-alert-error">' . esc_html($e->getMessage()) . '</div>';
        }
    }

    private function renderCourseList(int $userId): string
    {
        $enrollments = $this->enrollmentService->getEnrollmentsForStudent($userId);
        
        $courseIds = [];
        foreach ($enrollments as $enrollment) {
            $courseIds[] = $enrollment->getCourseId();
        }
        $courseIds = array_unique($courseIds);

        if (empty($courseIds)) {
            return '<div class="wpa-notice">' . esc_html__('You are not enrolled in any courses.', 'wp-academy') . '</div>';
        }

        $courses = $this->courseService->getCoursesByIds($courseIds);
        $completions = $this->completionService->getCompletionsForCourses($userId, $courseIds);
        
        $certificates = [];
        if ($this->certificateService !== null) {
            $certificates = $this->certificateService->findByUserId($userId);
        }
        $certMap = [];
        foreach ($certificates as $cert) {
            $certMap[$cert->getCourseId()] = $cert;
        }

        $courseMap = [];
        foreach ($courses as $course) {
            $courseMap[$course->getId()] = $course;
        }

        $completedCourseIds = [];
        foreach ($completions as $completion) {
            $completedCourseIds[] = $completion->getCourseId();
        }

        $html = '<div class="wpa-course-grid">';
        foreach ($courseIds as $id) {
            if (isset($courseMap[$id])) {
                $course = $courseMap[$id];
                $url = add_query_arg('course_id', $course->getId());
                $isCompleted = in_array($course->getId(), $completedCourseIds, true);
                $status = $isCompleted ? esc_html__('Completed', 'wp-academy') : esc_html__('In Progress', 'wp-academy');
                $progressPercent = $isCompleted ? 100 : 0;
                
                $thumbUrl = get_the_post_thumbnail_url($id, 'medium');

                $html .= '<div class="wpa-course-card">';
                if ($thumbUrl) {
                    $html .= '<img class="wpa-course-card-image" src="' . esc_url($thumbUrl) . '" alt="' . esc_attr($course->getTitle()) . '" width="480" height="270">';
                } else {
                    $html .= '<div class="wpa-course-card-image wpa-course-card-thumb-fallback" aria-hidden="true">' . esc_html(mb_substr($course->getTitle(), 0, 24)) . '</div>';
                }
                $html .= '<div class="wpa-course-card-content">';
                
                $html .= '<h3 class="wpa-course-card-title"><a href="' . esc_url($url) . '">' . esc_html($course->getTitle()) . '</a></h3>';
                
                $html .= '<div class="wpa-progress-wrapper">';
                $html .= '<div class="wpa-progress-text"><span>' . $status . '</span><span>' . $progressPercent . '%</span></div>';
                $html .= '<div class="wpa-progress-bar"><div class="wpa-progress-fill" style="width: ' . $progressPercent . '%;"></div></div>';
                $html .= '</div>';
                
                $html .= '<div class="wpa-course-card-meta">';
                $canAccess = $this->accessManager->canAccessCourse($userId, $course->getId());

                if (!$canAccess) {
                    $html .= '<span class="wpa-pill wpa-status-revoked">' . esc_html__('Locked (Prerequisite)', 'wp-academy') . '</span>';
                } elseif ($isCompleted) {
                    $html .= '<a href="' . esc_url($url) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Review', 'wp-academy') . '</a>';
                    if (isset($certMap[$id])) {
                        $certUrl = admin_url('admin-ajax.php?action=wpa_download_certificate&uuid=' . urlencode($certMap[$id]->getCertificateUuid()));
                        $html .= '<a href="' . esc_url($certUrl) . '" class="wpa-btn" target="_blank" rel="noopener noreferrer">' . esc_html__('Download Cert', 'wp-academy') . '</a>';
                    }
                } else {
                    $html .= '<a href="' . esc_url($url) . '" class="wpa-btn wpa-btn-block">' . esc_html__('Continue', 'wp-academy') . '</a>';
                }
                $html .= '</div>'; // end meta
                $html .= '</div>'; // end content
                $html .= '</div>'; // end card
            }
        }
        $html .= '</div>'; // end grid

        return $html;
    }

    private function renderCourse(int $userId, int $courseId): string
    {
        if (!$this->accessManager->canAccessCourse($userId, $courseId)) {
            return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. You do not have access to this course.', 'wp-academy') . '</div>';
        }

        $course = $this->courseService->getCourse($courseId);
        
        $sections = $this->structureResolver->getSectionsForCourse($courseId);
        
        $sectionIds = [];
        foreach ($sections as $section) {
            $sectionIds[] = $section->getId();
        }

        $sectionLessonsMap = $this->structureResolver->getLessonsForSections($sectionIds);
        
        // Fetch quizzes for these sections
        $sectionQuizzesMap = $this->quizService->getQuizzesForSections($sectionIds);

        $lessonIds = [];
        foreach ($sectionLessonsMap as $sId => $lIds) {
            $lessonIds = array_merge($lessonIds, $lIds);
        }
        $lessonIds = array_unique($lessonIds);

        $lessons = [];
        $progressRecords = [];
        if (!empty($lessonIds)) {
            $lessons = $this->lessonService->getLessonsByIds($lessonIds);
            $progressRecords = $this->progressService->getProgressForLessons($userId, $lessonIds);
        }

        $lessonMap = [];
        foreach ($lessons as $lesson) {
            $lessonMap[$lesson->getId()] = $lesson;
        }

        $progressMap = [];
        foreach ($progressRecords as $progress) {
            $progressMap[$progress->getLessonId()] = $progress;
        }

        $completions = $this->completionService->getCompletionsForCourses($userId, [$courseId]);
        $isCompleted = false;
        foreach ($completions as $completion) {
            if ($completion->getCourseId() === $courseId) {
                $isCompleted = true;
                break;
            }
        }

        $certificateHtml = '';
        if ($isCompleted && $this->certificateService !== null) {
            $certs = $this->certificateService->findByUserId($userId);
            foreach ($certs as $cert) {
                if ($cert->getCourseId() === $courseId) {
                    $certUrl = admin_url('admin-ajax.php?action=wpa_download_certificate&uuid=' . urlencode($cert->getCertificateUuid()));
                    $certificateHtml = '<div class="wpa-cert-download" style="margin-top:10px;"><a href="' . esc_url($certUrl) . '" class="wpa-btn" target="_blank" rel="noopener noreferrer">' . esc_html__('Download Certificate', 'wp-academy') . '</a></div>';
                    break;
                }
            }
        }

        $progressStats = $this->calculateCourseProgress($lessonIds, $progressMap, $isCompleted);

        $html = '<div class="wpa-learning-layout">';
        
        // --- Main Content Area (Course Intro) ---
        $html .= '<div class="wpa-learning-content">';
        $html .= '<div class="wpa-lesson-viewer">';
        $html .= '<div class="wpa-lesson-header">';
        $html .= '<span id="wpa-course-completion-badge" class="wpa-badge ' . ($isCompleted ? 'wpa-badge-success' : 'wpa-badge-primary') . '" style="margin-bottom:10px;">' . ($isCompleted ? esc_html__('Completed', 'wp-academy') : esc_html__('In Progress', 'wp-academy')) . '</span>';
        $html .= '<h2>' . esc_html($course->getTitle()) . '</h2>';
        $html .= $this->renderCourseProgressBar($progressStats, 0, false);
        $html .= '</div>';
        $html .= '<div class="wpa-lesson-body">' . wp_kses_post($course->getContent()) . '</div>';
        if ($isCompleted && $certificateHtml !== '') {
            $html .= '<div class="wpa-lesson-nav" style="justify-content:flex-start;">' . $certificateHtml . '</div>';
        }
        $html .= '</div>'; // End Viewer
        $html .= '</div>'; // End Main Content
        
        // --- Sidebar Syllabus ---
        $html .= '<div class="wpa-learning-sidebar">';
        $html .= '<div class="wpa-syllabus-widget">';
        $html .= '<div class="wpa-syllabus-header">' . esc_html__('Course Content', 'wp-academy') . '</div>';
        
        foreach ($sections as $section) {
            $html .= '<div class="wpa-section-title">' . esc_html($section->getTitle()) . '</div>';
            
            $sId = $section->getId();
            $sectionLessonIds = isset($sectionLessonsMap[$sId]) ? $sectionLessonsMap[$sId] : [];
            $quiz = isset($sectionQuizzesMap[$sId]) ? $sectionQuizzesMap[$sId] : null;
            
            if (!empty($sectionLessonIds) || $quiz) {
                $html .= '<ul class="wpa-lesson-list">';
                foreach ($sectionLessonIds as $lId) {
                    if (isset($lessonMap[$lId])) {
                        $lesson = $lessonMap[$lId];
                        $progressPercent = isset($progressMap[$lId]) ? $progressMap[$lId]->getProgressPercent() : 0;
                        $isLessonComplete = $progressPercent >= 100;
                        $canAccess = $this->accessManager->canAccessLesson($userId, $lId);
                        
                        $url = add_query_arg(['course_id' => $courseId, 'lesson_id' => $lId]);
                        $html .= '<li class="wpa-lesson-item">';
                        
                        if ($canAccess) {
                            $iconSvg = $this->getLessonIconSvg($isLessonComplete ? 'completed' : 'default');
                            $html .= '<a class="wpa-lesson-link" href="' . esc_url($url) . '">';
                            $html .= '<span class="wpa-lesson-icon" data-lesson-icon="' . esc_attr((string) $lId) . '">' . $iconSvg . '</span>';
                            $html .= $this->renderSidebarLessonText($lId, $lesson->getTitle(), false);
                            $html .= '</a>';
                        } else {
                            $html .= '<div class="wpa-lesson-link is-locked">';
                            $html .= '<span class="wpa-lesson-icon">' . $this->getLessonIconSvg('locked') . '</span>';
                            $html .= $this->renderSidebarLessonText($lId, $lesson->getTitle(), true);
                            $html .= '</div>';
                        }
                        
                        $html .= '</li>';
                    }
                }
                
                if ($quiz) {
                    $quizUrl = add_query_arg(['course_id' => $courseId, 'quiz_id' => $quiz->getId()]);
                    $html .= '<li class="wpa-lesson-item wpa-quiz-link">';
                    $html .= '<a class="wpa-lesson-link" href="' . esc_url($quizUrl) . '">';
                    $html .= '<span class="wpa-lesson-icon">' . $this->getLessonIconSvg('quiz') . '</span>';
                    $html .= '<span class="wpa-lesson-text"><span class="wpa-lesson-title"><strong>' . esc_html(get_the_title($quiz->getId()) ?: __('Section Quiz', 'wp-academy')) . '</strong></span></span>';
                    $html .= '</a>';
                    $html .= '</li>';
                }
                $html .= '</ul>';
            }
        }
        $html .= '</div>'; // End Widget
        $html .= '</div>'; // End Sidebar
        $html .= '</div>'; // End Layout

        return $html;
    }

    private function renderLesson(int $userId, int $courseId, int $lessonId): string
    {
        try {
            $actualCourseId = $this->structureResolver->resolveCourseForLesson($lessonId);
            if ($actualCourseId !== $courseId) {
                return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. Lesson does not belong to this course.', 'wp-academy') . '</div>';
            }
        } catch (\Throwable $e) {
            return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. Invalid lesson structure.', 'wp-academy') . '</div>';
        }

        if (!$this->accessManager->canAccessLesson($userId, $lessonId)) {
            return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. You do not have access to this lesson.', 'wp-academy') . '</div>';
        }

        $course = $this->courseService->getCourse($courseId);
        $section = $this->structureResolver->resolveSectionForLesson($lessonId);
        $lesson = $this->lessonService->getLesson($lessonId);
        
        $progress = $this->progressService->getProgressForLesson($userId, $lessonId);
        $progressPercent = $progress ? $progress->getProgressPercent() : 0;

        $completions = $this->completionService->getCompletionsForCourses($userId, [$courseId]);
        $isCourseCompleted = false;
        foreach ($completions as $completion) {
            if ($completion->getCourseId() === $courseId) {
                $isCourseCompleted = true;
                break;
            }
        }

        $sections = $this->structureResolver->getSectionsForCourse($courseId);
        $sectionIds = [];
        foreach ($sections as $sec) {
            $sectionIds[] = $sec->getId();
        }
        $sectionLessonsMap = $this->structureResolver->getLessonsForSections($sectionIds);

        $allLessonIds = [];
        foreach ($sectionLessonsMap as $lIds) {
            $allLessonIds = array_merge($allLessonIds, $lIds);
        }
        $allLessonIds = array_values(array_unique($allLessonIds));

        $currentIndex = array_search($lessonId, $allLessonIds, true);
        $prevId = ($currentIndex !== false && $currentIndex > 0) ? $allLessonIds[$currentIndex - 1] : null;
        $nextId = ($currentIndex !== false && $currentIndex < count($allLessonIds) - 1) ? $allLessonIds[$currentIndex + 1] : null;

        $adjIds = [];
        if ($prevId) $adjIds[] = $prevId;
        if ($nextId) $adjIds[] = $nextId;

        $adjMap = [];
        if (!empty($adjIds)) {
            $adjLessons = $this->lessonService->getLessonsByIds($adjIds);
            foreach ($adjLessons as $adjL) {
                $adjMap[$adjL->getId()] = $adjL;
            }
        }

        $courseProgressMap = [];
        if (!empty($allLessonIds)) {
            foreach ($this->progressService->getProgressForLessons($userId, $allLessonIds) as $courseProgressRecord) {
                $courseProgressMap[$courseProgressRecord->getLessonId()] = $courseProgressRecord;
            }
        }
        if ($progress !== null && !isset($courseProgressMap[$lessonId])) {
            $courseProgressMap[$lessonId] = $progress;
        }
        $progressStats = $this->calculateCourseProgress($allLessonIds, $courseProgressMap, $isCourseCompleted);

        $courseUrl = add_query_arg('course_id', $courseId, remove_query_arg('lesson_id'));

        $html = '<div class="wpa-learning-layout">';
        
        // --- Main Content Area ---
        $html .= '<div class="wpa-learning-content">';
        $html .= '<div class="wpa-lesson-viewer">';
        
        $html .= '<div class="wpa-lesson-header">';
        $html .= '<div style="margin-bottom: 10px; font-size: 14px;"><a href="' . esc_url($courseUrl) . '" style="color:var(--wpa-text-muted); text-decoration:none;">&larr; ' . esc_html__('Back to Course', 'wp-academy') . '</a></div>';
        $html .= '<h2>' . esc_html($lesson->getTitle()) . '</h2>';
        $html .= $this->renderVideoDurationHtml($lessonId, 'header');
        $html .= $this->renderCourseProgressBar($progressStats, $lessonId, $progressPercent >= 100);
        $html .= '</div>'; // End Header

        $html .= '<div class="wpa-lesson-body">';
        $html .= VideoMediaRenderer::render(
            (string) get_post_meta($lessonId, '_wp_academy_video_provider', true),
            (string) get_post_meta($lessonId, '_wp_academy_video_url', true),
            (int) get_post_meta($lessonId, '_wp_academy_video_attachment_id', true)
        );
        if ($section->getFeaturedImageId() > 0) {
            $topicImage = wp_get_attachment_image_url($section->getFeaturedImageId(), 'large');
            if ($topicImage) {
                $html .= '<img class="wpa-topic-featured-image" src="' . esc_url($topicImage) . '" alt="' . esc_attr($section->getTitle()) . '" loading="lazy">';
            }
        }
        $html .= VideoMediaRenderer::render(
            $section->getPreviewVideoProvider(),
            $section->getPreviewVideoUrl(),
            $section->getPreviewVideoAttachmentId()
        );
        if ($section->getMeetingUrl() !== '') {
            $html .= '<div class="wpa-topic-meeting">';
            if ($section->getMeetingStartAt() !== '') {
                $meetingTime = $section->getMeetingStartAt();
                try {
                    $meetingTime = (new \DateTimeImmutable(
                        $section->getMeetingStartAt(),
                        new \DateTimeZone($section->getMeetingTimezone())
                    ))->format('F j, Y g:i A');
                } catch (\Exception $e) {
                    $meetingTime .= ' (' . $section->getMeetingTimezone() . ')';
                }
                $html .= '<span>' . esc_html(sprintf(__('Live session: %s', 'wp-academy-core'), $meetingTime)) . '</span>';
            }
            $html .= '<a class="wpa-btn" href="' . esc_url($section->getMeetingUrl()) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Join live session', 'wp-academy-core') . '</a>';
            $html .= '</div>';
        }
        $html .= wp_kses_post($lesson->getContent());
        $materialIds = get_post_meta($lessonId, '_wp_academy_material_attachment_ids', true);
        if (is_array($materialIds) && $materialIds !== []) {
            $html .= '<section class="wpa-lesson-materials" aria-labelledby="wpa-lesson-materials-title">';
            $html .= '<h3 id="wpa-lesson-materials-title">' . esc_html__('Lesson materials', 'wp-academy-core') . '</h3><ul>';
            foreach (array_unique(array_map('absint', $materialIds)) as $attachmentId) {
                if ($attachmentId <= 0 || get_post_type($attachmentId) !== 'attachment') {
                    continue;
                }
                $downloadUrl = add_query_arg([
                    'action' => 'wpa_download_lesson_material',
                    'lesson_id' => $lessonId,
                    'attachment_id' => $attachmentId,
                ], admin_url('admin-post.php'));
                $html .= '<li><a href="' . esc_url($downloadUrl) . '">' . esc_html(get_the_title($attachmentId) ?: wp_basename((string) get_attached_file($attachmentId))) . '</a></li>';
            }
            $html .= '</ul></section>';
        }
        $html .= '</div>'; // End Body

        $html .= '<div class="wpa-lesson-nav">';
        // Left side: Previous button
        if ($prevId && isset($adjMap[$prevId])) {
            $prevUrl = add_query_arg(['course_id' => $courseId, 'lesson_id' => $prevId]);
            $html .= '<a href="' . esc_url($prevUrl) . '" class="wpa-btn wpa-btn-outline">&laquo; ' . esc_html__('Previous Lesson', 'wp-academy') . '</a>';
        } else {
            $html .= '<div></div>'; // spacer
        }

        // Center: Mark Complete
        if ($progressPercent < 100) {
            $html .= '<button type="button" class="wpa-btn wpa-progress-btn" data-lesson-id="' . esc_attr((string)$lessonId) . '">' . esc_html__('Mark as Complete', 'wp-academy') . '</button>';
        } else {
            $html .= '<button type="button" class="wpa-btn wpa-btn-outline wpa-progress-btn--completed" disabled>' . esc_html__('Completed', 'wp-academy') . '</button>';
        }
        
        // Right side: Next button
        if ($nextId && isset($adjMap[$nextId])) {
            $nextUrl = add_query_arg(['course_id' => $courseId, 'lesson_id' => $nextId]);
            $html .= '<a href="' . esc_url($nextUrl) . '" class="wpa-btn wpa-btn-outline">' . esc_html__('Next Lesson', 'wp-academy') . ' &raquo;</a>';
        } else {
            $html .= '<div></div>'; // spacer
        }
        $html .= '</div>'; // End Nav
        
        $html .= '</div>'; // End Viewer
        $html .= '</div>'; // End Main Content
        
        // --- Sidebar Syllabus ---
        $html .= '<div class="wpa-learning-sidebar">';
        $html .= '<div class="wpa-syllabus-widget">';
        $html .= '<div class="wpa-syllabus-header">' . esc_html__('Course Curriculum', 'wp-academy') . '</div>';
        
        foreach ($sections as $sec) {
            $html .= '<div class="wpa-section-title">' . esc_html($sec->getTitle()) . '</div>';
            
            $sId = $sec->getId();
            $secLessonIds = isset($sectionLessonsMap[$sId]) ? $sectionLessonsMap[$sId] : [];
            
            if (!empty($secLessonIds)) {
                $html .= '<ul class="wpa-lesson-list">';
                foreach ($secLessonIds as $lId) {
                    $isActive = ($lId === $lessonId);
                    $isLessonComplete = isset($courseProgressMap[$lId]) && $courseProgressMap[$lId]->getProgressPercent() >= 100;
                    $url = add_query_arg(['course_id' => $courseId, 'lesson_id' => $lId]);
                    $canAccess = $this->accessManager->canAccessLesson($userId, $lId);
                    
                    $html .= '<li class="wpa-lesson-item ' . ($isActive ? 'active' : '') . '">';
                    
                    if ($canAccess) {
                        $iconType = $isLessonComplete ? 'completed' : ($isActive ? 'active' : 'default');
                        $html .= '<a class="wpa-lesson-link" href="' . esc_url($url) . '"' . ($isActive ? ' aria-current="page"' : '') . '>';
                        $html .= '<span class="wpa-lesson-icon" data-lesson-icon="' . esc_attr((string) $lId) . '">' . $this->getLessonIconSvg($iconType) . '</span>';
                        $html .= $this->renderSidebarLessonText($lId, (string) get_the_title($lId), false);
                        $html .= '</a>';
                    } else {
                        $html .= '<div class="wpa-lesson-link is-locked">';
                        $html .= '<span class="wpa-lesson-icon">' . $this->getLessonIconSvg('locked') . '</span>';
                        $html .= $this->renderSidebarLessonText($lId, (string) get_the_title($lId), true);
                        $html .= '</div>';
                    }
                    
                    $html .= '</li>';
                }
                $html .= '</ul>';
            }
        }
        $html .= '</div>'; // End Widget
        $html .= '</div>'; // End Sidebar
        
        $html .= '</div>'; // End Layout

        return $html;
    }

    private function renderQuiz(int $userId, int $courseId, int $quizId): string
    {
        try {
            $quiz = $this->quizService->getQuiz($quizId);
            $canonicalCourseId = $this->structureResolver->resolveCourseForSection($quiz->getSectionId());
            
            if ($canonicalCourseId !== $courseId) {
                // If client-supplied course ID doesn't match canonical, deny access to prevent IDOR via mismatch
                return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. Quiz structure mismatch.', 'wp-academy') . '</div>';
            }

            $canAccess = $this->accessManager->canAccessCourse($userId, $canonicalCourseId);
            if (!$canAccess) {
                return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. You do not have access to this course.', 'wp-academy') . '</div>';
            }
        } catch (\Throwable $e) {
            return '<div class="wpa-alert wpa-alert-error">' . esc_html__('ACCESS DENIED. Invalid quiz structure.', 'wp-academy') . '</div>';
        }

        $attempts = $this->quizAttemptService->findByUserId($userId);
        
        $myAttempts = [];
        $activeAttempt = null;
        
        foreach ($attempts as $att) {
            if ($att->getQuizId() === $quizId) {
                $myAttempts[] = $att;
                if (!$att->isSubmitted()) {
                    $activeAttempt = $att;
                }
            }
        }

        $limit = $quiz->getAttemptLimit();
        $canAttempt = $limit === null || count($myAttempts) < $limit;

        $courseUrl = add_query_arg('course_id', $courseId, remove_query_arg('quiz_id'));

        $sections = $this->structureResolver->getSectionsForCourse($courseId);
        $sectionIds = [];
        foreach ($sections as $sec) {
            $sectionIds[] = $sec->getId();
        }
        $sectionLessonsMap = $this->structureResolver->getLessonsForSections($sectionIds);
        $quizCourseLessonIds = [];
        foreach ($sectionLessonsMap as $lIds) {
            $quizCourseLessonIds = array_merge($quizCourseLessonIds, $lIds);
        }
        $quizCourseLessonIds = array_values(array_unique($quizCourseLessonIds));
        $quizProgressMap = [];
        if (!empty($quizCourseLessonIds)) {
            foreach ($this->progressService->getProgressForLessons($userId, $quizCourseLessonIds) as $prog) {
                $quizProgressMap[$prog->getLessonId()] = $prog;
            }
        }
        $quizCompletions = $this->completionService->getCompletionsForCourses($userId, [$courseId]);
        $isQuizCourseCompleted = false;
        foreach ($quizCompletions as $comp) {
            if ($comp->getCourseId() === $courseId) {
                $isQuizCourseCompleted = true;
                break;
            }
        }
        $quizProgressStats = $this->calculateCourseProgress($quizCourseLessonIds, $quizProgressMap, $isQuizCourseCompleted);

        $html = '<div class="wpa-learning-layout">';
        
        // --- Main Content Area ---
        $html .= '<div class="wpa-learning-content">';
        $html .= '<div class="wpa-lesson-viewer">';
        
        $html .= '<div class="wpa-lesson-header">';
        $html .= '<div style="margin-bottom: 10px; font-size: 14px;"><a href="' . esc_url($courseUrl) . '" style="color:var(--wpa-text-muted); text-decoration:none;">&larr; ' . esc_html__('Back to Course', 'wp-academy') . '</a></div>';
        $quizTitle = get_the_title($quizId);
        $html .= '<h2>' . esc_html($quizTitle !== '' ? $quizTitle : __('Section Quiz', 'wp-academy')) . '</h2>';
        $html .= $this->renderCourseProgressBar($quizProgressStats, 0, false);
        $html .= '</div>'; // End Header

        $html .= '<div class="wpa-lesson-body">';

        // Display results of submitted attempts
        if (!empty($myAttempts)) {
            $html .= '<div style="margin-bottom: 24px; padding: 16px; background: var(--wpa-primary-light); border-radius: var(--wpa-radius-md);">';
            $html .= '<h3 style="margin-top:0; font-size:16px;">' . esc_html__('Your Attempts', 'wp-academy') . '</h3>';
            $html .= '<ul style="margin:0; padding-left:20px; font-size:14px;">';
            foreach ($myAttempts as $att) {
                if ($att->isSubmitted()) {
                    $status = $att->isPassed() ? '<span style="color:green;font-weight:bold;">' . esc_html__('Passed', 'wp-academy') . '</span>' : '<span style="color:red;font-weight:bold;">' . esc_html__('Failed', 'wp-academy') . '</span>';
                    $html .= '<li>' . esc_html__('Score:', 'wp-academy') . ' <strong>' . esc_html((string)$att->getScorePercent()) . '%</strong> - ' . $status . '</li>';
                }
            }
            $html .= '</ul>';
            $html .= '</div>';
        }

        if ($activeAttempt) {
            $html .= $this->renderQuizForm($quizId, $activeAttempt->getId(), $courseId);
        } elseif ($canAttempt) {
            $html .= '<div style="text-align:center; padding: 40px 0;">';
            $html .= '<button type="button" class="wpa-btn wpa-start-quiz-btn" data-quiz-id="' . esc_attr((string)$quizId) . '" data-course-id="' . esc_attr((string)$courseId) . '" style="font-size:16px; padding: 14px 32px;">' . esc_html__('Start Quiz', 'wp-academy') . '</button>';
            $html .= '</div>';
        } else {
            $html .= '<div class="wpa-alert wpa-alert-error">' . esc_html__('You have reached the maximum number of attempts for this quiz.', 'wp-academy') . '</div>';
        }
        
        $html .= '</div>'; // End Body
        $html .= '</div>'; // End Viewer
        $html .= '</div>'; // End Main Content
        
        // --- Sidebar Syllabus ---
        $html .= '<div class="wpa-learning-sidebar">';
        $html .= '<div class="wpa-syllabus-widget">';
        $html .= '<div class="wpa-syllabus-header">' . esc_html__('Course Curriculum', 'wp-academy') . '</div>';
        
        foreach ($sections as $sec) {
            $html .= '<div class="wpa-section-title">' . esc_html($sec->getTitle()) . '</div>';
            
            $sId = $sec->getId();
            $secLessonIds = isset($sectionLessonsMap[$sId]) ? $sectionLessonsMap[$sId] : [];
            
            $isActiveQuizSection = ($quiz->getSectionId() === $sId);

            if (!empty($secLessonIds) || $isActiveQuizSection) {
                $html .= '<ul class="wpa-lesson-list">';
                foreach ($secLessonIds as $lId) {
                    $url = add_query_arg(['course_id' => $courseId, 'lesson_id' => $lId]);
                    $canAccess = $this->accessManager->canAccessLesson($userId, $lId);
                    $isLessonComplete = isset($quizProgressMap[$lId]) && $quizProgressMap[$lId]->getProgressPercent() >= 100;
                    
                    $html .= '<li class="wpa-lesson-item">';
                    if ($canAccess) {
                        $html .= '<a class="wpa-lesson-link" href="' . esc_url($url) . '">';
                        $html .= '<span class="wpa-lesson-icon" data-lesson-icon="' . esc_attr((string) $lId) . '">' . $this->getLessonIconSvg($isLessonComplete ? 'completed' : 'default') . '</span>';
                        $html .= $this->renderSidebarLessonText($lId, (string) get_the_title($lId), false);
                        $html .= '</a>';
                    } else {
                        $html .= '<div class="wpa-lesson-link is-locked">';
                        $html .= '<span class="wpa-lesson-icon">' . $this->getLessonIconSvg('locked') . '</span>';
                        $html .= $this->renderSidebarLessonText($lId, (string) get_the_title($lId), true);
                        $html .= '</div>';
                    }
                    $html .= '</li>';
                }
                
                if ($isActiveQuizSection) {
                    $html .= '<li class="wpa-lesson-item active">';
                    $html .= '<div class="wpa-lesson-link" aria-current="page">';
                    $html .= '<span class="wpa-lesson-icon">' . $this->getLessonIconSvg('quiz') . '</span>';
                    $html .= '<span class="wpa-lesson-text"><span class="wpa-lesson-title"><strong>' . esc_html($quizTitle !== '' ? $quizTitle : __('Section Quiz', 'wp-academy')) . '</strong></span></span>';
                    $html .= '</div>';
                    $html .= '</li>';
                }
                $html .= '</ul>';
            }
        }
        $html .= '</div>'; // End Widget
        $html .= '</div>'; // End Sidebar
        
        $html .= '</div>'; // End Layout

        return $html;
    }

    private function renderQuizForm(int $quizId, int $attemptId, int $courseId): string
    {
        // Bulk fetch questions and options to avoid N+1
        $questions = $this->questionService->getQuestionsByQuiz($quizId);
        
        if (empty($questions)) {
            return '<div class="wpa-notice">' . esc_html__('This quiz has no questions yet.', 'wp-academy') . '</div>';
        }

        $questionIds = [];
        foreach ($questions as $q) {
            $questionIds[] = $q->getId();
        }

        $optionsMap = $this->questionOptionService->getOptionsForQuestions($questionIds);

        $html = '<form id="wpa-quiz-form" class="wpa-quiz-form" data-quiz-id="' . esc_attr((string)$quizId) . '" data-attempt-id="' . esc_attr((string)$attemptId) . '" data-course-id="' . esc_attr((string)$courseId) . '">';
        
        foreach ($questions as $index => $q) {
            $html .= '<div class="wpa-question-block">';
            $html .= '<h4>' . esc_html(($index + 1) . '. ' . $q->getQuestionText()) . ' (' . esc_html((string)$q->getPoints()) . ' pts)</h4>';
            
            $qOpts = isset($optionsMap[$q->getId()]) ? $optionsMap[$q->getId()] : [];
            
            $qType = $q->getQuestionType();
            if ($qType === 'single_choice' || $qType === 'true_false') {
                foreach ($qOpts as $opt) {
                    $html .= '<div class="wpa-option">';
                    $html .= '<label>';
                    $html .= '<input type="radio" name="answers[' . esc_attr((string) $q->getId()) . ']" value="' . esc_attr((string) $opt->getId()) . '">';
                    $html .= '<span>' . esc_html($opt->getOptionText()) . '</span>';
                    $html .= '</label>';
                    $html .= '</div>';
                }
            } elseif ($qType === 'multiple_choice') {
                foreach ($qOpts as $opt) {
                    $html .= '<div class="wpa-option">';
                    $html .= '<label>';
                    $html .= '<input type="checkbox" name="answers[' . esc_attr((string) $q->getId()) . '][]" value="' . esc_attr((string) $opt->getId()) . '">';
                    $html .= '<span>' . esc_html($opt->getOptionText()) . '</span>';
                    $html .= '</label>';
                    $html .= '</div>';
                }
            } elseif ($qType === 'essay') {
                $html .= '<textarea name="answers[' . esc_attr((string) $q->getId()) . ']" rows="4" style="width:100%;"></textarea>';
            }
            $html .= '</div>';
        }

        $html .= '<div class="wpa-quiz-form-actions">';
        $html .= '<button type="submit" class="wpa-submit-quiz-btn">' . esc_html__('Submit Quiz', 'wp-academy') . '</button>';
        $html .= '</div>';
        $html .= '</form>';

        return $html;
    }

    /**
     * @param array<int> $lessonIds
     * @param array<int, mixed> $progressMap
     * @return array{completed: int, total: int, percent: int}
     */
    private function calculateCourseProgress(array $lessonIds, array $progressMap, bool $isCourseCompleted): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $lessonIds)));
        $total = count($uniqueIds);
        if ($total === 0) {
            return [
                'completed' => 0,
                'total'     => 0,
                'percent'   => $isCourseCompleted ? 100 : 0,
            ];
        }

        if ($isCourseCompleted) {
            return [
                'completed' => $total,
                'total'     => $total,
                'percent'   => 100,
            ];
        }

        $completed = 0;
        foreach ($uniqueIds as $id) {
            if (isset($progressMap[$id]) && $progressMap[$id]->getProgressPercent() >= 100) {
                $completed++;
            }
        }

        return [
            'completed' => $completed,
            'total'     => $total,
            'percent'   => (int) round(($completed / $total) * 100),
        ];
    }

    /**
     * @param array{completed: int, total: int, percent: int} $stats
     */
    private function renderCourseProgressBar(array $stats, int $activeLessonId, bool $isActiveLessonComplete): string
    {
        $completed = $stats['completed'];
        $total = $stats['total'];
        $percent = $stats['percent'];
        $caption = $total > 0
            ? sprintf(__('%1$d of %2$d lessons completed', 'wp-academy-core'), $completed, $total)
            : __('No lessons available yet', 'wp-academy-core');

        $html = '<div class="wpa-course-progress" data-wpa-course-progress'
            . ' data-completed-count="' . esc_attr((string) $completed) . '"'
            . ' data-total-lessons="' . esc_attr((string) $total) . '"'
            . ($activeLessonId > 0 ? ' data-active-lesson-id="' . esc_attr((string) $activeLessonId) . '" data-lesson-completed="' . ($isActiveLessonComplete ? '1' : '0') . '"' : '')
            . '>';
        $html .= '<div class="wpa-progress-text">';
        $html .= '<span>' . esc_html__('Course progress', 'wp-academy-core') . '</span>';
        $html .= '<strong data-wpa-progress-percent>' . esc_html($percent . '%') . '</strong>';
        $html .= '</div>';
        $html .= '<div class="wpa-progress-bar" role="progressbar" data-wpa-course-progress-bar aria-label="' . esc_attr__('Course progress', 'wp-academy-core') . '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr((string) $percent) . '">';
        $html .= '<div class="wpa-progress-fill" data-wpa-progress-fill style="width: ' . esc_attr((string) $percent) . '%;"></div>';
        $html .= '</div>';
        $html .= '<p class="wpa-progress-caption" data-wpa-progress-count>' . esc_html($caption) . '</p>';
        $html .= '</div>';

        return $html;
    }

    private function formatVideoDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $remainingSeconds = $seconds % 60;
        $parts = [];

        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . 'm';
        }
        if ($remainingSeconds > 0) {
            $parts[] = $remainingSeconds . 's';
        }

        return implode(' ', $parts);
    }

    private function renderVideoDurationHtml(int $lessonId, string $variant = 'header'): string
    {
        $seconds = max(0, (int) get_post_meta($lessonId, '_wp_academy_video_duration_seconds', true));
        $formatted = $this->formatVideoDuration($seconds);
        if ($formatted === '') {
            return '';
        }

        $clockSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

        if ($variant === 'sidebar') {
            return '<span class="wpa-lesson-meta">' . $clockSvg . '<span>' . esc_html($formatted) . '</span></span>';
        }

        return '<p class="wpa-lesson-duration">' . $clockSvg . '<span>' . esc_html(sprintf(__('Video duration: %s', 'wp-academy-core'), $formatted)) . '</span></p>';
    }

    private function renderSidebarLessonText(int $lessonId, string $title, bool $isLocked): string
    {
        $label = esc_html($title);
        if ($isLocked) {
            $label .= ' <small>(' . esc_html__('Locked', 'wp-academy') . ')</small>';
        }
        $duration = $this->renderVideoDurationHtml($lessonId, 'sidebar');

        return '<span class="wpa-lesson-text"><span class="wpa-lesson-title">' . $label . '</span>' . $duration . '</span>';
    }

    private function getLessonIconSvg(string $type): string
    {
        if ($type === 'completed') {
            return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
        }
        if ($type === 'active') {
            return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"/></svg>';
        }
        if ($type === 'locked') {
            return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
        }
        if ($type === 'quiz') {
            return '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
        }
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
    }
}
