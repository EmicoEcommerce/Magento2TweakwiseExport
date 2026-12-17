<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Write\Products;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Helper;
use Tweakwise\Magento2TweakwiseExport\Model\StockItem;
use Tweakwise\Magento2TweakwiseExport\Model\Write\EavIterator;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\Collection;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityChild;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityConfigurable;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\Iterator;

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

    public function testGroupedIteratorUsesItemEligibilityInsteadOfChildAttributeEligibility(): void
    {
        $store = $this->createStub(Store::class);
        $config = $this->createStub(Config::class);
        $config->method('isGroupedExport')->willReturnOnConsecutiveCalls(true, false);
        $config->method('getBrandAttribute')->willReturn('');
        $config->method('getImageAttribute')->willReturn('');

        $excluded = $this->createStub(ExportEntityChild::class);
        $excluded->method('getId')->willReturn(1);
        $excluded->method('shouldExport')->willReturn(true);
        $excluded->method('shouldExportAsGroupedItem')->willReturn(false);
        $excluded->method('getAttribute')->willReturn('');
        $excluded->method('getCategories')->willReturn([]);
        $excluded->method('getAttributes')->willReturn([]);

        $included = $this->createStub(ExportEntityChild::class);
        $included->method('getId')->willReturn(2);
        $included->method('shouldExport')->willReturn(false);
        $included->method('shouldExportAsGroupedItem')->willReturn(true);
        $included->method('getAttribute')->willReturn('');
        $included->method('getCategories')->willReturn([]);
        $included->method('getAttributes')->willReturn([]);

        $parent = $this->createStub(ExportEntityConfigurable::class);
        $parent->method('getId')->willReturn(3);
        $parent->method('shouldExport')->willReturn(true);
        $parent->method('getAttribute')->willReturn('');
        $parent->method('getCategories')->willReturn([]);
        $parent->method('getAttributes')->willReturn([]);

        $collection = new Collection($store);
        $collection->add($excluded);
        $collection->add($included);
        $collection->add($parent);

        $iterator = (new ReflectionClass(Iterator::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(Iterator::class, 'config'))->setValue($iterator, $config);
        (new ReflectionProperty(Iterator::class, 'collectionDecorators'))->setValue($iterator, []);
        (new ReflectionProperty(EavIterator::class, 'store'))->setValue($iterator, $store);

        $items = iterator_to_array((new ReflectionMethod(Iterator::class, 'processBatch'))->invoke(
            $iterator,
            $collection
        ));

        self::assertCount(1, $items);
        self::assertSame(2, $items[0]['entity_id']);

        $items = iterator_to_array((new ReflectionMethod(Iterator::class, 'processBatch'))->invoke(
            $iterator,
            $collection
        ));

        self::assertSame([1, 3], array_column($items, 'entity_id'));
    }
}
