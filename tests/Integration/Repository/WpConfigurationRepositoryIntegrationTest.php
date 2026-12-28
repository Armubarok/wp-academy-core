<?php
/**
 * WpConfigurationRepository Integration Test.
 *
 * @package WPAcademy\Tests\Integration\Repository
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Integration\Repository;

use WP_UnitTestCase;
use WPAcademy\Infrastructure\Configuration\WpConfigurationRepository;
use WPAcademy\Domain\Configuration\Configuration;

class WpConfigurationRepositoryIntegrationTest extends WP_UnitTestCase
{
    private WpConfigurationRepository $repository;

    public function setUp(): void
    {
        parent::setUp();
        $this->repository = new WpConfigurationRepository();
    }

    public function testGetConfigurationReturnsEmptyWhenNotSet()
    {
        delete_option('wp_academy_configuration');
        
        $config = $this->repository->getConfiguration();
        
        $this->assertNotNull($config);
        $this->assertEmpty($config->toArray());
    }

    public function testSaveConfigurationPersistsToDatabase()
    {
        $config = new Configuration(['test_key' => 'test_val']);
        
        $this->repository->saveConfiguration($config);
        
        $savedData = get_option('wp_academy_configuration');
        
        $this->assertIsArray($savedData);
        $this->assertArrayHasKey('test_key', $savedData);
        $this->assertSame('test_val', $savedData['test_key']);
    }

    public function testGetConfigurationRetrievesSavedData()
    {
        update_option('wp_academy_configuration', ['another_key' => 123]);
        
        $config = $this->repository->getConfiguration();
        
        $this->assertNotNull($config);
        $this->assertSame(123, $config->get('another_key'));
    }
}
