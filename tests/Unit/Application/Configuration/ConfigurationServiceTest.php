<?php
/**
 * Configuration Application Service Test.
 *
 * @package WPAcademy\Tests\Unit\Application\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Application\Configuration;

use PHPUnit\Framework\TestCase;
use WPAcademy\Application\Configuration\ConfigurationService;
use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Domain\Configuration\ConfigurationRepositoryInterface;

class ConfigurationServiceTest extends TestCase
{
    private $repositoryMock;
    private $service;

    protected function setUp(): void
    {
        $this->repositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);
        $this->service = new ConfigurationService($this->repositoryMock);
    }

    public function testGetConfigurationDelegatesToRepository()
    {
        $config = new Configuration(['test' => true]);
        
        $this->repositoryMock->expects($this->once())
            ->method('getConfiguration')
            ->willReturn($config);

        $result = $this->service->getConfiguration();
        $this->assertSame($config, $result);
    }

    public function testUpdateConfigurationDelegatesToRepository()
    {
        $config = new Configuration(['test' => true]);
        
        $this->repositoryMock->expects($this->once())
            ->method('saveConfiguration')
            ->with($this->identicalTo($config));

        $this->service->updateConfiguration($config);
    }
}
