<?php
/**
 * Configuration Domain Entity.
 *
 * @package WPAcademy\Domain\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Domain\Configuration;

/**
 * Represents the LMS configuration state.
 * Currently, no concrete configuration keys are defined in the repository.
 * This abstraction stores settings internally while providing a foundation for future explicit properties.
 */
class Configuration
{
    /**
     * @var array<string, mixed>
     */
    private array $settings;

    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(array $settings = [])
    {
        $this->settings = $settings;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->settings;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        return array_key_exists($key, $this->settings) ? $this->settings[$key] : $default;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return Configuration
     */
    public function with(string $key, $value): self
    {
        $newSettings = $this->settings;
        $newSettings[$key] = $value;
        return new self($newSettings);
    }
}
