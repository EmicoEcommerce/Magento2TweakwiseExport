<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

/**
 * Tweakwise (https://www.tweakwise.com/) - All Rights Reserved
 *
 * @copyright Copyright (c) 2017-2022 Tweakwise.com B.V. (https://www.tweakwise.com)
 * @license   http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Tweakwise\Magento2TweakwiseExport\Cron;

use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupProvider;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupContext;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Export as ExportService;
use Tweakwise\Magento2TweakwiseExport\Model\Logger;
use Magento\Store\Model\StoreManagerInterface;

class Export
{
    /**
     * Code of the cronjob
     */
    public const JOB_CODE = 'tweakwise_magento2_tweakwise_export';

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var ExportService
     */
    protected $export;

    /**
     * @var Logger
     */
    protected $log;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * Export constructor.
     *
     * @param Config $config
     * @param ExportService $export
     * @param Logger $log
     */
    public function __construct(
        Config $config,
        ExportService $export,
        Logger $log,
        StoreManagerInterface $storeManager,
        private readonly FeedGroupProvider $feedGroupProvider,
        private readonly FeedGroupContext $feedGroupContext,
    ) {
        $this->config = $config;
        $this->export = $export;
        $this->log = $log;
        $this->storeManager = $storeManager;
    }

    public function execute(): void
    {
        $this->generateFeed();
    }

    public function executeStock(): void
    {
        $this->generateFeed('stock');
    }

    public function executePrice(): void
    {
        $this->generateFeed('price');
    }

    /**
     * Export feed
     * @throws \Exception
     */
    public function generateFeed($type = null): void // @phpstan-ignore-line
    {
        if ($this->config->isRealTime()) {
            $this->log->debug('Export set to real time, skipping cron export.');
            return;
        }

        if ($this->storeManager->isSingleStoreMode() && !$this->config->isEnabled()) {
            return;
        }

        $validate = $this->config->isValidate();
        if ($this->config->isStoreLevelExportEnabled()) {
            $this->generateGroupFeeds($validate, $type);

            foreach ($this->storeManager->getStores() as $store) {
                // @phpstan-ignore-next-line
                if (!$this->config->isEnabled($store) || $this->isGrouped((int) $store->getId())) {
                    continue;
                }

                $feedFile = $this->config->getDefaultFeedFile($store, $type);
                $this->export->generateToFile($feedFile, $validate, $store, $type);
            }

            return;
        }

        $feedFile = $this->config->getDefaultFeedFile($store = null, $type);
        $this->export->generateToFile($feedFile, $validate, $store = null, $type);
    }

    private function generateGroupFeeds(bool $validate, ?string $type): void
    {
        foreach ($this->feedGroupProvider->getGroups() as $group) {
            if (!$this->feedGroupProvider->getEnabledStores($group)) {
                continue;
            }

            $this->feedGroupContext->runWithGroup($group, function () use ($validate, $type): void {
                $feedFile = $this->config->getDefaultFeedFile(null, $type);
                $this->export->generateToFile($feedFile, $validate, null, $type);
            });
        }
    }

    private function isGrouped(int $storeId): bool
    {
        return $this->feedGroupProvider->getGroupByStoreId($storeId) !== null;
    }
}
