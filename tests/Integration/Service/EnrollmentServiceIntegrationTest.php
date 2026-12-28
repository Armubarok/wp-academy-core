<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Service;

use WP_UnitTestCase;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Infrastructure\Enrollment\WpdbEnrollmentRepository;
use WPAcademy\Content\CoursePostType;
use RuntimeException;
use InvalidArgumentException;

class EnrollmentServiceIntegrationTest extends WP_UnitTestCase
{
    private EnrollmentService $service;

    public function setUp(): void
    {
        parent::setUp();
        global $wpdb;
        $repository = new WpdbEnrollmentRepository($wpdb);
        $this->service = new EnrollmentService($repository);
    }

    public function test_create_and_read_enrollment(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        // CREATE
        $enrollment = $this->service->enroll($userId, $courseId);

        $this->assertGreaterThan(0, $enrollment->getId());
        $this->assertEquals($userId, $enrollment->getUserId());
        $this->assertEquals($courseId, $enrollment->getCourseId());
        $this->assertEquals('active', $enrollment->getStatus());

        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}academy_enrollments WHERE id = %d",
            $enrollment->getId()
        ));
        $this->assertNotNull($row);
        $this->assertEquals($userId, $row->user_id);
        $this->assertEquals($courseId, $row->course_id);
        $this->assertEquals('active', $row->status);

        // READ
        $readEnrollment = $this->service->getEnrollment((int)$enrollment->getId());
        $this->assertEquals($enrollment->getId(), $readEnrollment->getId());
        $this->assertEquals($userId, $readEnrollment->getUserId());
    }

    public function test_read_missing_enrollment_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Enrollment not found.');
        $this->service->getEnrollment(999999);
    }

    public function test_update_enrollment_status(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $enrollment = $this->service->enroll($userId, $courseId);
        
        // UPDATE
        $this->service->updateStatus((int)$enrollment->getId(), 'completed');

        // Verify physical database row
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT status FROM {$wpdb->prefix}academy_enrollments WHERE id = %d",
            $enrollment->getId()
        ));
        $this->assertEquals('completed', $row->status);

        $updated = $this->service->getEnrollment((int)$enrollment->getId());
        $this->assertEquals('completed', $updated->getStatus());
    }

    public function test_duplicate_enrollment_throws(): void
    {
        $userId = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $this->service->enroll($userId, $courseId);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Student is already enrolled in this course.');
        $this->service->enroll($userId, $courseId);
    }

    public function test_enrollment_requires_valid_user(): void
    {
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('WordPress user not found.');
        $this->service->enroll(999999, $courseId);
    }

    public function test_enrollment_requires_valid_course(): void
    {
        $userId = $this->factory->user->create();
        
        // Not a course post type
        $postId = $this->factory->post->create(['post_type' => 'post']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Course not found.');
        $this->service->enroll($userId, $postId);
    }

    public function test_get_enrollments_for_student_isolation(): void
    {
        $userA = $this->factory->user->create();
        $userB = $this->factory->user->create();
        $courseId = $this->factory->post->create(['post_type' => CoursePostType::SLUG]);

        $this->service->enroll($userA, $courseId);
        
        $enrollmentsA = $this->service->getEnrollmentsForStudent($userA);
        $enrollmentsB = $this->service->getEnrollmentsForStudent($userB);

        $this->assertCount(1, $enrollmentsA);
        $this->assertCount(0, $enrollmentsB, 'User B should not see User A\'s enrollments.');
    }
}
