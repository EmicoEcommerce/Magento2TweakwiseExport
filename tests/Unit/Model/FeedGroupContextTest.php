<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model;

use Emico\CodeCept\Test\Unit;
use Magento\Store\Api\Data\StoreInterface;
use Mockery;
use RuntimeException;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroup;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupContext;
use Tweakwise\Test\Support\UnitTester;

class FeedGroupContextTest extends Unit
{
    protected UnitTester $tester;

    public function _after(): void
    {
        Mockery::close();
    }

    public function testAllStoresAreKeptWithoutGroup(): void
    {
        $stores = [1 => $this->createStore(1), 2 => $this->createStore(2)];

        $this->assertSame($stores, (new FeedGroupContext())->filterStores($stores));
    }

    public function testOnlyStoresOfTheActiveGroupAreKept(): void
    {
        $context = new FeedGroupContext();
        $stores = [1 => $this->createStore(1), 2 => $this->createStore(2)];

        $filtered = $context->runWithGroup(
            new FeedGroup('sports', [2]),
            static fn (): array => $context->filterStores($stores)
        );

        $this->assertSame([2 => $stores[2]], $filtered);
        $this->assertNull($context->getGroup());
    }

    public function testGroupIsClearedWhenTheActionFails(): void
    {
        $context = new FeedGroupContext();

        $this->expectException(RuntimeException::class);

        try {
            $context->runWithGroup(
                new FeedGroup('sports', [2]),
                static fn () => throw new RuntimeException('failed')
            );
        } finally {
            $this->assertNull($context->getGroup());
        }
    }

    private function createStore(int $id): StoreInterface
    {
        $store = Mockery::mock(StoreInterface::class);
        $store->shouldReceive('getId')->andReturn($id);

        return $store;
    }
}
