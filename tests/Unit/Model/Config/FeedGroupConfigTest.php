<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Config;

use Emico\CodeCept\Test\Unit;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroup;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupContext;
use Tweakwise\Test\Support\UnitTester;

class FeedGroupConfigTest extends Unit
{
    protected UnitTester $tester;

    public function _after(): void
    {
        Mockery::close();
    }

    /** @dataProvider typeProvider */
    public function testActiveGroupSetsFileNameAndImportUrl(?string $type, string $file, string $url): void
    {
        $scopeConfig = Mockery::mock(ScopeConfigInterface::class);
        $scopeConfig->shouldReceive('isSetFlag')->andReturn(true);

        $directoryList = Mockery::mock(DirectoryList::class);
        $directoryList->shouldReceive('getPath')->with('var')->andReturn('/var');

        $driver = Mockery::mock(File::class);
        $driver->shouldReceive('isDirectory')->andReturn(true);

        $context = new FeedGroupContext();
        $config = new Config($scopeConfig, $directoryList, Mockery::mock(DeploymentConfig::class), $driver, $context);
        $group = new FeedGroup('sports', [1], 'https://full', 'https://stock', 'https://price');

        $result = $context->runWithGroup($group, static fn (): array => [
            $config->getDefaultFeedFile(null, $type),
            $config->getFeedLockFile(null, null, $type),
            $config->getApiImportUrl(null, $type),
        ]);

        $this->assertSame([$file, $file . '.lock', $url], $result);
    }

    /** @return mixed[] */
    public static function typeProvider(): array
    {
        return [
            'full' => [null, '/var/feeds/tweakwise-sports.xml', 'https://full'],
            'stock' => ['stock', '/var/feeds/tweakwise-sports_stock.xml', 'https://stock'],
            'price' => ['price', '/var/feeds/tweakwise-sports_price.xml', 'https://price'],
        ];
    }
}
