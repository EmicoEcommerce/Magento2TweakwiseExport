<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Tweakwise\Magento2TweakwiseExport\Model\Config;

class AttributeSelectionMode implements OptionSourceInterface
{
    /**
     * @return array
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Config::MODE_AUTOMATIC, 'label' => __('Automatic')],
            ['value' => Config::MODE_SELECTED_ONLY, 'label' => __('Only selected attributes')],
        ];
    }
}
