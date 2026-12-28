<?php
/**
 * Plugin Test.
 *
 * Unit tests for the Plugin class.
 *
 * @package WPAcademy\Tests\Unit\Core
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use WPAcademy\Core\Plugin;

/**
 * Class PluginTest
 *
 * Tests:
 * - Plugin instantiation.
 * - Version accessibility.
 * - Plugin file path accessibility.
 * - Plugin directory path format.
 * - Initialization does not throw.
 */
class PluginTest extends TestCase
{
    /**
     * Test that Plugin can be instantiated with version and file path.
     */
    public function testCanBeInstantiated(): void
    {
        $plugin = new Plugin('1.0.0', '/path/to/plugin.php');

        $this->assertInstanceOf(Plugin::class, $plugin);
    }

    /**
     * Test that the version is accessible after construction.
     */
    public function testVersionIsAccessible(): void
    {
        $plugin = new Plugin('1.2.3', '/path/to/plugin.php');

        $this->assertSame('1.2.3', $plugin->getVersion());
    }

    /**
     * Test that the plugin file path is accessible after construction.
     */
    public function testPluginFileIsAccessible(): void
    {
        $file   = '/path/to/wp-academy-core.php';
        $plugin = new Plugin('1.0.0', $file);

        $this->assertSame($file, $plugin->getPluginFile());
    }

    /**
     * Test that getPluginDir() returns a path ending with a trailing slash.
     */
    public function testPluginDirEndsWithTrailingSlash(): void
    {
        $plugin = new Plugin('1.0.0', '/path/to/plugin.php');
        $dir    = $plugin->getPluginDir();

        $this->assertStringEndsWith('/', $dir);
    }

    /**
     * Test that getPluginDir() returns the parent directory of the plugin file.
     */
    public function testPluginDirIsParentOfPluginFile(): void
    {
        $plugin = new Plugin('1.0.0', '/var/www/wp-content/plugins/wp-academy-core/wp-academy-core.php');
        $dir    = $plugin->getPluginDir();

        $this->assertStringContainsString('wp-academy-core', $dir);
    }

    /**
     * Test that init() can be called without throwing an exception.
     */
    public function testInitDoesNotThrow(): void
    {
        global $wpdb;
        $wpdb = new \wpdb();
        
        $plugin = new Plugin('1.0.0', '/path/to/plugin.php');
        $plugin->init();

        // If we reach here without exception, the test passes.
        $this->assertTrue(true);
    }
}
