<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

namespace Tweakwise\Magento2TweakwiseExport\Model;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Exception\LocalizedException;

class ProductAttributes
{
    public const FIXED_ATTRIBUTES = ['name', 'sku', 'url_key', 'status', 'visibility', 'type_id'];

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
        return $this->filterAttributes($attributeCodes, fn(Attribute $attribute) => $this->shouldExportAttribute($attribute));
    }

    /**
     * @param string[]|null $attributeCodes
     * @return Attribute[]
     */
    public function getAttributesToExportInFeed(?array $attributeCodes = null): array
    {
        $always = $this->config->getAlwaysExportAttributes();
        $never = $this->config->getNeverExportAttributes();
        $automatic = $this->config->getAttributeSelectionMode() === Config::MODE_AUTOMATIC;

        return $this->filterAttributes(
            $attributeCodes,
            function (Attribute $attribute) use ($always, $never, $automatic): bool {
                $attributeCode = $attribute->getAttributeCode();
                if ($this->isBlacklisted($attributeCode) || in_array($attributeCode, $never, true)) {
                    return false;
                }

                return in_array($attributeCode, $always, true) || ($automatic && $this->hasExportFlag($attribute));
            }
        );
    }

    /**
     * @param Attribute $attribute
     * @return bool
     */
    public function shouldExportAttribute(Attribute $attribute): bool
    {
        return !$this->isBlacklisted($attribute->getAttributeCode()) && $this->hasExportFlag($attribute);
    }

    /**
     * @param string[]|null $attributeCodes
     * @param callable $shouldExport
     * @return Attribute[]
     */
    private function filterAttributes(?array $attributeCodes, callable $shouldExport): array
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
            if (!$shouldExport($attribute)) {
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
