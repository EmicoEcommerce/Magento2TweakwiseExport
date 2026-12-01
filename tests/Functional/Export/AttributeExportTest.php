<?php

declare(strict_types=1);

namespace Tweakwise\Test\Functional\Export;

use Emico\CodeCept\Models\Fixtures\AttributeManager;
use Emico\CodeCept\Models\Fixtures\ProductFixture;
use SimpleXMLElement;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Export;
use Tweakwise\Test\Support\Export\AbstractExportTest;

class AttributeExportTest extends AbstractExportTest
{
    private const FLAGGED = 'tw_attr_export_flagged';

    private const PLAIN = 'tw_attr_export_plain';

    private const OTHER_PLAIN = 'tw_attr_export_other_plain';

    // phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
    public function _before(): void
    {
        parent::_before();

        $attributeManager = $this->tester->getObjectManager()->get(AttributeManager::class);
        $attributeManager->getAttribute(
            self::FLAGGED,
            'catalog_product',
            ['is_filterable' => 1, 'used_in_product_listing' => 1]
        );
        foreach ([self::PLAIN, self::OTHER_PLAIN] as $code) {
            $attributeManager->getAttribute($code, 'catalog_product', []);
        }
    }

    public function testDefaultSettingsExportOnlyAttributesWithAFlag(): void
    {
        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertContains(self::FLAGGED, $names);
        $this->assertNotContains(self::PLAIN, $names);
        $this->assertNotContains(self::OTHER_PLAIN, $names);
    }

    public function testAlwaysExportedAttributeIsExportedWithoutAFlag(): void
    {
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, self::PLAIN);

        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertContains(self::PLAIN, $names);
        $this->assertContains(self::FLAGGED, $names);
        $this->assertNotContains(self::OTHER_PLAIN, $names);
    }

    public function testNeverExportedAttributeIsLeftOut(): void
    {
        $this->tester->mockConfig(Config::PATH_NEVER_EXPORT_ATTRIBUTES, self::FLAGGED);

        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertNotContains(self::FLAGGED, $names);
    }

    public function testNeverTakesPrecedenceOverAlways(): void
    {
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, self::PLAIN . ',' . self::FLAGGED);
        $this->tester->mockConfig(Config::PATH_NEVER_EXPORT_ATTRIBUTES, self::PLAIN);

        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertNotContains(self::PLAIN, $names);
        $this->assertContains(self::FLAGGED, $names);
    }

    public function testSelectedOnlyModeExportsOnlyAlwaysExportedAttributes(): void
    {
        $this->tester->mockConfig(Config::PATH_ATTRIBUTE_SELECTION_MODE, Config::MODE_SELECTED_ONLY);
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, self::PLAIN);

        $product = $this->createProduct();
        $items = $this->exportFeed();
        $names = $this->attributeNames($items[$this->feedId($product)]);

        $this->assertContains(self::PLAIN, $names);
        $this->assertNotContains(self::FLAGGED, $names);
        $this->assertNotContains(self::OTHER_PLAIN, $names);
    }

    public function testSelectedOnlyModeKeepsTheFixedProductFields(): void
    {
        $this->tester->mockConfig(Config::PATH_ATTRIBUTE_SELECTION_MODE, Config::MODE_SELECTED_ONLY);

        $product = $this->createProduct();
        $item = $this->exportFeed()[$this->feedId($product)];

        $this->assertSame($product->getName(), (string)$item->name);
        $this->assertNotEmpty((string)$item->price);
        $this->assertGreaterThan(0, count($item->categories->categoryid));
    }

    public function testBlacklistedAttributeIsNeverExported(): void
    {
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, 'category_ids,' . self::PLAIN);

        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertNotContains('category_ids', $names);
        $this->assertContains(self::PLAIN, $names);
    }

    public function testRealTimeExportAppliesTheAttributeSettings(): void
    {
        $this->tester->mockConfig(Config::PATH_REAL_TIME, '1');
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, self::PLAIN);
        $this->tester->mockConfig(Config::PATH_NEVER_EXPORT_ATTRIBUTES, self::FLAGGED);

        $product = $this->createProduct();
        $objectManager = $this->tester->getObjectManager();
        $objectManager->reset();

        $handle = fopen('php://memory', 'w+b');
        $objectManager->get(Export::class)->generateFeed($handle);
        rewind($handle);
        $feed = simplexml_load_string((string)stream_get_contents($handle));
        fclose($handle);

        $this->assertInstanceOf(SimpleXMLElement::class, $feed);
        $names = [];
        foreach ($feed->items->item as $item) {
            if (strtok((string)$item->id, '-') !== $this->feedId($product)) {
                continue;
            }

            $names = $this->attributeNames($item);
        }

        $this->assertContains(self::PLAIN, $names);
        $this->assertNotContains(self::FLAGGED, $names);
    }

    /**
     * @dataProvider externalFeedTypes
     */
    public function testStockAndPriceFeedsStillExportTheProduct(string $type): void
    {
        $this->tester->mockConfig(Config::PATH_ATTRIBUTE_SELECTION_MODE, Config::MODE_SELECTED_ONLY);
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, self::PLAIN);
        $this->tester->mockConfig(Config::PATH_NEVER_EXPORT_ATTRIBUTES, self::FLAGGED);

        $product = $this->createProduct();
        $objectManager = $this->tester->getObjectManager();
        $objectManager->reset();

        $feedFile = codecept_output_dir('export-' . $type . '-' . uniqid('', true) . '.xml');
        $objectManager->get(Export::class)->generateToFile($feedFile, false, null, $type);
        $contents = (string)file_get_contents($feedFile);
        unlink($feedFile);

        $feed = simplexml_load_string($contents);
        $this->assertInstanceOf(SimpleXMLElement::class, $feed);
        $this->assertStringContainsString($this->feedId($product), $contents);
        $this->assertStringNotContainsString(self::FLAGGED, $contents);
    }

    /**
     * @return string[][]
     */
    public static function externalFeedTypes(): array
    {
        return [['stock'], ['price']];
    }

    public function testStaticAttributeWithoutEntityColumnDoesNotBreakTheExport(): void
    {
        $this->tester->mockConfig(Config::PATH_ALWAYS_EXPORT_ATTRIBUTES, 'media_gallery,created_at');

        $names = $this->exportedAttributeNames($this->createProduct());

        $this->assertNotContains('media_gallery', $names);
        $this->assertContains('created_at', $names);
    }

    private function createProduct(): ProductFixture
    {
        $product = (new ProductFixture('attribute-export-test'))
            ->addAttribute(self::FLAGGED, 'flagged')
            ->addAttribute(self::PLAIN, 'plain')
            ->addAttribute(self::OTHER_PLAIN, 'other');

        return $this->tester->createFixture($product);
    }

    /**
     * @param ProductFixture $product
     * @return string[]
     */
    private function exportedAttributeNames(ProductFixture $product): array
    {
        $items = $this->exportFeed();
        $this->assertInFeed($items, $product);

        return $this->attributeNames($items[$this->feedId($product)]);
    }

    /**
     * @param SimpleXMLElement $item
     * @return string[]
     */
    private function attributeNames(SimpleXMLElement $item): array
    {
        $names = [];
        foreach ($item->attributes->attribute as $attribute) {
            $names[] = (string)$attribute->name;
        }

        return array_values(array_unique($names));
    }
}
