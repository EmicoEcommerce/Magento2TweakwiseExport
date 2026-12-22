<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing
/**
 * Tweakwise (https://www.tweakwise.com/) - All Rights Reserved
 *
 * @copyright Copyright (c) 2017-2022 Tweakwise.com B.V. (https://www.tweakwise.com)
 * @license   http://opensource.org/licenses/osl-3.0.php  Open Software License (OSL 3.0)
 */

namespace Tweakwise\Magento2TweakwiseExport\Console\Command;

use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupProvider;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupContext;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Export;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroup;
use Tweakwise\Magento2TweakwiseExport\Model\Logger;
use Tweakwise\Magento2TweakwiseExport\Profiler\Driver\ConsoleDriver;
use Exception;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Profiler;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ExportCommand extends Command
{
    /**
     * @var Config
     */
    protected $config;

    /**
     * @var Export
     */
    protected $export;

    /**
     * @var State
     */
    protected $state;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var Logger
     */
    protected $log;

    // @phpstan-ignore-next-line
    protected $type;

    /**
     * ExportCommand constructor.
     *
     * @param Config $config
     * @param Export $export
     * @param State $state
     */
    public function __construct(
        Config $config,
        Export $export,
        State $state,
        StoreManagerInterface $storeManager,
        Logger $log,
        private readonly FeedGroupProvider $feedGroupProvider,
        private readonly FeedGroupContext $feedGroupContext,
    ) {
        $this->config = $config;
        $this->export = $export;
        $this->state = $state;
        $this->storeManager = $storeManager;
        $this->log   = $log;
        parent::__construct();
    }

    /**
     * {@inheritdoc}
     */
    protected function configure(): void
    {
        $this->setName('tweakwise:export')
            ->addOption('file', 'f', InputArgument::OPTIONAL, 'Export to specific file')
            ->addOption('store', 's', InputArgument::OPTIONAL, 'Export specific store')
            ->addOption('feed', null, InputArgument::OPTIONAL, 'Export specific feed group')
            ->addOption(
                'type',
                't',
                InputArgument::OPTIONAL,
                'Export type [stock] for stock only export, [price] for price export only'
            )
            ->addOption(
                'validate',
                'c',
                InputOption::VALUE_OPTIONAL,
                'Validate feed and rollback if fails [y/n].'
            )
            ->addOption(
                'debug',
                'd',
                InputOption::VALUE_NONE,
                'Debugging enables profiler.'
            )
            ->setDescription('Export tweakwise feed');
    }

    /**
     * {@inheritdoc}
     * @throws Exception
     * phpcs:disable Generic.Metrics.CyclomaticComplexity.TooHigh
     * @SuppressWarnings("PHPMD.CyclomaticComplexity")
     * @SuppressWarnings("PHPMD.ExcessiveMethodLength")
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->state->emulateAreaCode(
            Area::AREA_CRONTAB,
            function () use ($input, $output) {
                if ($input->getOption('debug')) {
                    Profiler::enable();
                    Profiler::add(new ConsoleDriver($output));
                }

                $isStoreLevelExportEnabled = $this->config->isStoreLevelExportEnabled();
                $storeCode = (string) $input->getOption('store');
                $feedCode = (string) $input->getOption('feed');
                $store = null;

                $type = (string)$input->getOption('type');

                if (!empty($this->type)) {
                    $type = $this->type;
                }

                if ($type !== 'stock' && $type !== '' && $type !== 'price') {
                    $output->writeln('Type option should be stock, price or not set');

                    return -1;
                }

                if (empty($type)) {
                    $type = null;
                }

                $validate = (string)$input->getOption('validate');
                if ($validate !== 'y' && $validate !== 'n' && $validate !== '') {
                    $output->writeln('Validate option can only contain y or n');

                    return -1;
                }

                $validate = $validate === '' ? $this->config->isValidate() : $validate === 'y';
                $startTime = microtime(true);
                $feedFile = (string)$input->getOption('file');

                $group = null;
                if ($feedCode !== '') {
                    $error = $this->getFeedGroupError($feedCode, $storeCode);
                    if ($error !== null) {
                        $output->writeln(sprintf('<error>%s</error>', $error));

                        return -1;
                    }

                    $group = $this->feedGroupProvider->getGroup($feedCode);
                }

                if ($group) {
                    $feedFile = $this->feedGroupContext->runWithGroup(
                        $group,
                        fn (): string => $this->exportFeedGroup($output, $group, $feedFile, $validate, $type)
                    );
                } elseif ($isStoreLevelExportEnabled) {
                    if (!$storeCode) {
                        $feedOption = $this->feedGroupProvider->getGroups() ? ' or --feed <code>' : '';
                        $output->writeln(sprintf(
                            '<error>Store level export enabled please provide --store <store-code>%s</error>',
                            $feedOption
                        ));

                        return -1;
                    }

                    try {
                        $store = $this->storeManager->getStore($storeCode);
                    } catch (NoSuchEntityException $exception) {
                        $output->writeln('<error>Store does not exist</error>');

                        return -1;
                    }
                    $storeGroup = $this->feedGroupProvider->getGroupByStoreId((int) $store->getId());
                    if ($storeGroup) {
                        $output->writeln(sprintf(
                            '<error>Store %s is in feed group %s, use --feed %s</error>',
                            $store->getCode(),
                            $storeGroup->code,
                            $storeGroup->code
                        ));

                        return -1;
                    }

                    // @phpstan-ignore-next-line
                    if (!$this->config->isEnabled($store)) {
                        $output->writeln('<error>Tweakwise export does not enabled in this store</error>');

                        return -1;
                    }

                    if (!$feedFile) {
                        $feedFile = $this->config->getDefaultFeedFile($store, $type);
                    }

                    $output->writeln(sprintf('<info>generating feed for %s</info>', $store->getCode()));
                    $this->export->generateToFile($feedFile, $validate, $store, $type);
                    $output->writeln(sprintf('<info>feed file:  %s</info>', $feedFile));
                } else {
                    if ($storeCode) {
                        $output->writeln('<error>Store level export disabled, remove --store parameter</error>');
                        return -1;
                    }

                    if (!$feedFile) {
                        $feedFile = $this->config->getDefaultFeedFile(null, $type);
                    }

                    $output->writeln('<info>generating single feed for export enabled stores</info>');
                    $this->export->generateToFile($feedFile, $validate, null, $type);
                    $output->writeln(sprintf('<info>feed file:  %s</info>', $feedFile));
                }

                $generateTime = round(microtime(true) - $startTime, 2);
                $memoryUsage  = round(
                    memory_get_peak_usage(true) / 1024 / 1024,
                    2
                );
                $output->writeln(
                    sprintf(
                        'Feed written to %s in %ss using %sMb memory',
                        $feedFile,
                        $generateTime,
                        $memoryUsage
                    )
                );

                return 0;
            }
        );
    }

    private function getFeedGroupError(string $feedCode, string $storeCode): ?string
    {
        if ($storeCode) {
            return 'Use either --store or --feed, not both';
        }

        if (!$this->config->isStoreLevelExportEnabled()) {
            return 'Store level export disabled, remove --feed parameter';
        }

        $group = $this->feedGroupProvider->getGroup($feedCode);
        if (!$group) {
            return 'Feed group does not exist';
        }

        if (!$this->feedGroupProvider->getEnabledStores($group)) {
            return 'Tweakwise export is not enabled in any store of this feed group';
        }

        return null;
    }

    private function exportFeedGroup(
        OutputInterface $output,
        FeedGroup $group,
        string $feedFile,
        bool $validate,
        ?string $type
    ): string {
        if (!$feedFile) {
            $feedFile = $this->config->getDefaultFeedFile(null, $type);
        }

        $output->writeln(sprintf('<info>generating feed for group %s</info>', $group->code));
        $this->export->generateToFile($feedFile, $validate, null, $type);
        $output->writeln(sprintf('<info>feed file:  %s</info>', $feedFile));

        return $feedFile;
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return void
     * @throws Exception
     */
    public function executeStock(InputInterface $input, OutputInterface $output): void
    {
        $this->type = 'stock';

        $this->execute($input, $output);

        $output->getVerbosity();
    }
}
