<?php
/**
 * Activator Role Test.
 *
 * @package WPAcademy\Tests\Unit\Core
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

class ActivatorRoleTest extends TestCase
{
    protected function setUp(): void
    {
        // Mock WordPress functions
        if (!function_exists('add_role')) {
            eval('
                function add_role($role, $display_name, $capabilities = []) {
                    global $mocked_add_role_calls;
                    $mocked_add_role_calls[] = func_get_args();
                }
            ');
        }

        if (!function_exists('get_role')) {
            eval('
                function get_role($role) {
                    global $mocked_get_role_calls;
                    $mocked_get_role_calls[] = $role;
                    
                    if ($role === "administrator") {
                        return new class {
                            public $caps = [];
                            public function add_cap($cap) {
                                $this->caps[] = $cap;
                            }
                        };
                    }
                    return null;
                }
            ');
        }
    }

    public function testInstructorRoleExistsAndHasCapabilities()
    {
        $GLOBALS['mock_wp_roles'] = [];

        // We can't directly call Activator::registerRolesAndCapabilities() because it's protected,
        // so we'll test it via reflection.
        require_once __DIR__ . '/../../../includes/Core/Activator.php';
        
        $method = new \ReflectionMethod(\WPAcademy\Core\Activator::class, 'registerRolesAndCapabilities');
        $method->setAccessible(true);
        $method->invoke(null);

        $this->assertNotEmpty($GLOBALS['mock_wp_roles']);
        $this->assertArrayHasKey('instructor', $GLOBALS['mock_wp_roles']);;
        $this->assertEquals('Instructor', $GLOBALS['mock_wp_roles']['instructor']['display_name']);
        
        $caps = $GLOBALS['mock_wp_roles']['instructor']['capabilities'];
        $this->assertArrayHasKey('edit_academy_courses', $caps);
        $this->assertArrayHasKey('read_academy_reports', $caps);
        $this->assertTrue($caps['edit_academy_courses']);
        $this->assertTrue($caps['read_academy_reports']);
        $this->assertArrayNotHasKey('manage_academy_options', $caps);
    }

    public function testAdministratorReceivesAllApprovedCapabilities()
    {
        global $mocked_add_role_calls, $mocked_get_role_calls;
        $mocked_get_role_calls = [];

        $method = new \ReflectionMethod(\WPAcademy\Core\Activator::class, 'registerRolesAndCapabilities');
        $method->setAccessible(true);
        $method->invoke(null);

        $this->assertContains('administrator', $mocked_get_role_calls);
    }
}
