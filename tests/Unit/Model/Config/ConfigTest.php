<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Config;

use Emico\CodeCept\Test\Unit;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config;

class ConfigTest extends Unit
{
    public function _after(): void
    {
        Mockery::close();
    }

    public function testGetBrandAttributeUsesStoreScope(): void
    {
        $store = Mockery::mock(Store::class);
        $scopeConfig = Mockery::mock(ScopeConfigInterface::class);
        $scopeConfig->shouldReceive('getValue')
            ->once()
            ->with(Config::PATH_BRAND_ATTRIBUTE, ScopeInterface::SCOPE_STORE, $store)
            ->andReturn('manufacturer');

        $config = new Config(
            $scopeConfig,
            Mockery::mock(DirectoryList::class),
            Mockery::mock(DeploymentConfig::class),
            Mockery::mock(File::class)
        );

        self::assertSame('manufacturer', $config->getBrandAttribute($store));
    }

    public function testGetImageAttributeUsesStoreScope(): void
    {
        $scopeConfig = Mockery::mock(ScopeConfigInterface::class);
        $scopeConfig->shouldReceive('getValue')
            ->once()
            ->with(Config::PATH_IMAGE_ATTRIBUTE, ScopeInterface::SCOPE_STORE, 5)
            ->andReturn('small_image');

        $config = new Config(
            $scopeConfig,
            Mockery::mock(DirectoryList::class),
            Mockery::mock(DeploymentConfig::class),
            Mockery::mock(File::class)
        );

        self::assertSame('small_image', $config->getImageAttribute(5));
    }

    public function testAttributeSelectionModeFallsBackToAutomatic(): void
    {
        self::assertSame(Config::MODE_AUTOMATIC, $this->configWithValue(Config::PATH_ATTRIBUTE_SELECTION_MODE, 'nonsense')->getAttributeSelectionMode());
        self::assertSame(Config::MODE_AUTOMATIC, $this->configWithValue(Config::PATH_ATTRIBUTE_SELECTION_MODE, null)->getAttributeSelectionMode());
        self::assertSame(Config::MODE_SELECTED_ONLY, $this->configWithValue(Config::PATH_ATTRIBUTE_SELECTION_MODE, 'selected_only')->getAttributeSelectionMode());
    }

    public function testAlwaysAndNeverExportAttributesAreParsed(): void
    {
        self::assertSame(['color', 'size'], $this->configWithValue(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, 'color,size')->getAlwaysExportAttributes());
        self::assertSame([], $this->configWithValue(Config::PATH_NEVER_EXPORT_ATTRIBUTES, null)->getNeverExportAttributes());
        self::assertSame([], $this->configWithValue(Config::PATH_NEVER_EXPORT_ATTRIBUTES, '')->getNeverExportAttributes());
    }

    private function configWithValue(string $path, ?string $value): Config
    {
        $scopeConfig = Mockery::mock(ScopeConfigInterface::class);
        $scopeConfig->shouldReceive('getValue')->with($path)->andReturn($value);

        return new Config(
            $scopeConfig,
            Mockery::mock(DirectoryList::class),
            Mockery::mock(DeploymentConfig::class),
            Mockery::mock(File::class)
        );
    }
}
