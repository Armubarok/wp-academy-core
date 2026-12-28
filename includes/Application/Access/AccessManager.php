<?php
/**
 * Access Manager.
 *
 * @package WPAcademy\Application\Access
 */

declare(strict_types=1);

namespace WPAcademy\Application\Access;

use WPAcademy\Application\Content\ContentStructureResolver;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Domain\Entitlement\EntitlementRepositoryInterface;
use WPAcademy\Domain\Entitlement\Entitlement;
use WPAcademy\Domain\Enrollment\EnrollmentRepositoryInterface;
use WPAcademy\Domain\Completion\CompletionRepositoryInterface;

class AccessManager
{
    private ContentStructureResolver $structureResolver;
    private EntitlementRepositoryInterface $entitlementRepository;
    private ?EnrollmentRepositoryInterface $enrollmentRepository;
    private ?CompletionRepositoryInterface $completionRepository;

    public function __construct(
        ContentStructureResolver $structureResolver,
        EntitlementRepositoryInterface $entitlementRepository,
        ?EnrollmentRepositoryInterface $enrollmentRepository = null,
        ?CompletionRepositoryInterface $completionRepository = null
    ) {
        $this->structureResolver = $structureResolver;
        $this->entitlementRepository = $entitlementRepository;
        $this->enrollmentRepository = $enrollmentRepository;
        $this->completionRepository = $completionRepository;
    }

    /**
     * Determine whether a user can access a Course.
     *
     * @param int $userId The user ID (0 for guest).
     * @param int $courseId The course ID.
     * @return bool
     */
    public function canAccessCourse(int $userId, int $courseId): bool
    {
        try {
            // Step 1: Validate Course
            if (!$this->isValidCourse($courseId)) {
                return false;
            }

            // Step 2: Check Prerequisites (if enabled globally and per course)
            if (get_option('wp_academy_enable_prerequisites', false)) {
                $prerequisiteEnabled = get_post_meta($courseId, '_wp_academy_prerequisite_enabled', true) === '1';
                if ($prerequisiteEnabled) {
                    $prerequisiteCourseId = (int) get_post_meta($courseId, '_wp_academy_prerequisite_course_id', true);
                    
                    if ($prerequisiteCourseId > 0) {
                        if ($userId <= 0) {
                            return false; // Guest can't pass a prerequisite
                        }

                        $isPrerequisiteCompleted = false;
                        if ($this->completionRepository !== null) {
                            $completions = $this->completionRepository->findByUserId($userId);
                            foreach ($completions as $completion) {
                                if ($completion->getCourseId() === $prerequisiteCourseId) {
                                    $isPrerequisiteCompleted = true;
                                    break;
                                }
                            }
                        }

                        if (!$isPrerequisiteCompleted) {
                            return false; // Access Denied: Prerequisite not met
                        }
                    }
                }
            }

            // Step 3: Determine Pricing / Public Course Access
            if ($this->isResourceFree($courseId) || get_post_meta($courseId, '_wp_academy_public_course', true) === '1') {
                return true; // Guests (user_id 0) can access free or public courses
            }

            // Paid content: Guests denied
            if ($userId <= 0) {
                return false;
            }

            // Step 4: Paid Course Entitlement
            return $this->hasValidEntitlement($userId, 'course', $courseId);

        } catch (\Throwable $e) {
            // Fail closed on unexpected errors
            return false;
        }
    }

    /**
     * Determine whether a user can access a Lesson.
     *
     * @param int $userId The user ID (0 for guest).
     * @param int $lessonId The lesson ID.
     * @return bool
     */
    public function canAccessLesson(int $userId, int $lessonId): bool
    {
        try {
            // Step 1: Validate Structure
            $courseId = $this->structureResolver->resolveCourseForLesson($lessonId);

            // First, make sure they have access to the Course (which checks prerequisites and course-level entitlement)
            if (!$this->canAccessCourse($userId, $courseId)) {
                return false;
            }

            // Step 2: Check Drip Content (if enabled globally and per lesson)
            if (get_option('wp_academy_enable_drip_content', false)) {
                $dripEnabled = get_post_meta($lessonId, '_wp_academy_drip_enabled', true) === '1';
                if ($dripEnabled) {
                    $dripDelayDays = (int) get_post_meta($lessonId, '_wp_academy_drip_delay_days', true);
                    
                    if ($dripDelayDays > 0) {
                        if ($userId <= 0) {
                            return false; // Guests cannot have an enrollment date for drip
                        }

                        if ($this->enrollmentRepository !== null) {
                            $enrollments = $this->enrollmentRepository->findByStudentId($userId);
                            $enrolledAt = null;
                            foreach ($enrollments as $enrollment) {
                                if ($enrollment->getCourseId() === $courseId) {
                                    $enrolledAt = $enrollment->getCreatedAt();
                                    break;
                                }
                            }
                            
                            if ($enrolledAt) {
                                $availableDate = $enrolledAt->modify("+{$dripDelayDays} days");
                                $now = new \DateTimeImmutable('now', wp_timezone());
                                
                                if ($now < $availableDate) {
                                    return false; // Access Denied: Drip delay not reached
                                }
                            } else {
                                return false; // If drip is active but user not enrolled, deny access
                            }
                        }
                    }
                }
            }

            // Step 3: Is Lesson Free?
            if ($this->isResourceFree($lessonId)) {
                return true;
            }

            // Paid content: Guests denied
            if ($userId <= 0) {
                return false;
            }

            // Step 4: Paid Lesson -> Check Course Entitlement first
            if ($this->hasValidEntitlement($userId, 'course', $courseId)) {
                return true;
            }

            // Step 5: Check Lesson Entitlement
            if ($this->hasValidEntitlement($userId, 'lesson', $lessonId)) {
                return true;
            }

            return false;

        } catch (\Throwable $e) {
            // Fail closed (missing structure, non-lesson post type, etc.)
            return false;
        }
    }

    private function isValidCourse(int $courseId): bool
    {
        $post = get_post($courseId);
        return $post !== null && $post->post_type === CoursePostType::SLUG;
    }

    private function isResourceFree(int $resourceId): bool
    {
        $pricingMode = get_post_meta($resourceId, '_wp_academy_pricing_mode', true);
        return $pricingMode === 'free';
    }

    private function hasValidEntitlement(int $userId, string $resourceType, int $resourceId): bool
    {
        $entitlements = $this->entitlementRepository->findActiveForResource($userId, $resourceType, $resourceId);
        
        foreach ($entitlements as $entitlement) {
            // Dynamic check relies on Entitlement::isActive(), which evaluates status and expires_at against current_time
            if ($entitlement->isActive()) {
                return true;
            }
        }
        
        return false;
    }
}
