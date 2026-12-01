<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model;

use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Model\Config as EavConfig;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\ProductAttributes;

class ProductAttributesTest extends Unit
{
    public function _after(): void
    {
        Mockery::close();
    }

    /**
     * @dataProvider shouldExportProvider
     */
    public function testShouldExportAttribute(
        string $mode,
        bool $hasFlag,
        array $always,
        array $never,
        array $blacklist,
        bool $expected
    ): void {
        $config = Mockery::mock(Config::class);
        $config->shouldReceive('getAttributeSelectionMode')->andReturn($mode);
        $config->shouldReceive('getAlwaysExportAttributes')->andReturn($always);
        $config->shouldReceive('getNeverExportAttributes')->andReturn($never);

        $productAttributes = new ProductAttributes(Mockery::mock(EavConfig::class), $blacklist, $config);

        self::assertSame($expected, $productAttributes->shouldExportAttribute($this->attribute('color', $hasFlag)));
    }

    public static function shouldExportProvider(): array
    {
        $auto = Config::MODE_AUTOMATIC;
        $only = Config::MODE_SELECTED_ONLY;

        return [
            'automatic, flag, no lists' => [$auto, true, [], [], [], true],
            'automatic, no flag, no lists' => [$auto, false, [], [], [], false],
            'automatic, no flag, always' => [$auto, false, ['color'], [], [], true],
            'automatic, flag, never' => [$auto, true, [], ['color'], [], false],
            'automatic, no flag, in both lists' => [$auto, false, ['color'], ['color'], [], false],
            'automatic, flag, in both lists' => [$auto, true, ['color'], ['color'], [], false],
            'automatic, flag, blacklisted' => [$auto, true, [], [], ['color'], false],
            'automatic, always, blacklisted' => [$auto, false, ['color'], [], ['color'], false],
            'selected only, flag, no lists' => [$only, true, [], [], [], false],
            'selected only, flag, other always' => [$only, true, ['size'], [], [], false],
            'selected only, no flag, always' => [$only, false, ['color'], [], [], true],
            'selected only, always, never' => [$only, false, ['color'], ['color'], [], false],
            'selected only, always, blacklisted' => [$only, false, ['color'], [], ['color'], false],
        ];
    }

    public function testIsBlacklisted(): void
    {
        $productAttributes = new ProductAttributes(
            Mockery::mock(EavConfig::class),
            ['category_ids' => 'category_ids'],
            Mockery::mock(Config::class)
        );

        self::assertTrue($productAttributes->isBlacklisted('category_ids'));
        self::assertFalse($productAttributes->isBlacklisted('color'));
    }

    private function attribute(string $code, bool $hasFlag): Attribute
    {
        $attribute = Mockery::mock(Attribute::class);
        $attribute->shouldReceive('getAttributeCode')->andReturn($code);
        $attribute->shouldReceive('getUsedInProductListing')->andReturn($hasFlag);
        $attribute->shouldReceive('getIsFilterable')->andReturn(false);
        $attribute->shouldReceive('getIsFilterableInSearch')->andReturn(false);
        $attribute->shouldReceive('getIsSearchable')->andReturn(false);
        $attribute->shouldReceive('getIsVisibleInAdvancedSearch')->andReturn(false);
        $attribute->shouldReceive('getUsedForSortBy')->andReturn(false);

        return $attribute;
    }
}
