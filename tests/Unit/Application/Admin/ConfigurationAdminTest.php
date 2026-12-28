<?php
/**
 * Configuration Admin Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Admin
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Admin;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Admin\ConfigurationAdmin;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Domain\Configuration\Configuration;

class ConfigurationAdminTest extends TestCase
{
    private $configurationServiceMock;
    private $configurationAdmin;

    protected function setUp(): void
    {
        $this->configurationServiceMock = $this->createMock(ConfigurationService::class);
        $this->configurationAdmin = new ConfigurationAdmin($this->configurationServiceMock);

        // Reset superglobals
        $_GET = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        
        $GLOBALS['mock_current_user_can'] = true;
        
        if (!function_exists('WPAcademy\Tests\Unit\Application\Admin\wp_verify_nonce')) {

        }
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['mock_current_user_can']);
        parent::tearDown();
    }

    public function testConfigurationPageRejectsUnauthorizedUser()
    {
        $GLOBALS['mock_current_user_can'] = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called: You are not allowed to access this page.');

        $this->configurationAdmin->renderConfigurationPage();
    }

    public function testConfigurationPageLoadsConfiguration()
    {
        $config = new Configuration();
        
        $this->configurationServiceMock->expects($this->once())
            ->method('getConfiguration')
            ->willReturn($config);

        ob_start();
        $this->configurationAdmin->renderConfigurationPage();
        $output = ob_get_clean();
        
        $this->assertStringContainsString('System Configuration', $output);
    }

    public function testConfigurationPageRendersConfigurationForm()
    {
        $config = new Configuration(['admin_items_per_page' => 45]);
        $this->configurationServiceMock->method('getConfiguration')->willReturn($config);

        ob_start();
        $this->configurationAdmin->renderConfigurationPage();
        $output = ob_get_clean();

        $this->assertStringContainsString('System Settings', $output);
        $this->assertStringContainsString('name="admin_items_per_page"', $output);
        $this->assertStringContainsString('value="45"', $output);
    }

    public function testSaveConfigurationFailsIfNonceMissing()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        // Nonce missing

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called: Security check failed. Invalid nonce.');

        $this->configurationAdmin->renderConfigurationPage();
    }

    public function testSaveConfigurationFailsIfNonceInvalid()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        $_POST['academy_config_nonce'] = 'invalid_nonce';
        $GLOBALS['mock_wp_verify_nonce'] = false;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called: Security check failed. Invalid nonce.');

        $this->configurationAdmin->renderConfigurationPage();
    }

    public function testSaveConfigurationRejectsUnauthorizedUser()
    {
        $GLOBALS['mock_current_user_can'] = false;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        $_POST['academy_config_nonce'] = 'valid_nonce';

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('wp_die called: You are not allowed to access this page.');

        $this->configurationAdmin->renderConfigurationPage();
    }

    public function testSaveConfigurationDelegatesToConfigurationService()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        $_POST['academy_config_nonce'] = 'valid_nonce';
        $GLOBALS['mock_wp_verify_nonce'] = true;

        $config = new Configuration();
        
        $this->configurationServiceMock->expects($this->once())
            ->method('getConfiguration')
            ->willReturn($config);
            
        $this->configurationServiceMock->expects($this->once())
            ->method('updateConfiguration')
            ->with($this->identicalTo($config));

        try {
            ob_start();
            $this->configurationAdmin->renderConfigurationPage();
            ob_end_clean();
        } catch (\Error $e) {
            ob_end_clean();
            // It will hit wp_safe_redirect exception from stub
            if (!str_contains($e->getMessage(), 'wp_safe_redirect called')) {
                throw $e;
            }
        }
    }

    public function testSaveConfigurationSanitizesSupportedValues()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        $_POST['academy_config_nonce'] = 'valid_nonce';
        $_POST['admin_items_per_page'] = '250'; // Exceeds max 100
        $GLOBALS['mock_wp_verify_nonce'] = true;

        $config = new Configuration();
        
        $this->configurationServiceMock->expects($this->once())
            ->method('getConfiguration')
            ->willReturn($config);
            
        $this->configurationServiceMock->expects($this->once())
            ->method('updateConfiguration')
            ->with($this->callback(function (Configuration $savedConfig) {
                return $savedConfig->get('admin_items_per_page') === 100;
            }));

        try {
            ob_start();
            $this->configurationAdmin->renderConfigurationPage();
            ob_end_clean();
        } catch (\Error $e) {
            ob_end_clean();
            if (!str_contains($e->getMessage(), 'wp_safe_redirect called')) {
                throw $e;
            }
        }
    }
    
    public function testSaveConfigurationHandlesApplicationException()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['action'] = 'save_academy_configuration';
        $_POST['academy_config_nonce'] = 'valid_nonce';
        $GLOBALS['mock_wp_verify_nonce'] = true;

        $config = new Configuration();
        
        $this->configurationServiceMock->method('getConfiguration')->willReturn($config);
        $this->configurationServiceMock->method('updateConfiguration')->willThrowException(new \RuntimeException('DB error'));

        ob_start();
        $this->configurationAdmin->renderConfigurationPage();
        $output = ob_get_clean();

        // Should not crash, and should continue to render the page
        $this->assertStringContainsString('System Configuration', $output);
        $this->assertTrue($GLOBALS['mock_add_settings_error_called'] ?? false);
    }
}
