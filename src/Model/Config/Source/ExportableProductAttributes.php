<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model\Config\Source;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;
use Tweakwise\Magento2TweakwiseExport\Model\ProductAttributes;

class ExportableProductAttributes implements OptionSourceInterface
{
    /**
     * @param EavConfig $eavConfig
     * @param ProductAttributes $productAttributes
     */
    public function __construct(
        private readonly EavConfig $eavConfig,
        private readonly ProductAttributes $productAttributes
    ) {
    }

    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        try {
            $type = $this->eavConfig->getEntityType(Product::ENTITY);
        } catch (LocalizedException $e) {
            return [];
        }

        $options = [];
        foreach ($type->getAttributeCollection() as $attribute) {
            $code = $attribute->getAttributeCode();
            if ($this->productAttributes->isBlacklisted($code) || in_array($code, ProductAttributes::FIXED_ATTRIBUTES, true)) {
                continue;
            }

            $label = $attribute->getDefaultFrontendLabel();
            $options[] = [
                'value' => $code,
                'label' => $label !== '' && $label !== null ? sprintf('%s [%s]', $label, $code) : $code,
            ];
        }

        usort($options, static fn(array $a, array $b) => strnatcasecmp($a['label'], $b['label']));

        return $options;
    }
}
