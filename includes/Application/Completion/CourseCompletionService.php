<?php
/**
 * Course Completion Service.
 *
 * @package WPAcademy\Application\Completion
 */

declare(strict_types=1);

namespace WPAcademy\Application\Completion;

use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Domain\Completion\Completion;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;
use WPAcademy\Domain\Progress\ProgressRepositoryInterface;

class CourseCompletionService
{
    private ContentStructureResolver $structureResolver;
    private ProgressService $progressService;
    private CompletionRepositoryInterface $completionRepository;
    private ?\WPAcademy\Application\Certificate\CertificateGenerationService $certificateGenerationService;

    public function __construct(
        ContentStructureResolver $structureResolver,
        ProgressService $progressService,
        CompletionRepositoryInterface $completionRepository,
        ?\WPAcademy\Application\Certificate\CertificateGenerationService $certificateGenerationService = null
    ) {
        $this->structureResolver = $structureResolver;
        $this->progressService = $progressService;
        $this->completionRepository = $completionRepository;
        $this->certificateGenerationService = $certificateGenerationService;
    }

    /**
     * Evaluate and potentially create a course completion.
     *
     * @param int $userId
     * @param int $courseId
     * @return Completion|null The completion record if completed, null otherwise.
     */
    public function evaluateCourseCompletion(int $userId, int $courseId): ?Completion
    {
        // 1. Get all sections for the course
        $sections = $this->structureResolver->getSectionsForCourse($courseId);
        $sectionIds = [];
        foreach ($sections as $section) {
            $sectionIds[] = (int) $section->getId();
        }

        // 2. Bulk resolve all lessons
        $sectionLessonsMap = $this->structureResolver->getLessonsForSections($sectionIds);
        $allLessonIds = [];
        foreach ($sectionLessonsMap as $lessonIds) {
            $allLessonIds = array_merge($allLessonIds, $lessonIds);
        }
        $allLessonIds = array_values(array_unique($allLessonIds));

        $totalLessons = count($allLessonIds);
        
        // 3. Evaluate completion
        if ($totalLessons === 0) {
            // Empty course rule: cannot be completed
            return null;
        }

        // 4. Bulk resolve all progress
        $progressRecords = $this->progressService->getProgressForLessons($userId, $allLessonIds);
        $progressMap = [];
        foreach ($progressRecords as $p) {
            $progressMap[$p->getLessonId()] = $p;
        }

        $completedLessons = 0;
        foreach ($allLessonIds as $lessonId) {
            if (isset($progressMap[$lessonId]) && $progressMap[$lessonId]->isCompleted()) {
                $completedLessons++;
            }
        }

        if ($completedLessons === $totalLessons) {
            // Check for existing completion (idempotency)
            $existing = $this->completionRepository->findByUserAndCourse($userId, $courseId);
            if ($existing !== null) {
                return $existing;
            }

            // Create new completion
            $completion = Completion::createNew($userId, $courseId);
            try {
                $persistedCompletion = $this->completionRepository->create($completion);
            } catch (\RuntimeException $e) {
                // If concurrent request inserted the completion, unique index on (user_id, course_id) fails.
                $existing = $this->completionRepository->findByUserAndCourse($userId, $courseId);
                if ($existing !== null) {
                    return $existing;
                }
                throw $e;
            }

            // Trigger certificate issuance if configured
            if ($this->certificateGenerationService !== null) {
                $this->certificateGenerationService->generateForCompletion($persistedCompletion->getId(), $userId, $courseId);
            }

            return $persistedCompletion;
        }

        return null; // Not complete
    }

    /**
     * Find completions for a user.
     *
     * @param int $userId
     * @return Completion[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->completionRepository->findByUserId($userId);
    }

    /**
     * Find completions for a user bounded by specific course IDs.
     *
     * @param int $userId
     * @param array $courseIds
     * @return Completion[]
     */
    public function getCompletionsForCourses(int $userId, array $courseIds): array
    {
        return $this->completionRepository->findForUserAndCourses($userId, $courseIds);
    }

    /**
     * Find all completions with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Completion[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->completionRepository->findAll($limit, $offset);
    }

    /**
     * Count all completions.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->completionRepository->countAll();
    }
}

