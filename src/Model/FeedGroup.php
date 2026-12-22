<?php

declare(strict_types=1);

namespace Tweakwise\Magento2TweakwiseExport\Model;

class FeedGroup
{
    /** @param int[] $storeIds */
    public function __construct(
        public readonly string $code,
        public readonly array $storeIds,
        private readonly string $apiImportUrl = '',
        private readonly string $apiImportUrlStock = '',
        private readonly string $apiImportUrlPrice = ''
    ) {
    }

    public function hasStore(int $storeId): bool
    {
        return in_array($storeId, $this->storeIds, true);
    }

    public function getApiImportUrl(?string $type = null): string
    {
        return match ($type) {
            'stock' => $this->apiImportUrlStock,
            'price' => $this->apiImportUrlPrice,
            default => $this->apiImportUrl,
        };
    }
}
