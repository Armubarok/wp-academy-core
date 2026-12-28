<?php
/**
 * WordPress Configuration Repository Test.
 *
 * @package WPAcademy\Tests\Unit\Infrastructure\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Infrastructure\Configuration;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Infrastructure\Configuration\WpConfigurationRepository;

class WpConfigurationRepositoryTest extends TestCase
{
    private $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new WpConfigurationRepository();
        
        $GLOBALS['mock_wp_options'] = [];
        
        if (!function_exists('WPAcademy\Infrastructure\Configuration\get_option')) {
            eval('
                namespace WPAcademy\Infrastructure\Configuration;
                function get_option($option, $default_value = false) {
                    return $GLOBALS["mock_wp_options"][$option] ?? $default_value;
                }
                function update_option($option, $value, $autoload = null) {
                    $GLOBALS["mock_wp_options"][$option] = $value;
                    return true;
                }
            ');
        }
    }

    public function testGetConfigurationReturnsEmptyConfigurationWhenNoOptionExists()
    {
        $config = $this->repository->getConfiguration();
        $this->assertEquals([], $config->toArray());
    }

    public function testGetConfigurationReturnsPopulatedConfiguration()
    {
        $GLOBALS['mock_wp_options']['wp_academy_configuration'] = ['key1' => 'value1'];
        
        $config = $this->repository->getConfiguration();
        $this->assertEquals(['key1' => 'value1'], $config->toArray());
    }

    public function testSaveConfigurationUpdatesOption()
    {
        $config = new Configuration(['key1' => 'value1']);
        
        $this->repository->saveConfiguration($config);
        
        $this->assertTrue(isset($GLOBALS['mock_wp_options']['wp_academy_configuration']));
        $this->assertEquals(['key1' => 'value1'], $GLOBALS['mock_wp_options']['wp_academy_configuration']);
    }
}
