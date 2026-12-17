<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Write\Products;

use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Event\Manager;
use Magento\Framework\Model\ResourceModel\Db\Context as DbContext;
use Magento\Store\Model\Store;
use Mockery;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Tweakwise\Magento2TweakwiseExport\Model\Config as TweakwiseConfig;
use Tweakwise\Magento2TweakwiseExport\Model\Helper;
use Tweakwise\Magento2TweakwiseExport\Model\Write\EavIterator;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\Collection;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\CollectionFactory;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityChild;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityConfigurable;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\ExportEntityFactory;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\Iterator;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\IteratorInitializer;

class IteratorTest extends Unit
{
    public function _after(): void
    {
        Mockery::close();
    }

    public function testSetStoreSelectsConfiguredAttributesAndRemovesPreviousOnes(): void
    {
        $eavConfig = Mockery::mock(EavConfig::class);
        $manufacturer = Mockery::mock(AbstractAttribute::class);
        $manufacturer->shouldReceive('getId')->andReturn(10);

        $image = Mockery::mock(AbstractAttribute::class);
        $image->shouldReceive('getId')->andReturn(20);

        $brandAttr = Mockery::mock(AbstractAttribute::class);
        $brandAttr->shouldReceive('getId')->andReturn(30);

        $mainImage = Mockery::mock(AbstractAttribute::class);
        $mainImage->shouldReceive('getId')->andReturn(40);

        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'manufacturer')
            ->zeroOrMoreTimes()
            ->andReturn($manufacturer);
        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'image')
            ->zeroOrMoreTimes()
            ->andReturn($image);
        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'brand_attr')
            ->zeroOrMoreTimes()
            ->andReturn($brandAttr);
        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'main_image')
            ->zeroOrMoreTimes()
            ->andReturn($mainImage);

        $config = Mockery::mock(TweakwiseConfig::class);
        $config->shouldReceive('getBatchSizeProducts')->andReturn(100);
        $config->shouldReceive('getBrandAttribute')->andReturn('manufacturer', 'brand_attr', '');
        $config->shouldReceive('getImageAttribute')->andReturn('image', 'main_image', '');

        $iteratorInitializer = Mockery::mock(IteratorInitializer::class);
        $iteratorInitializer->shouldReceive('initializeAttributes')->once();

        $iterator = new Iterator(
            Mockery::mock(Helper::class),
            $eavConfig,
            Mockery::mock(DbContext::class),
            Mockery::mock(Manager::class),
            Mockery::mock(ExportEntityFactory::class),
            Mockery::mock(CollectionFactory::class),
            $iteratorInitializer,
            [],
            $config
        );

        $storeOne = Mockery::mock(Store::class);
        $storeTwo = Mockery::mock(Store::class);
        $storeThree = Mockery::mock(Store::class);

        $iterator->setStore($storeOne);
        self::assertSame(['brand' => 'manufacturer', 'image' => 'image'], $this->getActiveStoreAttributes($iterator));
        self::assertArrayHasKey('manufacturer', $this->getAttributesByCode($iterator));
        self::assertArrayHasKey('image', $this->getAttributesByCode($iterator));

        $iterator->setStore($storeTwo);
        self::assertSame(['brand' => 'brand_attr', 'image' => 'main_image'], $this->getActiveStoreAttributes($iterator));
        self::assertArrayNotHasKey('manufacturer', $this->getAttributesByCode($iterator));
        self::assertArrayNotHasKey('image', $this->getAttributesByCode($iterator));
        self::assertArrayHasKey('brand_attr', $this->getAttributesByCode($iterator));
        self::assertArrayHasKey('main_image', $this->getAttributesByCode($iterator));

        $iterator->setStore($storeThree);
        self::assertSame(['brand' => '', 'image' => ''], $this->getActiveStoreAttributes($iterator));
        self::assertArrayNotHasKey('brand_attr', $this->getAttributesByCode($iterator));
        self::assertArrayNotHasKey('main_image', $this->getAttributesByCode($iterator));
    }

    public function testSetStoreDoesNotRemoveDefaultAttributeWhenDynamicBrandIsDisabled(): void
    {
        $eavConfig = Mockery::mock(EavConfig::class);
        $manufacturer = Mockery::mock(AbstractAttribute::class);
        $manufacturer->shouldReceive('getId')->andReturn(10);

        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'manufacturer')
            ->zeroOrMoreTimes()
            ->andReturn($manufacturer);

        $config = Mockery::mock(TweakwiseConfig::class);
        $config->shouldReceive('getBatchSizeProducts')->andReturn(100);
        $config->shouldReceive('getBrandAttribute')->andReturn('manufacturer', '');
        $config->shouldReceive('getImageAttribute')->andReturn('', '');

        $iteratorInitializer = Mockery::mock(IteratorInitializer::class);
        $iteratorInitializer->shouldReceive('initializeAttributes')
            ->once()
            ->andReturnUsing(static function (Iterator $iterator): void {
                $iterator->selectAttribute('manufacturer');
            });

        $iterator = new Iterator(
            Mockery::mock(Helper::class),
            $eavConfig,
            Mockery::mock(DbContext::class),
            Mockery::mock(Manager::class),
            Mockery::mock(ExportEntityFactory::class),
            Mockery::mock(CollectionFactory::class),
            $iteratorInitializer,
            [],
            $config
        );

        $storeOne = Mockery::mock(Store::class);
        $storeTwo = Mockery::mock(Store::class);

        $iterator->setStore($storeOne);
        $iterator->setStore($storeTwo);

        self::assertArrayHasKey('manufacturer', $this->getAttributesByCode($iterator));
    }

    public function testSetStoreKeepsAttributeWhenBrandAndImageUseSameCode(): void
    {
        $eavConfig = Mockery::mock(EavConfig::class);
        $manufacturer = Mockery::mock(AbstractAttribute::class);
        $manufacturer->shouldReceive('getId')->andReturn(10);

        $eavConfig->shouldReceive('getAttribute')
            ->with(Product::ENTITY, 'manufacturer')
            ->zeroOrMoreTimes()
            ->andReturn($manufacturer);

        $config = Mockery::mock(TweakwiseConfig::class);
        $config->shouldReceive('getBatchSizeProducts')->andReturn(100);
        $config->shouldReceive('getBrandAttribute')->andReturn('manufacturer', '');
        $config->shouldReceive('getImageAttribute')->andReturn('manufacturer', 'manufacturer');

        $iteratorInitializer = Mockery::mock(IteratorInitializer::class);
        $iteratorInitializer->shouldReceive('initializeAttributes')->once();

        $iterator = new Iterator(
            Mockery::mock(Helper::class),
            $eavConfig,
            Mockery::mock(DbContext::class),
            Mockery::mock(Manager::class),
            Mockery::mock(ExportEntityFactory::class),
            Mockery::mock(CollectionFactory::class),
            $iteratorInitializer,
            [],
            $config
        );

        $storeOne = Mockery::mock(Store::class);
        $storeTwo = Mockery::mock(Store::class);

        $iterator->setStore($storeOne);
        $iterator->setStore($storeTwo);

        self::assertSame(['brand' => '', 'image' => 'manufacturer'], $this->getActiveStoreAttributes($iterator));
        self::assertArrayHasKey('manufacturer', $this->getAttributesByCode($iterator));
    }

    public function testGroupedIteratorUsesItemEligibilityInsteadOfChildAttributeEligibility(): void
    {
        self::assertSame([2], $this->getExportedItemIds(true));
    }

    public function testUngroupedIteratorUsesChildAttributeEligibility(): void
    {
        self::assertSame([1, 3], $this->getExportedItemIds(false));
    }

    /** @return int[] */
    private function getExportedItemIds(bool $isGroupedExport): array
    {
        $store = $this->createStub(Store::class);
        $config = $this->createStub(TweakwiseConfig::class);
        $config->method('isGroupedExport')->willReturn($isGroupedExport);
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

        return array_column($items, 'entity_id');
    }

    /**
     * @param Iterator $iterator
     * @return array{brand: string, image: string}
     */
    private function getActiveStoreAttributes(Iterator $iterator): array
    {
        $reflection = new ReflectionClass($iterator);
        $property = $reflection->getProperty('activeStoreAttributes');
        $property->setAccessible(true);
        return $property->getValue($iterator);
    }

    /**
     * @param Iterator $iterator
     * @return array<string, AbstractAttribute>
     */
    private function getAttributesByCode(Iterator $iterator): array
    {
        $reflection = new ReflectionClass($iterator);
        $property = $reflection->getParentClass()->getProperty('attributesByCode');
        $property->setAccessible(true);
        return $property->getValue($iterator);
    }
}
