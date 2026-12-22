<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\StoreManagerInterface;

class FeedGroups extends ArraySerialized
{
    private const CODE_PATTERN = '/^[a-z0-9-]+$/';

    /** @param mixed[] $data */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly StoreManagerInterface $storeManager,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?Json $serializer = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data,
            $serializer
        );
    }

    /**
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            unset($value['__empty']);
            $this->validateGroups($value);
        }

        return parent::beforeSave();
    }

    /**
     * @param mixed[] $rows
     * @throws LocalizedException
     */
    private function validateGroups(array $rows): void
    {
        $codes = [];
        $storeIds = [];
        foreach ($rows as $row) {
            $code = (string) ($row['code'] ?? '');
            $this->validateCode($code, $codes);
            $codes[] = $code;

            $groupStoreIds = (array) ($row['store_ids'] ?? []);
            if (!$groupStoreIds) {
                throw new LocalizedException(__('Feed group "%1" needs at least one store view.', $code));
            }

            if (array_intersect_key(array_flip($groupStoreIds), $storeIds)) {
                throw new LocalizedException(__('A store view can only belong to one feed group.'));
            }

            $storeIds += array_flip($groupStoreIds);
        }
    }

    /**
     * @param string[] $usedCodes
     * @throws LocalizedException
     */
    private function validateCode(string $code, array $usedCodes): void
    {
        if (!preg_match(self::CODE_PATTERN, $code)) {
            throw new LocalizedException(__('Feed group code "%1" may only contain a-z, 0-9 and "-".', $code));
        }

        if (in_array($code, $usedCodes, true)) {
            throw new LocalizedException(__('Feed group code "%1" is used more than once.', $code));
        }

        foreach ($this->storeManager->getStores() as $store) {
            if ($store->getCode() === $code) {
                throw new LocalizedException(__('Feed group code "%1" is already used as a store code.', $code));
            }
        }
    }
}
