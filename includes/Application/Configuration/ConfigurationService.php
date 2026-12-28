<?php
/**
 * Configuration Application Service.
 *
 * @package WPAcademy\Application\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Application\Configuration;

use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Domain\Configuration\ConfigurationRepositoryInterface;

class ConfigurationService
{
    private ConfigurationRepositoryInterface $repository;

    public function __construct(ConfigurationRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Retrieve the current configuration state.
     *
     * @return Configuration
     */
    public function getConfiguration(): Configuration
    {
        return $this->repository->getConfiguration();
    }

    /**
     * Update the configuration state.
     *
     * @param Configuration $configuration
     * @return void
     * @throws \RuntimeException If persistence fails.
     */
    public function updateConfiguration(Configuration $configuration): void
    {
        // Add any orchestration or domain/application validation logic here.
        // Currently, we simply delegate to the repository.
        $this->repository->saveConfiguration($configuration);
    }
}
