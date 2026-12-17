<?php

declare(strict_types=1);

namespace Tweakwise\Test\Functional\Export;

use Emico\CodeCept\Models\Fixtures\ConfigurableProductFixture;
use Emico\CodeCept\Models\Fixtures\ProductFixture;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\CatalogInventory\Model\Configuration as StockConfiguration;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Test\Support\Export\AbstractExportTest;

class GroupedStockTest extends AbstractExportTest
{
    /**
     * @dataProvider stockVisibilityProvider
     */
    public function testGroupedStockFeedMatchesProductFeed(
        bool $showOutOfStock,
        bool $exportOutOfStockChildren
    ): void {
        $this->tester->mockConfig(Config::PATH_GROUPED_EXPORT_ENABLED, '1');
        $this->tester->mockConfig(StockConfiguration::XML_PATH_SHOW_OUT_OF_STOCK, (string)(int)$showOutOfStock);
        $this->tester->mockConfig(Config::PATH_OUT_OF_STOCK_CHILDREN, (string)(int)$exportOutOfStockChildren);

        $parent = new ConfigurableProductFixture('grouped-stock-parent');
        $inStock = $parent->addChildByAttributes(['tw_grouped_stock_option' => 'one']);
        $outOfStock = $parent->addChildByAttributes(['tw_grouped_stock_option' => 'two']);
        $disabled = $parent->addChildByAttributes(['tw_grouped_stock_option' => 'three'])
            ->setStatus(Status::STATUS_DISABLED);
        $this->tester->createFixture($parent);
        $this->setOutOfStock($outOfStock);
        $standalone = $this->tester->createFixture(new ProductFixture('grouped-stock-standalone'));

        $products = $this->exportFeed(null, true);
        $stock = $this->exportFeed('stock', true);

        foreach ([$inStock, $outOfStock, $disabled, $standalone] as $product) {
            $group = $product === $standalone ? $standalone : $parent;
            $id = $this->feedId($product) . '-' . $this->feedId($group);
            $expected = $product !== $disabled && ($product !== $outOfStock || $showOutOfStock);

            self::assertSame($expected, isset($products[$id]), 'Unexpected product feed eligibility for ' . $id);
            self::assertSame($expected, isset($stock[$id]), 'Unexpected stock feed eligibility for ' . $id);
            if ($expected) {
                self::assertSame((string)$products[$id]->stock, (string)$stock[$id]->values->value);
            }
        }

        $parentId = $this->feedId($parent) . '-' . $this->feedId($parent);
        self::assertArrayNotHasKey($parentId, $products);
        self::assertArrayNotHasKey($parentId, $stock);
    }

    /** @return array<string, array{bool, bool}> */
    public static function stockVisibilityProvider(): array
    {
        return [
            'both disabled' => [false, false],
            'only child attributes enabled' => [false, true],
            'only Magento visibility enabled' => [true, false],
            'both enabled' => [true, true],
        ];
    }
}
