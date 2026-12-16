<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Config\Source;

use Emico\CodeCept\Test\Unit;
use Magento\Eav\Model\Config as EavConfig;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config\Source\ProductAttributes as ProductAttributesSource;
use Tweakwise\Magento2TweakwiseExport\Model\ProductAttributes;

class ProductAttributesTest extends Unit
{
    public function _after(): void
    {
        Mockery::close();
    }

    public function testOptionsComeFromTheStorefrontCriteria(): void
    {
        $attribute = Mockery::mock();
        $attribute->shouldReceive('getAttributeCode')->andReturn('color');
        $attribute->shouldReceive('getDefaultFrontendLabel')->andReturn('Color');

        $productAttributes = Mockery::mock(ProductAttributes::class);
        $productAttributes->shouldReceive('getAttributesToExport')->once()->andReturn([$attribute]);
        $productAttributes->shouldNotReceive('getAttributesToExportInFeed');

        $options = (new ProductAttributesSource(Mockery::mock(EavConfig::class), $productAttributes))->toOptionArray();

        self::assertSame([['value' => 'color', 'label' => 'Color [color]']], $options);
    }
}
