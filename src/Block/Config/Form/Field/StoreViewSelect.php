<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Block\Config\Form\Field;

use Magento\Framework\View\Element\Context;
use Magento\Framework\View\Element\Html\Select;
use Magento\Store\Model\StoreManagerInterface;

class StoreViewSelect extends Select
{
    /** @param mixed[] $data */
    public function __construct(
        Context $context,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function setInputName(string $value): static
    {
        $this->setName($value . '[]');

        return $this;
    }

    public function setInputId(string $value): static
    {
        $this->setId($value);

        return $this;
    }

    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    protected function _toHtml(): string
    {
        if (!$this->getOptions()) {
            foreach ($this->storeManager->getStores() as $store) {
                $this->addOption((string) $store->getId(), sprintf('%s (%s)', $store->getName(), $store->getCode()));
            }
        }

        $this->setExtraParams('multiple="multiple" size="8" style="min-width:200px"');

        return parent::_toHtml();
    }
}
