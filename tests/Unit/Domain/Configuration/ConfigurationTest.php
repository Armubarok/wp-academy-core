<?php
/**
 * Configuration Domain Test.
 *
 * @package WPAcademy\Tests\Unit\Domain\Configuration
 */

declare(strict_types=1);

namespace WPAcademy\Tests\Unit\Domain\Configuration;

use PHPUnit\Framework\TestCase;
use WPAcademy\Domain\Configuration\Configuration;

class ConfigurationTest extends TestCase
{
    public function testValidConfigurationConstruction()
    {
        $config = new Configuration(['key1' => 'value1']);
        $this->assertEquals(['key1' => 'value1'], $config->toArray());
    }

    public function testGetReturnsDefaultWhenKeyMissing()
    {
        $config = new Configuration();
        $this->assertNull($config->get('missing_key'));
        $this->assertEquals('fallback', $config->get('missing_key', 'fallback'));
    }

    public function testWithMethodPreservesImmutability()
    {
        $config1 = new Configuration(['key1' => 'value1']);
        $config2 = $config1->with('key2', 'value2');

        $this->assertNotSame($config1, $config2);
        $this->assertEquals(['key1' => 'value1'], $config1->toArray());
        $this->assertEquals(['key1' => 'value1', 'key2' => 'value2'], $config2->toArray());
    }
}
