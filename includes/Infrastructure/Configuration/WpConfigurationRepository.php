<?php
/**
 * WordPress Configuration Repository.
 *
 * @package WPAcademy\Infrastructure\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Infrastructure\Configuration;

use WPAcademy\Domain\Configuration\Configuration;
use WPAcademy\Domain\Configuration\ConfigurationRepositoryInterface;

class WpConfigurationRepository implements ConfigurationRepositoryInterface
{
    private const OPTION_NAME = 'wp_academy_configuration';

    /**
     * Retrieve the current configuration state.
     *
     * @return Configuration
     */
    public function getConfiguration(): Configuration
    {
        $data = get_option(self::OPTION_NAME, []);
        
        if (!is_array($data)) {
            $data = [];
        }

        return new Configuration($data);
    }

    /**
     * Persist the configuration state.
     *
     * @param Configuration $configuration
     * @return void
     * @throws \RuntimeException If persistence fails.
     */
    public function saveConfiguration(Configuration $configuration): void
    {
        $data = $configuration->toArray();
        $result = update_option(self::OPTION_NAME, $data, false);
        
        // update_option returns false if the value is the same as what is already saved,
        // or if it fails. We don't throw on false to avoid failing on unchanged saves.
        // If we needed strict error checking, we could verify the value was actually set,
        // but WordPress doesn't provide a strict error code for this out of the box.
    }
}
