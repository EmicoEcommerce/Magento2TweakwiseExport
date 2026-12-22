<?php

declare(strict_types=1);

namespace Tweakwise\Test\Functional\Export;

use Emico\CodeCept\Models\Fixtures\ProductFixture;
use Hipex\Magento2Psr7Bridge\Http\Connector;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\Text;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mockery;
use SimpleXMLElement;
use Symfony\Component\Console\Tester\CommandTester;
use Tweakwise\Magento2TweakwiseExport\Block\Config\Form\Field\FeedGroups as FeedGroupsField;
use Tweakwise\Magento2TweakwiseExport\Console\Command\ExportCommand;
use Tweakwise\Magento2TweakwiseExport\Cron\Export as ExportCron;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\Config\Backend\FeedGroups;
use Tweakwise\Magento2TweakwiseExport\Model\RequestValidator;
use Tweakwise\Test\Support\Export\AbstractExportTest;
use Tweakwise\Test\Support\Performance\WebsiteGenerator;

/**
 * @see \Tweakwise\Magento2TweakwiseExport\Model\FeedGroupProvider
 */
class FeedGroupTest extends AbstractExportTest
{
    private const GROUPED_STORE = WebsiteGenerator::CODE_PREFIX . '1';
    private const SINGLE_STORE = WebsiteGenerator::CODE_PREFIX . '2';
    private const GROUP_CODE = 'sports';

    private WebsiteGenerator $websites;

    // phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
    public function _before(): void
    {
        parent::_before();

        $objectManager = $this->tester->getObjectManager();
        $this->websites = new WebsiteGenerator($objectManager->get(ResourceConnection::class));
        $this->websites->add(2);
        $this->refreshStores();

        $this->tester->mockConfig(Config::PATH_STORE_LEVEL_EXPORT_ENABLED, '1');
        $this->tester->mockConfig(Config::PATH_FEED_GROUPS, json_encode([
            'row' => [
                'code' => self::GROUP_CODE,
                'store_ids' => [$this->storeId('default'), $this->storeId(self::GROUPED_STORE)],
            ],
        ]));
    }

    // phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        $feedFiles = array_map($this->feedFile(...), [self::GROUP_CODE, self::SINGLE_STORE]);
        array_map('unlink', array_filter($feedFiles, 'is_file'));

        if (isset($this->websites)) {
            $this->refreshStores();
            $this->tester->cleanUp();
            $this->websites->removeAll();
            $this->refreshStores();
        }

        parent::_after();
    }

    public function testCronWritesOneFeedPerGroupAndPerUngroupedStore(): void
    {
        $product = $this->tester->createFixture(new ProductFixture('feed-group-test-cron'));

        $this->tester->getObjectManager()->create(ExportCron::class)->generateFeed();

        $groupItems = $this->itemIds(self::GROUP_CODE);
        $this->assertContains($this->feedId($product), $groupItems);
        $this->assertContains($this->feedId($product, self::GROUPED_STORE), $groupItems);
        $this->assertNotContains($this->feedId($product, self::SINGLE_STORE), $groupItems);

        $singleItems = $this->itemIds(self::SINGLE_STORE);
        $this->assertContains($this->feedId($product, self::SINGLE_STORE), $singleItems);
        $this->assertNotContains($this->feedId($product), $singleItems);

        $this->assertFileDoesNotExist($this->feedFile('default'));
        $this->assertFileDoesNotExist($this->feedFile(self::GROUPED_STORE));
    }

    /**
     * @dataProvider commandProvider
     * @param string[] $options
     */
    public function testCommandAcceptsOnlyValidCombinations(array $options, int $exitCode, string $output): void
    {
        $command = new CommandTester($this->tester->getObjectManager()->create(ExportCommand::class));

        $this->assertSame($exitCode, $command->execute($options));
        $this->assertStringContainsString($output, $command->getDisplay());
    }

    /** @return mixed[] */
    public static function commandProvider(): array
    {
        return [
            'group' => [['--feed' => 'sports'], 0, 'generating feed for group sports'],
            'unknown group' => [['--feed' => 'unknown'], -1, 'Feed group does not exist'],
            'group and store' => [['--feed' => 'sports', '--store' => 'default'], -1, 'not both'],
            'grouped store' => [['--store' => 'default'], -1, 'use --feed sports'],
        ];
    }

    /**
     * @dataProvider requestProvider
     * @param string[] $params
     */
    public function testRequestAcceptsOnlyValidCombinations(array $params, bool $expected): void
    {
        $request = Mockery::mock(RequestInterface::class);
        $request->shouldReceive('getParam')->andReturnUsing(static fn (string $key) => $params[$key] ?? null);

        $validator = $this->tester->getObjectManager()->create(RequestValidator::class);

        $this->assertSame($expected, $validator->validateStoreKey($request));
    }

    /** @return mixed[] */
    public static function requestProvider(): array
    {
        return [
            'group' => [['feed' => 'sports'], true],
            'ungrouped store' => [['store' => self::SINGLE_STORE], true],
            'unknown group' => [['feed' => 'unknown'], false],
            'group and store' => [['feed' => 'sports', 'store' => self::SINGLE_STORE], false],
            'grouped store' => [['store' => 'default'], false],
        ];
    }

    /**
     * @dataProvider invalidGroupProvider
     * @param mixed[] $rows
     */
    public function testInvalidGroupsAreNotSaved(array $rows, string $message): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage($message);

        $this->tester->getObjectManager()->create(FeedGroups::class)->setValue($rows)->beforeSave();
    }

    /** @return mixed[] */
    public static function invalidGroupProvider(): array
    {
        $group = static fn (string $code, array $storeIds): array => ['code' => $code, 'store_ids' => $storeIds];

        return [
            'store in two groups' => [[$group('a', ['1']), $group('b', ['1'])], 'only belong to one feed group'],
            'duplicate code' => [[$group('a', ['1']), $group('a', ['2'])], 'used more than once'],
            'unsafe code' => [[$group('a_b', ['1'])], 'may only contain'],
            'store code as group code' => [[$group('default', ['1'])], 'already used as a store code'],
            'no store views' => [[$group('a', [])], 'at least one store view'],
        ];
    }

    /** @return string[] */
    public function testSavedStoreViewsAreSelectedInAdmin(): void
    {
        $objectManager = $this->tester->getObjectManager();
        $element = $objectManager->create(Text::class);
        $element->setForm($objectManager->create(Form::class));
        $element->setHtmlId('feed_groups');
        $element->setName('feed_groups');
        $element->setValue(['_row' => ['code' => 'group', 'store_ids' => ['1', '2']]]);
        $field = $objectManager->get(LayoutInterface::class)->createBlock(FeedGroupsField::class);
        $field->setElement($element);

        $rows = $field->getArrayRows();

        $this->assertCount(2, (array) $rows['_row']->getData('option_extra_attrs'));
    }

    private function itemIds(string $code): array
    {
        $this->assertFileExists($this->feedFile($code));
        $feed = simplexml_load_file($this->feedFile($code));
        $this->assertInstanceOf(SimpleXMLElement::class, $feed);

        $ids = [];
        foreach ($feed->items->item as $item) {
            $ids[] = (string)strtok((string)$item->id, '-');
        }

        return $ids;
    }

    private function feedFile(string $code): string
    {
        return BP . '/var/feeds/tweakwise-' . $code . '.xml';
    }

    private function storeId(string $code): string
    {
        $storeManager = $this->tester->getObjectManager()->get(StoreManagerInterface::class);

        return (string)$storeManager->getStore($code)->getId();
    }

    private function refreshStores(): void
    {
        $this->tester->clearCache();
        $this->tester->forEachConnector(
            static function (Connector $connector): void {
                $connector->getObjectManager()->get(StoreManagerInterface::class)->reinitStores();
            }
        );
    }
}
