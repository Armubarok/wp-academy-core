<?php
declare(strict_types=1);

namespace WPAcademy\Tests\Integration\REST;

use WP_UnitTestCase;
use WP_REST_Request;
use WP_REST_Server;

class RestIntegrationTest extends WP_UnitTestCase
{
    /**
     * @var WP_REST_Server
     */
    protected $server;

    public function setUp(): void
    {
        parent::setUp();
        
        global $wp_rest_server;
        if (empty($wp_rest_server)) {
            $wp_rest_server = new WP_REST_Server();
            do_action('rest_api_init', $wp_rest_server);
        }
        $this->server = $wp_rest_server;
    }

    public function tearDown(): void
    {
        parent::tearDown();
    }

    public function testRouteInventory()
    {
        $routes = $this->server->get_routes();

        $expectedRoutes = [
            '/academy/v1/webhooks/stripe' => 'POST',
            '/academy/v1/webhooks/airwallex' => 'POST',
            '/academy/v1/courses' => 'GET',
            '/academy/v1/courses/(?P<id>[\d]+)' => 'GET',
            '/academy/v1/me/courses' => 'GET',
            '/academy/v1/me/quizzes' => 'GET',
            '/academy/v1/me/certificates' => 'GET',
            '/academy/v1/me/purchases' => 'GET',
            '/academy/v1/me/entitlements' => 'GET',
        ];

        foreach ($expectedRoutes as $route => $method) {
            $this->assertArrayHasKey($route, $routes, "Route $route is not registered.");
            
            // Validate methods
            $routeMethods = array_keys($routes[$route][0]['methods']);
            $this->assertContains($method, $routeMethods, "Route $route does not support $method.");
        }
    }

    public function testAnonymousAccessToMeEndpointsReturns401()
    {
        $endpoints = [
            '/academy/v1/me/courses',
            '/academy/v1/me/quizzes',
            '/academy/v1/me/certificates',
            '/academy/v1/me/purchases',
            '/academy/v1/me/entitlements',
        ];

        foreach ($endpoints as $endpoint) {
            $request = new WP_REST_Request('GET', $endpoint);
            $response = $this->server->dispatch($request);

            $this->assertEquals(401, $response->get_status(), "Endpoint $endpoint should return 401 for anonymous access.");
        }
    }

    public function testAnonymousAccessToCourseDetailReturns401()
    {
        $request = new WP_REST_Request('GET', '/academy/v1/courses/1');
        $response = $this->server->dispatch($request);
        
        $this->assertEquals(401, $response->get_status(), "Endpoint /courses/1 should return 401 for anonymous access.");
    }

    public function testPublicCourseEndpoint()
    {
        $instructorId = $this->factory->user->create(['role' => 'administrator']);
        $publishedId = $this->factory->post->create([
            'post_type'   => 'wp_academy_course',
            'post_status' => 'publish',
            'post_title'  => 'Published REST Course',
            'post_author' => $instructorId,
        ]);
        $draftId = $this->factory->post->create([
            'post_type'   => 'wp_academy_course',
            'post_status' => 'draft',
            'post_title'  => 'Draft REST Course',
            'post_author' => $instructorId,
        ]);

        $request = new WP_REST_Request('GET', '/academy/v1/courses');
        $request->set_param('per_page', 10);
        $request->set_param('page', 1);
        $response = $this->server->dispatch($request);

        $this->assertEquals(200, $response->get_status());
        $data = $response->get_data();
        $ids = array_column($data['items'], 'id');
        $this->assertContains($publishedId, $ids);
        $this->assertNotContains($draftId, $ids);
        $this->assertSame(10, $data['pagination']['per_page']);
        $this->assertGreaterThanOrEqual(1, $data['pagination']['total']);
    }

    public function testCourseDetailAuthorization()
    {
        $studentId = $this->factory->user->create(['role' => 'subscriber']);
        $otherStudentId = $this->factory->user->create(['role' => 'subscriber']);
        
        // Setup course
        global $wpdb;
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_status' => 'publish']);
        
        // Give Student 1 access via Entitlements
        $wpdb->insert($wpdb->prefix . 'academy_entitlements', [
            'user_id' => $studentId,
            'resource_type' => 'course',
            'resource_id' => $courseId,
            'source' => 'purchase',
            'purchase_id' => 1,
            'status' => 'active',
            'granted_at' => current_time('mysql'),
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ]);

        wp_set_current_user($studentId);
        
        $request = new WP_REST_Request('GET', '/academy/v1/courses/' . $courseId);
        $response = $this->server->dispatch($request);

        // Course doesn't physically exist in WP_Query, might fail in service layer, but auth should pass
        // Let's check status isn't 401 or 403.
        $this->assertNotEquals(401, $response->get_status());
        $this->assertNotEquals(403, $response->get_status());
        
        // Now test Student 2
        wp_set_current_user($otherStudentId);
        $request2 = new WP_REST_Request('GET', '/academy/v1/courses/' . $courseId);
        $response2 = $this->server->dispatch($request2);
        
        $this->assertEquals(403, $response2->get_status(), "Student without entitlement should get 403.");
        
        wp_set_current_user(0);
    }

    public function testStudentIsolationAndIdor()
    {
        // Setup students
        $studentA = $this->factory->user->create(['role' => 'subscriber']);
        $studentB = $this->factory->user->create(['role' => 'subscriber']);
        
        global $wpdb;
        $courseId = $this->factory->post->create(['post_type' => 'wp_academy_course', 'post_status' => 'publish']);
        
        // Student A Data
        $wpdb->insert($wpdb->prefix . 'academy_purchases', [
            'user_id' => $studentA,
            'product_type' => 'course',
            'product_id' => $courseId,
            'amount_minor_units' => 1000,
            'currency' => 'USD',
            'status' => 'completed',
            'provider' => 'woocommerce',
            'provider_reference' => 'order_1',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ]);
        
        // Student B Data
        $wpdb->insert($wpdb->prefix . 'academy_purchases', [
            'user_id' => $studentB,
            'product_type' => 'course',
            'product_id' => $courseId,
            'amount_minor_units' => 2000,
            'currency' => 'USD',
            'status' => 'completed',
            'provider' => 'woocommerce',
            'provider_reference' => 'order_2',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ]);

        wp_set_current_user($studentA);
        
        $request = new WP_REST_Request('GET', '/academy/v1/me/purchases');
        $response = $this->server->dispatch($request);
        
        $this->assertEquals(200, $response->get_status());
        $data = $response->get_data();
        
        $this->assertCount(1, $data['items']);
        $this->assertEquals('order_1', $data['items'][0]['provider_reference']);
        
        // IDOR Test: Is it possible to pass user_id parameter to override?
        $requestIdor = new WP_REST_Request('GET', '/academy/v1/me/purchases');
        $requestIdor->set_param('user_id', $studentB);
        $responseIdor = $this->server->dispatch($requestIdor);
        
        $dataIdor = $responseIdor->get_data();
        // Should STILL only show order_1
        $this->assertCount(1, $dataIdor['items']);
        $this->assertEquals('order_1', $dataIdor['items'][0]['provider_reference'], "IDOR override should be ignored.");
        
        wp_set_current_user(0);
    }

    public function testPaginationLimits()
    {
        $studentId = $this->factory->user->create(['role' => 'subscriber']);
        wp_set_current_user($studentId);
        
        $request = new WP_REST_Request('GET', '/academy/v1/me/courses');
        $request->set_param('per_page', 9999);
        $response = $this->server->dispatch($request);
        
        // Based on router behavior, it rejects per_page > 100 at the routing level (400 Bad Request)
        $this->assertEquals(400, $response->get_status(), "Pagination per_page > 100 should be rejected.");
        
        // Negative page
        $requestNegative = new WP_REST_Request('GET', '/academy/v1/me/courses');
        $requestNegative->set_param('page', -5);
        $responseNegative = $this->server->dispatch($requestNegative);
        
        $this->assertEquals(400, $responseNegative->get_status(), "Negative page should be rejected by router regex.");
        
        wp_set_current_user(0);
    }

    public function testParameterValidation()
    {
        // Test invalid course ID (string)
        $request = new WP_REST_Request('GET', '/academy/v1/courses/abc');
        $response = $this->server->dispatch($request);
        
        // WordPress REST router should return 404 No Route for non-matching regex
        $this->assertEquals(404, $response->get_status(), "Invalid parameter should be rejected by router regex.");
    }

    public function testResponseSchemaLeakage()
    {
        $studentId = $this->factory->user->create(['role' => 'subscriber']);
        wp_set_current_user($studentId);
        
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'academy_purchases', [
            'user_id' => $studentId,
            'product_type' => 'course',
            'product_id' => 9999,
            'amount_minor_units' => 1000,
            'currency' => 'USD',
            'status' => 'completed',
            'provider' => 'woocommerce',
            'provider_reference' => 'order_schema',
            'created_at' => current_time('mysql'),
            'updated_at' => current_time('mysql'),
        ]);

        $request = new WP_REST_Request('GET', '/academy/v1/me/purchases');
        $response = $this->server->dispatch($request);
        
        $data = $response->get_data();
        $item = $data['items'][0];
        
        $this->assertArrayHasKey('id', $item);
        // Ensure no internal DB id leaks if not intended, wait, 'id' is intended.
        // Let's check for 'user_id' - shouldn't be exposed usually
        $this->assertArrayNotHasKey('user_id', $item, "Response should not leak internal user_id");
        $this->assertArrayNotHasKey('created_at', $item, "Check date formatting vs raw");
        
        wp_set_current_user(0);
    }

    public function testWebhookSecurity()
    {
        // Stripe webhook without signature
        $request = new WP_REST_Request('POST', '/academy/v1/webhooks/stripe');
        $request->set_body(json_encode(['type' => 'payment_intent.succeeded']));
        $response = $this->server->dispatch($request);
        
        // The webhook does not require authentication (permission_callback = __return_true)
        // But StripeGateway should reject invalid/missing signature, throwing Exception, which becomes 401.
        $this->assertEquals(401, $response->get_status(), "Webhook should reject without signature");
    }
}
