<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model;

use Magento\Store\Api\Data\StoreInterface;

class FeedGroupContext
{
    private ?FeedGroup $group = null;

    public function getGroup(): ?FeedGroup
    {
        return $this->group;
    }

    public function runWithGroup(FeedGroup $group, callable $action): mixed
    {
        $previousGroup = $this->group;
        $this->group = $group;

        try {
            return $action();
        } finally {
            $this->group = $previousGroup;
        }
    }

    /**
     * @param StoreInterface[] $stores
     * @return StoreInterface[]
     */
    public function filterStores(array $stores): array
    {
        $group = $this->group;
        if ($group === null) {
            return $stores;
        }

        return array_filter(
            $stores,
            static fn (StoreInterface $store): bool => $group->hasStore((int) $store->getId())
        );
    }
}
