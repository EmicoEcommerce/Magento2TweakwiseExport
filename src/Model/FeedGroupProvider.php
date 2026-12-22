<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;

class FeedGroupProvider
{
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Json $serializer,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config
    ) {
    }

    /** @return FeedGroup[] */
    public function getGroups(): array
    {
        if (!$this->config->isStoreLevelExportEnabled()) {
            return [];
        }

        $value = (string) $this->scopeConfig->getValue(Config::PATH_FEED_GROUPS);
        if ($value === '') {
            return [];
        }

        $groups = [];
        foreach ((array) $this->serializer->unserialize($value) as $row) {
            $groups[$row['code']] = new FeedGroup(
                (string) $row['code'],
                array_map('intval', (array) $row['store_ids']),
                (string) ($row['api_import_url'] ?? ''),
                (string) ($row['api_import_url_stock'] ?? ''),
                (string) ($row['api_import_url_price'] ?? '')
            );
        }

        return $groups;
    }

    public function getGroup(string $code): ?FeedGroup
    {
        return $this->getGroups()[$code] ?? null;
    }

    public function getGroupByStoreId(int $storeId): ?FeedGroup
    {
        foreach ($this->getGroups() as $group) {
            if ($group->hasStore($storeId)) {
                return $group;
            }
        }

        return null;
    }

    /** @return StoreInterface[] */
    public function getEnabledStores(FeedGroup $group): array
    {
        return array_filter(
            $this->storeManager->getStores(),
            fn (StoreInterface $store): bool => $group->hasStore((int) $store->getId())
                && $this->config->isEnabled((int) $store->getId())
        );
    }
}
