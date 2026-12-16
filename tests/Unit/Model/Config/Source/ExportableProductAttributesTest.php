<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Config\Source;

use Emico\CodeCept\Test\Unit;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Type;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config\Source\ExportableProductAttributes;
use Tweakwise\Magento2TweakwiseExport\Model\ProductAttributes;

class ExportableProductAttributesTest extends Unit
{
    public function _after(): void
    {
        Mockery::close();
    }

    public function testExcludesBlacklistedAndFixedAttributesAndSortsByLabel(): void
    {
        $type = Mockery::mock(Type::class);
        $type->shouldReceive('getAttributeCollection')->andReturn([
            $this->attribute('size', 'Size'),
            $this->attribute('category_ids', 'Categories'),
            $this->attribute('sku', 'SKU'),
            $this->attribute('url_key', 'URL Key'),
            $this->attribute('color', 'Color'),
            $this->attribute('sku_only', null),
        ]);
        $eavConfig = Mockery::mock(EavConfig::class);
        $eavConfig->shouldReceive('getEntityType')->andReturn($type);

        $productAttributes = Mockery::mock(ProductAttributes::class);
        $productAttributes->shouldReceive('isBlacklisted')->andReturnUsing(
            static fn(string $code): bool => $code === 'category_ids'
        );

        $options = (new ExportableProductAttributes($eavConfig, $productAttributes))->toOptionArray();

        self::assertSame(
            [
                ['value' => 'color', 'label' => 'Color [color]'],
                ['value' => 'size', 'label' => 'Size [size]'],
                ['value' => 'sku_only', 'label' => 'sku_only'],
            ],
            $options
        );
    }

    private function attribute(string $code, ?string $label): object
    {
        $attribute = Mockery::mock();
        $attribute->shouldReceive('getAttributeCode')->andReturn($code);
        $attribute->shouldReceive('getDefaultFrontendLabel')->andReturn($label);

        return $attribute;
    }
}
