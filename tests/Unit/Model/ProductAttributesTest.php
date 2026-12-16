<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model;

use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Type;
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
     * @dataProvider feedProvider
     */
    public function testFeedAttributesFollowTheExportSettings(
        string $mode,
        bool $hasFlag,
        array $always,
        array $never,
        array $blacklist,
        bool $expected
    ): void {
        $productAttributes = $this->productAttributes($mode, $always, $never, $blacklist, [$this->attribute('color', $hasFlag)]);

        $codes = array_map(
            static fn(Attribute $attribute): string => $attribute->getAttributeCode(),
            $productAttributes->getAttributesToExportInFeed()
        );

        self::assertSame($expected, in_array('color', $codes, true));
    }

    public static function feedProvider(): array
    {
        $auto = Config::MODE_AUTOMATIC;
        $only = Config::MODE_SELECTED_ONLY;

        return [
            'automatic, flag, no lists' => [$auto, true, [], [], [], true],
            'automatic, no flag, no lists' => [$auto, false, [], [], [], false],
            'automatic, no flag, always' => [$auto, false, ['color'], [], [], true],
            'automatic, flag, never' => [$auto, true, [], ['color'], [], false],
            'automatic, flag, in both lists' => [$auto, true, ['color'], ['color'], [], false],
            'automatic, flag, blacklisted' => [$auto, true, [], [], ['color'], false],
            'automatic, always, blacklisted' => [$auto, false, ['color'], [], ['color'], false],
            'selected only, flag, no lists' => [$only, true, [], [], [], false],
            'selected only, no flag, always' => [$only, false, ['color'], [], [], true],
            'selected only, always, never' => [$only, false, ['color'], ['color'], [], false],
        ];
    }

    /**
     * @dataProvider storefrontProvider
     */
    public function testStorefrontAttributesIgnoreTheExportSettings(
        string $mode,
        array $always,
        array $never,
        bool $hasFlag,
        bool $expected
    ): void {
        $productAttributes = $this->productAttributes($mode, $always, $never, [], [$this->attribute('color', $hasFlag)]);

        self::assertSame($expected, $productAttributes->shouldExportAttribute($this->attribute('color', $hasFlag)));
        self::assertCount($expected ? 1 : 0, $productAttributes->getAttributesToExport());
    }

    public static function storefrontProvider(): array
    {
        return [
            'selected only, flag' => [Config::MODE_SELECTED_ONLY, [], [], true, true],
            'never, flag' => [Config::MODE_AUTOMATIC, [], ['color'], true, true],
            'always, no flag' => [Config::MODE_AUTOMATIC, ['color'], [], false, false],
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

    private function productAttributes(
        string $mode,
        array $always,
        array $never,
        array $blacklist,
        array $attributes
    ): ProductAttributes {
        $config = Mockery::mock(Config::class);
        $config->shouldReceive('getAttributeSelectionMode')->andReturn($mode);
        $config->shouldReceive('getAlwaysExportAttributes')->andReturn($always);
        $config->shouldReceive('getNeverExportAttributes')->andReturn($never);

        $type = Mockery::mock(Type::class);
        $type->shouldReceive('getAttributeCollection')->andReturn($attributes);
        $eavConfig = Mockery::mock(EavConfig::class);
        $eavConfig->shouldReceive('getEntityType')->andReturn($type);

        return new ProductAttributes($eavConfig, $blacklist, $config);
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
