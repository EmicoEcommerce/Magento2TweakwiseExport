<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Block\Config\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\DataObject;

class FeedGroups extends AbstractFieldArray
{
    private ?StoreViewSelect $storeViewSelect = null;

    public function render(AbstractElement $element): string
    {
        /** @var string $label */
        $label = $this->escapeHtml($element->getLabel());
        $html = sprintf(
            '<td colspan="4"><p><strong>%s</strong></p>%s<p class="note"><span>%s</span></p></td>',
            $label,
            $this->_getElementHtml($element),
            $element->getComment()
        );

        return $this->_decorateRowHtml($element, $html);
    }

    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    protected function _prepareToRender(): void
    {
        $this->addColumn('code', ['label' => __('Code'), 'class' => 'input-text required-entry']);
        $this->addColumn('store_ids', ['label' => __('Store views'), 'renderer' => $this->getStoreViewSelect()]);
        $this->addColumn('api_import_url', ['label' => __('Import API Url'), 'class' => 'input-text validate-url']);
        $this->addColumn('api_import_url_stock', ['label' => __('Import API Url stock'), 'class' => 'input-text validate-url']);
        $this->addColumn('api_import_url_price', ['label' => __('Import API Url price'), 'class' => 'input-text validate-url']);
        $this->_addAfter = false;
        $this->_addButtonLabel = (string) __('Add feed group');
    }

    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    protected function _prepareArrayRow(DataObject $row): void
    {
        $selected = [];
        foreach ((array) $row->getData('store_ids') as $storeId) {
            $selected['option_' . $this->getStoreViewSelect()->calcOptionHash($storeId)] = 'selected="selected"';
        }

        $row->setData('option_extra_attrs', $selected);
    }

    private function getStoreViewSelect(): StoreViewSelect
    {
        if ($this->storeViewSelect) {
            return $this->storeViewSelect;
        }

        /** @var StoreViewSelect $storeViewSelect */
        $storeViewSelect = $this->getLayout()->createBlock(
            StoreViewSelect::class,
            '',
            ['data' => ['is_render_to_js_template' => true]]
        );

        return $this->storeViewSelect = $storeViewSelect;
    }
}
