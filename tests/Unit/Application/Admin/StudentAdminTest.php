<?php
/**
 * Student Admin Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\StudentAdmin;
use WPAcademy\Application\Enrollment\EnrollmentService;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;
use WPAcademy\Domain\Enrollment\Enrollment;

use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Progress\ProgressService;
use WPAcademy\Application\Quiz\QuizAttemptService;
use WPAcademy\Application\Certificate\CertificateService;
use WPAcademy\Application\Completion\CourseCompletionService;

class StudentAdminTest extends TestCase
{
    private $enrollmentServiceMock;
    private $purchaseRepoMock;
    private $entitlementServiceMock;
    private $progressServiceMock;
    private $quizAttemptServiceMock;
    private $certificateServiceMock;
    private $completionServiceMock;
    private $configurationServiceMock;
    private $studentAdmin;

    protected function setUp(): void
    {
        $this->enrollmentServiceMock = $this->createMock(EnrollmentService::class);
        $this->purchaseRepoMock = $this->createMock(PurchaseRepositoryInterface::class);
        $this->entitlementServiceMock = $this->createMock(EntitlementService::class);
        $this->progressServiceMock = $this->createMock(ProgressService::class);
        $this->quizAttemptServiceMock = $this->createMock(QuizAttemptService::class);
        $this->certificateServiceMock = $this->createMock(CertificateService::class);
        $this->completionServiceMock = $this->createMock(CourseCompletionService::class);
        $this->configurationServiceMock = $this->createMock(\WPAcademy\Application\Configuration\ConfigurationService::class);

        $this->studentAdmin = new StudentAdmin(
            $this->enrollmentServiceMock,
            $this->purchaseRepoMock,
            $this->entitlementServiceMock,
            $this->progressServiceMock,
            $this->quizAttemptServiceMock,
            $this->certificateServiceMock,
            $this->completionServiceMock,
            $this->configurationServiceMock
        );

        // Reset superglobals
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $GLOBALS['mock_get_post'] = null;

        // Mock WP functions
        if (!function_exists('current_user_can')) {
            eval('
                function current_user_can($cap) {
                    global $mock_current_user_can_result;
                    return $mock_current_user_can_result ?? true;
                }
            ');
        }

        if (!function_exists('wp_die')) {
            eval('
                function wp_die($message = "") {
                    throw new \Exception("wp_die called: " . $message);
                }
            ');
        }

        if (!function_exists('get_userdata')) {
            eval('
                function get_userdata($id) {
                    global $mock_get_userdata_result;
                    return $mock_get_userdata_result ?? false;
                }
            ');
        }
        
        if (!function_exists('absint')) {
            eval('
                function absint($val) {
                    return abs((int) $val);
                }
            ');
        }
        
        if (!function_exists('esc_html')) {
            eval('
                function esc_html($val) {
                    return htmlspecialchars((string) $val);
                }
            ');
        }

        if (!function_exists('wp_verify_nonce')) {
            eval('
                function wp_verify_nonce($nonce, $action = -1) {
                    global $mock_wp_verify_nonce_result;
                    return $mock_wp_verify_nonce_result ?? true;
                }
            ');
        }
        
        if (!function_exists('sanitize_text_field')) {
            eval('
                function sanitize_text_field($val) {
                    return $val;
                }
            ');
        }

        if (!function_exists('wp_unslash')) {
            eval('
                function wp_unslash($val) {
                    return $val;
                }
            ');
        }
        
        if (!function_exists('add_action')) {
            eval('
                function add_action($hook, $callback) {
                    // no-op for tests
                }
            ');
        }
    }

    protected function tearDown(): void
    {
        $GLOBALS['mock_current_user_can_result'] = null;
        $GLOBALS['mock_get_userdata_result'] = null;
        $GLOBALS['mock_wp_verify_nonce_result'] = null;
        $GLOBALS['mock_get_post'] = null;
        parent::tearDown();
    }

    public function testRenderStudentListDiesIfUnauthorized()
    {
        global $mock_current_user_can_result;
        $mock_current_user_can_result = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called');

        $this->studentAdmin->renderStudentList();
    }

    public function testRenderStudentDetailDiesIfUnauthorized()
    {
        global $mock_current_user_can_result;
        $mock_current_user_can_result = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called');

        $this->studentAdmin->renderStudentDetail();
    }

    public function testRenderStudentDetailDiesIfNoUserId()
    {
        global $mock_current_user_can_result;
        $mock_current_user_can_result = true;
        
        $_GET = []; // missing user_id

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid user ID.');

        $this->studentAdmin->renderStudentDetail();
    }

    public function testRenderStudentDetailDiesIfUserNotFound()
    {
        global $mock_current_user_can_result, $mock_get_userdata_result;
        $mock_current_user_can_result = true;

        $_GET['user_id'] = '10';
        $mock_get_userdata_result = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Student not found.');

        $this->studentAdmin->renderStudentDetail();
    }

    public function testRenderStudentDetailAllowsNonStudentRoleAndFormatsPurchaseAndProgress()
    {
        global $mock_current_user_can_result, $mock_get_userdata_result;
        $mock_current_user_can_result = true;
        $_GET['user_id'] = '10';
        $mock_get_userdata_result = (object) [
            'ID'           => 10,
            'roles'        => ['customer'],
            'display_name' => 'Customer User',
            'user_email'   => 'customer@example.com',
        ];

        $purchase = new \WPAcademy\Domain\Purchase\Purchase(
            10,
            'course',
            20,
            19900,
            'USD',
            'completed',
            'woocommerce',
            'ORD-1',
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            5
        );
        $progress = new \WPAcademy\Domain\Progress\Progress(
            10,
            30,
            75,
            new \DateTimeImmutable(),
            new \DateTimeImmutable(),
            null,
            null,
            null,
            7
        );

        $this->enrollmentServiceMock->method('getEnrollmentsForStudent')->with(10)->willReturn([]);
        $this->purchaseRepoMock->method('findByUser')->with(10)->willReturn([$purchase]);
        $this->entitlementServiceMock->method('findByUserId')->with(10)->willReturn([]);
        $this->progressServiceMock->method('findByUserId')->with(10)->willReturn([$progress]);
        $this->quizAttemptServiceMock->method('findByUserId')->with(10)->willReturn([]);
        $this->certificateServiceMock->method('findByUserId')->with(10)->willReturn([]);
        $this->completionServiceMock->method('findByUserId')->with(10)->willReturn([]);

        ob_start();
        $this->studentAdmin->renderStudentDetail();
        $output = ob_get_clean();

        $this->assertStringContainsString('Student Details: Customer User', $output);
        $this->assertStringContainsString('customer', $output);
        $this->assertStringContainsString('199.00', $output);
        $this->assertStringContainsString('75%', $output);
    }

    public function testRenderStudentDetailShowsEnrollments()
    {
        global $mock_current_user_can_result, $mock_get_userdata_result;
        $mock_current_user_can_result = true;
        $_GET['user_id'] = '10';
        $mock_get_userdata_result = (object) [
            'ID' => 10,
            'roles' => ['student'],
            'display_name' => 'John Doe',
            'user_email' => 'john@example.com'
        ];

        $enrollment = new Enrollment(10, 20, 'active', null, null, null, 1);
        
        $this->enrollmentServiceMock->expects($this->once())
            ->method('getEnrollmentsForStudent')
            ->with(10)
            ->willReturn([$enrollment]);

        $this->purchaseRepoMock->expects($this->once())
            ->method('findByUser')
            ->with(10)
            ->willReturn([]);

        $this->entitlementServiceMock->expects($this->once())
            ->method('findByUserId')
            ->with(10)
            ->willReturn([]);

        $this->progressServiceMock->expects($this->once())
            ->method('findByUserId')
            ->with(10)
            ->willReturn([]);

        $this->quizAttemptServiceMock->expects($this->once())
            ->method('findByUserId')
            ->with(10)
            ->willReturn([]);

        $this->certificateServiceMock->expects($this->once())
            ->method('findByUserId')
            ->with(10)
            ->willReturn([]);

        $this->completionServiceMock->expects($this->once())
            ->method('findByUserId')
            ->with(10)
            ->willReturn([]);

        ob_start();
        $this->studentAdmin->renderStudentDetail();
        $output = ob_get_clean();

        $this->assertStringContainsString('Student Details: John Doe', $output);
        $this->assertStringContainsString('john@example.com', $output);
        $this->assertStringContainsString('Enrollments', $output);
        $this->assertStringContainsString('Purchase History', $output);
        $this->assertStringContainsString('Entitlements', $output);
        $this->assertStringContainsString('Progress', $output);
        $this->assertStringContainsString('Quiz Attempts', $output);
        $this->assertStringContainsString('Certificates', $output);
        $this->assertStringContainsString('Completion', $output);
    }

    public function testStatusMutationSucceeds()
    {
        global $mock_current_user_can_result, $mock_get_userdata_result, $mock_wp_verify_nonce_result;
        $mock_current_user_can_result = true;
        $_GET['user_id'] = '10';
        $mock_get_userdata_result = (object) [
            'ID' => 10,
            'roles' => ['student'],
            'display_name' => 'John Doe',
            'user_email' => 'john@example.com'
        ];

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['wp_academy_enrollment_action'] = 'update_status';
        $_POST['wp_academy_student_nonce'] = 'good_nonce';
        $_POST['enrollment_id'] = '1';
        $_POST['enrollment_status'] = 'suspended';
        
        $mock_wp_verify_nonce_result = true;

        $enrollment = new Enrollment(10, 20, 'active', null, null, null, 1);

        $this->enrollmentServiceMock->expects($this->once())
            ->method('getEnrollment')
            ->with(1)
            ->willReturn($enrollment);

        $this->enrollmentServiceMock->expects($this->once())
            ->method('updateStatus')
            ->with(1, 'suspended');
            
        $this->enrollmentServiceMock->method('getEnrollmentsForStudent')->willReturn([$enrollment]);

        ob_start();
        $this->studentAdmin->renderStudentDetail();
        ob_end_clean();
    }

    public function testStatusMutationFailsIdorProtection()
    {
        global $mock_current_user_can_result, $mock_get_userdata_result, $mock_wp_verify_nonce_result;
        $mock_current_user_can_result = true;
        $_GET['user_id'] = '10'; // We are viewing student 10
        $mock_get_userdata_result = (object) [
            'ID' => 10,
            'roles' => ['student'],
            'display_name' => 'John Doe',
            'user_email' => 'john@example.com'
        ];

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['wp_academy_enrollment_action'] = 'update_status';
        $_POST['wp_academy_student_nonce'] = 'good_nonce';
        $_POST['enrollment_id'] = '999';
        $_POST['enrollment_status'] = 'suspended';
        
        $mock_wp_verify_nonce_result = true;

        // Enrollment 999 belongs to student 50, NOT 10!
        $enrollment = new Enrollment(50, 20, 'active', null, null, null, 999);

        $this->enrollmentServiceMock->expects($this->once())
            ->method('getEnrollment')
            ->with(999)
            ->willReturn($enrollment);

        // IDOR protection should prevent update
        $this->enrollmentServiceMock->expects($this->never())
            ->method('updateStatus');
            
        $this->enrollmentServiceMock->method('getEnrollmentsForStudent')->willReturn([]);

        ob_start();
        $this->studentAdmin->renderStudentDetail();
        $output = ob_end_clean();
    }
}
