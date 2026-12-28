<?php
/**
 * Targeted tests for admin UI fixes, settings, certificate templates, WooCommerce nonce, and checkout REST.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WP_Post;
use WP_REST_Request;
use WPAcademy\Application\Admin\CourseMetabox;
use WPAcademy\Application\Admin\InstructorAuthorization;
use WPAcademy\Application\Certificate\CertificateTemplateService;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Application\Entitlement\EntitlementService;
use WPAcademy\Application\Purchase\PurchaseService;
use WPAcademy\Content\CoursePostType;
use WPAcademy\Content\LessonPostType;
use WPAcademy\Content\QuizPostType;
use WPAcademy\Domain\Certificate\CertificateTemplate;
use WPAcademy\Domain\Certificate\CertificateTemplateRepositoryInterface;
use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Domain\Purchase\PurchaseRepositoryInterface;
use WPAcademy\Infrastructure\Payment\Gateways\AirwallexGateway;
use WPAcademy\Infrastructure\Payment\Gateways\StripeGateway;
use WPAcademy\Integrations\WooCommerce\WooCommerceAdapter;
use WPAcademy\REST\CheckoutRestController;

class AdminFixesTest extends TestCase
{
    protected function setUp(): void
    {
        $_POST = [];
        $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $GLOBALS['mock_wp_post_meta'] = [];
        $GLOBALS['mock_wp_verify_nonce_result'] = true;
        $GLOBALS['mock_current_user_can_result'] = true;
        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_post'] = null;

        if (!function_exists('wp_unslash')) {
            eval('function wp_unslash($val) { return $val; }');
        }
        if (!function_exists('sanitize_text_field')) {
            eval('function sanitize_text_field($val) { return (string) $val; }');
        }
        if (!function_exists('wp_is_post_revision')) {
            eval('function wp_is_post_revision($post_id) { global $mock_wp_is_post_revision_result; return $mock_wp_is_post_revision_result ?? false; }');
        }
        if (!function_exists('get_post_type')) {
            eval('function get_post_type($post = null) { $p = get_post($post); return $p ? $p->post_type : false; }');
        }
        if (!function_exists('delete_post_meta')) {
            eval('function delete_post_meta($post_id, $meta_key) { unset($GLOBALS["mock_wp_post_meta"][$post_id][$meta_key]); return true; }');
        }
    }

    protected function tearDown(): void
    {
        unset(
            $GLOBALS['mock_wp_post_meta'],
            $GLOBALS['mock_wp_verify_nonce_result'],
            $GLOBALS['mock_current_user_can_result'],
            $GLOBALS['mock_logged_in'],
            $GLOBALS['mock_get_post']
        );
        parent::tearDown();
    }

    public function testCourseMetaboxAssignsCertificateTemplate(): void
    {
        $auth = $this->createMock(InstructorAuthorization::class);
        $templateService = $this->createMock(CertificateTemplateService::class);
        $templateService->expects($this->once())
            ->method('assignTemplateToCourse')
            ->with(42, 7);

        $metabox = new CourseMetabox($auth, null, $templateService);
        $_POST['wp_academy_course_nonce'] = 'valid_nonce';
        $_POST['wp_academy_certificate_enabled'] = '1';
        $_POST['wp_academy_certificate_template_id'] = '7';

        $post = new WP_Post(['ID' => 42, 'post_type' => CoursePostType::SLUG]);
        $metabox->savePost(42, $post);

        $this->assertSame('1', get_post_meta(42, '_wp_academy_certificate_enabled', true));
    }

    public function testWooCommerceAdapterSavesMappingWithRenderedNonceFieldName(): void
    {
        $purchaseService = $this->createMock(PurchaseService::class);
        $entitlementService = $this->createMock(EntitlementService::class);
        $purchaseRepo = $this->createMock(PurchaseRepositoryInterface::class);
        $adapter = new WooCommerceAdapter($purchaseService, $entitlementService, $purchaseRepo);

        $GLOBALS['mock_get_post'] = static function ($id) {
            return new WP_Post(['ID' => (int) $id, 'post_type' => CoursePostType::SLUG]);
        };

        $_POST['wpa_wc_product_map_nonce'] = 'valid_nonce';
        $_POST['_wp_academy_item_type'] = 'course';
        $_POST['_wp_academy_course_id'] = '15';

        $adapter->saveProductMetabox(99);

        $this->assertSame('course', get_post_meta(99, '_wp_academy_item_type', true));
        $this->assertSame(15, get_post_meta(99, '_wp_academy_course_id', true));
    }

    public function testPostTypesUseCustomAcademyCapabilities(): void
    {
        $GLOBALS['mock_registered_post_types'] = [];
        (new CoursePostType())->register();
        (new LessonPostType())->register();
        (new QuizPostType())->register();

        foreach ([CoursePostType::SLUG, LessonPostType::SLUG, QuizPostType::POST_TYPE] as $slug) {
            $args = $GLOBALS['mock_registered_post_types'][$slug];
            $this->assertTrue($args['map_meta_cap']);
            $this->assertSame('edit_academy_courses', $args['capabilities']['edit_posts']);
            $this->assertSame('publish_academy_courses', $args['capabilities']['publish_posts']);
            $this->assertSame('edit_others_academy_courses', $args['capabilities']['edit_others_posts']);
        }
    }

    public function testCertificateTemplateServiceDeletesTemplateRecord(): void
    {
        $repo = $this->createMock(CertificateTemplateRepositoryInterface::class);
        $template = new CertificateTemplate(
            3,
            'Main Certificate',
            '/nonexistent/file.pdf',
            '{}',
            new \DateTimeImmutable(),
            new \DateTimeImmutable()
        );

        $repo->expects($this->once())->method('findById')->with(3)->willReturn($template);
        $repo->expects($this->once())->method('delete')->with(3);

        $service = new CertificateTemplateService($repo);
        $service->deleteTemplate(3);
    }

    public function testCheckoutRestControllerRejectsGuestAndFreeCourse(): void
    {
        $configService = $this->createMock(ConfigurationService::class);
        $configService->method('getConfiguration')->willReturn(new Configuration(['default_currency' => 'USD']));
        $stripe = $this->createMock(StripeGateway::class);
        $airwallex = $this->createMock(AirwallexGateway::class);

        $controller = new CheckoutRestController($configService, $stripe, $airwallex);

        $GLOBALS['mock_logged_in'] = false;
        $perm = $controller->checkPermission();
        $this->assertInstanceOf(\WP_Error::class, $perm);
        $this->assertSame(401, $perm->error_data['rest_unauthorized']['status']);

        $GLOBALS['mock_logged_in'] = true;
        $GLOBALS['mock_get_post'] = static function ($id) {
            return new WP_Post([
                'ID'          => (int) $id,
                'post_type'   => CoursePostType::SLUG,
                'post_status' => 'publish',
            ]);
        };
        update_post_meta(10, '_wp_academy_pricing_mode', 'free');

        $req = new WP_REST_Request('POST', '/academy/v1/checkout');
        $req->set_param('product_type', 'course');
        $req->set_param('product_id', 10);
        $req->set_param('provider', 'stripe');

        $resp = $controller->createCheckout($req);
        $this->assertInstanceOf(\WP_Error::class, $resp);
        $this->assertSame('not_for_sale', $resp->get_error_code());
    }

    public function testCheckoutRestControllerCreatesStripeCheckoutUrl(): void
    {
        $configService = $this->createMock(ConfigurationService::class);
        $configService->method('getConfiguration')->willReturn(new Configuration(['default_currency' => 'USD']));
        $stripe = $this->createMock(StripeGateway::class);
        $stripe->expects($this->once())
            ->method('createCheckoutSession')
            ->with(1, 10, 'course', 4950, 'USD', $this->stringContains('http'))
            ->willReturn('https://checkout.stripe.com/c/pay/cs_test_123');
        $airwallex = $this->createMock(AirwallexGateway::class);

        $controller = new CheckoutRestController($configService, $stripe, $airwallex);

        $GLOBALS['mock_get_post'] = static function ($id) {
            return new WP_Post([
                'ID'          => (int) $id,
                'post_type'   => CoursePostType::SLUG,
                'post_status' => 'publish',
            ]);
        };
        update_post_meta(10, '_wp_academy_pricing_mode', 'paid');
        update_post_meta(10, '_wp_academy_price', 49.50);

        $req = new WP_REST_Request('POST', '/academy/v1/checkout');
        $req->set_param('product_type', 'course');
        $req->set_param('product_id', 10);
        $req->set_param('provider', 'stripe');

        $resp = $controller->createCheckout($req);
        $this->assertInstanceOf(\WP_REST_Response::class, $resp);
        $this->assertSame(200, $resp->get_status());
        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_123', $resp->get_data()['checkout_url']);
    }

    public function testAdminMenuUsesManageAcademyOptionsForCertificates(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 4) . '/includes/Application/Admin/AdminMenuRegistrar.php');
        $this->assertStringContainsString("'manage_academy_options',\n                'wp-academy-certificates'", str_replace("\r\n", "\n", $source));
        $this->assertStringNotContainsString("'manage_options'", $source);
    }
}
