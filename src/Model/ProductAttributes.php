<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

namespace Tweakwise\Magento2TweakwiseExport\Model;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Exception\LocalizedException;

class ProductAttributes
{
    /**
     * @var EavConfig
     */
    protected $eavConfig;

    /**
     * Apparently some of magento core attributes are marked as static
     * but their values are not saved in table catalog_product_entity
     * we cannot export these attributes.
     *
     * @var array
     */
    protected $attributeBlacklist;

    /**
     * ProductAttributes constructor.
     * @param EavConfig $eavConfig
     * @param array $attributeBlacklist
     * @param Config $config
     */
    public function __construct(
        EavConfig $eavConfig,
        array $attributeBlacklist,
        private readonly Config $config
    ) {
        $this->eavConfig = $eavConfig;
        $this->attributeBlacklist = $attributeBlacklist;
    }

    /**
     * @param string[]|null $attributeCodes
     * @return Attribute[]
     */
    public function getAttributesToExport(?array $attributeCodes = null): array
    {
        try {
            $type = $this->eavConfig->getEntityType(Product::ENTITY);
        } catch (LocalizedException $e) {
            return [];
        }

        $attributeCollection = $type->getAttributeCollection();
        if (!empty($attributeCodes)) {
            $attributeCollection->addFieldToFilter(
                'attribute_code',
                ['in' => $attributeCodes]
            );
        }

        $attributesForExport = [];
        foreach ($attributeCollection as $attribute) {
            if (!$this->shouldExportAttribute($attribute)) {
                continue;
            }

            $attributesForExport[] = $attribute;
        }

        return $attributesForExport;
    }

    /**
     * @param Attribute $attribute
     * @return bool
     */
    public function shouldExportAttribute(Attribute $attribute): bool
    {
        $attributeCode = $attribute->getAttributeCode();
        if ($this->isBlacklisted($attributeCode)) {
            return false;
        }

        if (in_array($attributeCode, $this->config->getNeverExportAttributes(), true)) {
            return false;
        }

        if (in_array($attributeCode, $this->config->getAlwaysExportAttributes(), true)) {
            return true;
        }

        return $this->config->getAttributeSelectionMode() === Config::MODE_AUTOMATIC
            && $this->hasExportFlag($attribute);
    }

    /**
     * @param Attribute $attribute
     * @return bool
     */
    private function hasExportFlag(Attribute $attribute): bool
    {
        return $attribute->getUsedInProductListing() ||
            $attribute->getIsFilterable() ||
            $attribute->getIsFilterableInSearch() ||
            $attribute->getIsSearchable() ||
            $attribute->getIsVisibleInAdvancedSearch() ||
            $attribute->getUsedForSortBy();
    }

    /**
     * @param string $attributeCode
     * @return bool
     */
    public function isBlacklisted(string $attributeCode): bool
    {
        return in_array($attributeCode, $this->attributeBlacklist, true);
    }

    /**
     * @param Attribute $attribute
     * @return bool
     */
    protected function isAttributeBlacklisted(Attribute $attribute): bool
    {
        return $this->isBlacklisted($attribute->getAttributeCode());
    }
}
