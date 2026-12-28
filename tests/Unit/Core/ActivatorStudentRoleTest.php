<?php
/**
 * Activator Student Role Test.
 *
 * @package WPAcademy\Tests\Unit\Core
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use WPAcademy\Core\Activator;

class ActivatorStudentRoleTest extends TestCase
{
    protected function setUp(): void
    {
        // Mock WordPress functions
        if (!function_exists('add_role')) {
            eval('
                function add_role($role, $display_name, $capabilities = []) {
                    global $mock_roles;
                    if (!isset($mock_roles)) {
                        $mock_roles = [];
                    }
                    $mock_roles[$role] = $capabilities;
                }
            ');
        }
        
        if (!function_exists('get_role')) {
            eval('
                function get_role($role) {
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
        
        if (!function_exists('update_option')) {
            eval('
                function update_option($option, $value) {
                    return true;
                }
            ');
        }
    }

    public function testStudentRoleIsRegisteredWithoutAdminCapabilities()
    {
        $GLOBALS['mock_wp_roles'] = [];

        // We use Reflection to call the protected method registerRolesAndCapabilities
        $reflection = new \ReflectionClass(Activator::class);
        $method = $reflection->getMethod('registerRolesAndCapabilities');
        $method->setAccessible(true);
        $method->invoke(null);

        $this->assertArrayHasKey('student', $GLOBALS['mock_wp_roles']);
        $this->assertArrayHasKey('read', $GLOBALS['mock_wp_roles']['student']['capabilities']);
        
        $prohibited = [
            'manage_academy_options',
            'edit_academy_courses',
            'edit_others_academy_courses',
            'read_academy_reports',
            'manage_academy_students'
        ];

        foreach ($prohibited as $cap) {
            $this->assertArrayNotHasKey($cap, $GLOBALS['mock_wp_roles']['student']['capabilities'], "Student role must not have capability: $cap");
        }
    }
}
