<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

namespace Tweakwise\Magento2TweakwiseExport\Model\Write\Products;

use Tweakwise\Magento2TweakwiseExport\Model\ProductAttributes;
use Tweakwise\Magento2TweakwiseExport\Model\Write\EavIterator;

class IteratorInitializer
{
    /**
     * @var ProductAttributes
     */
    protected $productAttributes;

    /**
     * IteratorInitializer constructor.
     *
     * @param ProductAttributes $productAttributes
     */
    public function __construct(ProductAttributes $productAttributes)
    {
        $this->productAttributes = $productAttributes;
    }

    /**
     * Select all attributes who should be exported
     *
     * @param EavIterator $iterator
     * @return void
     */
    public function initializeAttributes(EavIterator $iterator)
    {
        // Add default attributes
        foreach (ProductAttributes::FIXED_ATTRIBUTES as $attributeCode) {
            $iterator->selectAttribute($attributeCode);
        }

        foreach ($this->productAttributes->getAttributesToExportInFeed() as $attribute) {
            $iterator->selectAttribute($attribute->getAttributeCode());
        }
    }
}
