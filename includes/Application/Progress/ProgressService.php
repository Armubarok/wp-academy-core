<?php
/**
 * Progress Service.
 *
 * @package WPAcademy\Application\Progress
 */

declare(strict_types=1);

namespace WPAcademy\Application\Progress;

use WPAcademy\Application\Access\AccessManager;
use WPAcademy\Domain\Progress\Progress;
use WPAcademy\Domain\Progress\ProgressRepositoryInterface;

class ProgressService
{
    private ProgressRepositoryInterface $progressRepository;
    private AccessManager $accessManager;

    public function __construct(
        ProgressRepositoryInterface $progressRepository,
        AccessManager $accessManager
    ) {
        $this->progressRepository = $progressRepository;
        $this->accessManager = $accessManager;
    }

    /**
     * Update progress for a user and lesson.
     *
     * @param int $userId
     * @param int $lessonId
     * @param int $percent
     * @return Progress
     * @throws \RuntimeException If user cannot access the lesson.
     * @throws \InvalidArgumentException If inputs are invalid.
     */
    public function updateProgress(int $userId, int $lessonId, int $percent): Progress
    {
        if ($userId <= 0) {
            throw new \RuntimeException("Guests cannot persist progress.");
        }

        // Access Rule: User must have valid access
        if (!$this->accessManager->canAccessLesson($userId, $lessonId)) {
            throw new \RuntimeException("User does not have access to this lesson.");
        }

        $progress = $this->progressRepository->findByUserAndLesson($userId, $lessonId);
        
        if ($progress === null) {
            $progress = Progress::createNew($userId, $lessonId);
        }
        
        $progress->updateProgress($percent);

        return $this->progressRepository->save($progress);
    }

    /**
     * Find all progress records for a user.
     *
     * @param int $userId
     * @return Progress[]
     */
    public function findByUserId(int $userId): array
    {
        return $this->progressRepository->findByUserId($userId);
    }

    /**
     * Get progress for a specific lesson.
     *
     * @param int $userId
     * @param int $lessonId
     * @return Progress|null
     */
    public function getProgressForLesson(int $userId, int $lessonId): ?Progress
    {
        return $this->progressRepository->findByUserAndLesson($userId, $lessonId);
    }

    /**
     * Get progress for multiple lessons.
     *
     * @param int $userId
     * @param int[] $lessonIds
     * @return Progress[]
     */
    public function getProgressForLessons(int $userId, array $lessonIds): array
    {
        return $this->progressRepository->findByUserAndLessons($userId, $lessonIds);
    }
    /**
     * Find all progress records with pagination.
     *
     * @param int $limit
     * @param int $offset
     * @return Progress[]
     */
    public function findAll(int $limit = 20, int $offset = 0): array
    {
        return $this->progressRepository->findAll($limit, $offset);
    }

    /**
     * Count all progress records.
     *
     * @return int
     */
    public function countAll(): int
    {
        return $this->progressRepository->countAll();
    }
}
