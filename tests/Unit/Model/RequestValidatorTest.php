<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model;

use Emico\CodeCept\Test\Unit;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mockery;
use Tweakwise\Magento2TweakwiseExport\Model\Config;
use Tweakwise\Magento2TweakwiseExport\Model\FeedGroupProvider;
use Tweakwise\Magento2TweakwiseExport\Model\RequestValidator;
use Tweakwise\Test\Support\UnitTester;

class RequestValidatorTest extends Unit
{
    protected UnitTester $tester;

    public function _after(): void
    {
        Mockery::close();
    }

    /**
     * @dataProvider requestKeyProvider
     */
    public function testValidateRequestKey(?string $configuredKey, mixed $requestKey, bool $expected): void
    {
        $config = Mockery::mock(Config::class);
        $config->shouldReceive('getKey')->andReturn($configuredKey);

        $request = Mockery::mock(RequestInterface::class);
        $request->shouldReceive('getParam')->with('key')->andReturn($requestKey);

        $validator = new RequestValidator(
            $config,
            Mockery::mock(FeedGroupProvider::class),
            Mockery::mock(StoreManagerInterface::class)
        );

        $this->assertSame($expected, $validator->validateRequestKey($request));
    }

    public static function requestKeyProvider(): array
    {
        return [
            'unset key, no param' => [null, null, false],
            'unset key, empty param' => [null, '', false],
            'empty key, empty param' => ['', '', false],
            'empty key, no param' => ['', null, false],
            'configured key, no param' => ['secret', null, false],
            'configured key, empty param' => ['secret', '', false],
            'configured key, wrong param' => ['secret', 'wrong', false],
            'configured key, array param' => ['secret', ['secret'], false],
            'configured key, matching param' => ['secret', 'secret', true],
        ];
    }
}
