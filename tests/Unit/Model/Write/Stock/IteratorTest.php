<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Write\Stock;

use ArrayIterator;
use Magento\Framework\App\Bootstrap;
use Magento\Store\Model\Store;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Helper;
use Tweakwise\Magento2TweakwiseExport\Model\Logger;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\Iterator as ProductsIterator;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Products\IteratorFactory;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Stock;
use Tweakwise\Magento2TweakwiseExport\Model\Write\Stock\Iterator;
use Tweakwise\Magento2TweakwiseExport\Model\Write\XMLWriter;

class IteratorTest extends TestCase
{
    public function testGroupedStockUsesFreshProductIteratorWithTheSameStoreAndIds(): void
    {
        if (!class_exists(IteratorFactory::class)) {
            Bootstrap::create(BP, $_SERVER);
        }
        $store = $this->createStub(Store::class);
        $config = $this->createStub(Config::class);
        $config->method('isGroupedExport')->willReturn(true);

        $products = $this->createMock(ProductsIterator::class);
        $products->expects(self::exactly(2))->method('setStore')->with($store);
        $products->expects(self::exactly(2))->method('setEntityIds')->with([12]);
        $products->method('getIterator')->willReturnCallback(static fn(): ArrayIterator => new ArrayIterator([
            ['entity_id' => 12, 'stock' => 3, 'groupcode' => 123, 'name' => 'Product'],
        ]));

        $factory = $this->createMock(IteratorFactory::class);
        $factory->expects(self::exactly(2))->method('create')->willReturn($products);

        $iterator = (new ReflectionClass(Iterator::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(Iterator::class, 'config'))->setValue($iterator, $config);
        (new ReflectionProperty(Iterator::class, 'productsIteratorFactory'))->setValue($iterator, $factory);
        $iterator->setStore($store);
        $iterator->setEntityIds([12]);

        $expected = [['entity_id' => 12, 'stock' => 3, 'groupcode' => 123]];
        self::assertSame($expected, iterator_to_array($iterator));
        self::assertSame($expected, iterator_to_array($iterator));
    }

    public function testStockWriterUsesGroupCodeOnlyWhenProvided(): void
    {
        $helper = $this->createMock(Helper::class);
        $helper->expects(self::exactly(2))
            ->method('getTweakwiseId')
            ->willReturnCallback(static function (int $storeId, int $entityId, ?int $groupCode): string {
                self::assertSame(1, $storeId);
                self::assertSame(12, $entityId);
                return $groupCode === null ? '12' : '12-' . $groupCode;
            });

        $logger = $this->createStub(Logger::class);
        $writer = (new ReflectionClass(Stock::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(Stock::class, 'helper'))->setValue($writer, $helper);
        (new ReflectionProperty(Stock::class, 'log'))->setValue($writer, $logger);

        $xml = new XMLWriter();
        $xml->openMemory();
        $writeProduct = new ReflectionMethod(Stock::class, 'writeProduct');
        $writeProduct->invoke($writer, $xml, 1, ['entity_id' => 12, 'stock' => 3, 'groupcode' => 123]);
        $writeProduct->invoke($writer, $xml, 1, ['entity_id' => 12, 'stock' => 3]);

        self::assertSame(
            '<item><id><![CDATA[12-123]]></id><values><value>3</value></values></item>'
            . '<item><id>12</id><values><value>3</value></values></item>',
            $xml->outputMemory()
        );
    }
}
