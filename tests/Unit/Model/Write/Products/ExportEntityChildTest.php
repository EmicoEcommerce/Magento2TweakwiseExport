<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Write\Products;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Codeception\Attribute\DataProvider;
use PHPUnit\Framework\TestCase;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Helper;
use Tweakwise\Magento2TweakwiseExport\Model\StockItem;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityChild;

class ExportEntityChildTest extends TestCase
{
    #[DataProvider('stockVisibilityProvider')]
    public function testGroupedItemStockVisibilityIsIndependentOfChildAttributeSetting(
        bool $showOutOfStock,
        bool $includeChildAttributes
    ): void {
        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn(1);

        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('isSingleStoreMode')->willReturn(true);

        $stockConfiguration = $this->createStub(StockConfigurationInterface::class);
        $stockConfiguration->method('isShowOutOfStock')->willReturn($showOutOfStock);

        $config = $this->createStub(Config::class);
        $config->method('getDateAttributes')->willReturn([]);
        $config->method('isOutOfStockChildren')->willReturn($includeChildAttributes);

        $child = new ExportEntityChild(
            $config,
            $store,
            $storeManager,
            $stockConfiguration,
            $this->createStub(Visibility::class),
            $this->createStub(Helper::class)
        );
        $child->setStatus(Status::STATUS_ENABLED);
        $child->setStockItem(new StockItem());

        self::assertSame($showOutOfStock, $child->shouldExportAsGroupedItem());
        self::assertSame($includeChildAttributes, $child->shouldExport());

        $child->getStockItem()->setIsInStock(1);
        self::assertTrue($child->shouldExportAsGroupedItem());

        $child->setStatus(Status::STATUS_DISABLED);
        self::assertFalse($child->shouldExportAsGroupedItem());
    }

    /** @return array<string, array{bool, bool}> */
    public static function stockVisibilityProvider(): array
    {
        return [
            'both disabled' => [false, false],
            'only child attributes enabled' => [false, true],
            'only out-of-stock visibility enabled' => [true, false],
            'both enabled' => [true, true],
        ];
    }
}
