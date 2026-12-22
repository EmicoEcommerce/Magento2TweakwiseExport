<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

namespace Tweakwise\Magento2TweakwiseExport\Model;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Tweakwise\Magento2TweakwiseExport\Model\Config;

class RequestValidator
{
    /**
     * @var Config
     */
    protected $config;

    /**
     * RequestValidator constructor.
     * @param Config $config
     */
    public function __construct(
        Config $config,
        private readonly FeedGroupProvider $feedGroupProvider,
        private readonly StoreManagerInterface $storeManager,
    ) {
        $this->config = $config;
    }

    /**
     * @param RequestInterface $request
     * @return bool
     */
    public function validateRequestKey(RequestInterface $request): bool
    {
        $key = (string) $this->config->getKey();
        $requestKey = $request->getParam('key');

        if ($key === '' || !is_string($requestKey)) {
            return false;
        }

        return hash_equals($key, $requestKey);
    }

    public function validateStoreKey(RequestInterface $request): bool
    {
        $store = $request->getParam('store');
        $feed = $request->getParam('feed');
        if (!$this->config->isStoreLevelExportEnabled()) {
            return $store === null && $feed === null;
        }

        if ($feed !== null) {
            return $store === null && $this->isExportableFeedGroup($feed);
        }

        return $store === null || !$this->isGroupedStore($store);
    }

    private function isExportableFeedGroup(mixed $code): bool
    {
        $group = is_string($code) ? $this->feedGroupProvider->getGroup($code) : null;

        return $group !== null && $this->feedGroupProvider->getEnabledStores($group) !== [];
    }

    private function isGroupedStore(mixed $store): bool
    {
        if (!$this->feedGroupProvider->getGroups()) {
            return false;
        }

        try {
            $storeId = (int) $this->storeManager->getStore($store)->getId();
        } catch (NoSuchEntityException) {
            return false;
        }

        return $this->feedGroupProvider->getGroupByStoreId($storeId) !== null;
    }

    public function validateType(RequestInterface $request): bool
    {
        $type = $request->getParam('type');
        if ($type === 'stock' || $type === 'price' || empty($type)) {
            return true;
        }

        return false;
    }
}
