<?php
/**
 * Configuration Repository Interface.
 *
 * @package WPAcademy\Domain\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Configuration;

/**
 * Persistence-agnostic interface for Configuration.
 */
interface ConfigurationRepositoryInterface
{
    /**
     * Retrieve the current configuration state.
     *
     * @return Configuration
     */
    public function getConfiguration(): Configuration;

    /**
     * Persist the configuration state.
     *
     * @param Configuration $configuration
     * @return void
     * @throws \RuntimeException If persistence fails.
     */
    public function saveConfiguration(Configuration $configuration): void;
}
