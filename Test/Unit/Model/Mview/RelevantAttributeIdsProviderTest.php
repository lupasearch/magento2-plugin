<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Model\Mview;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface as IndexProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Config\Queries\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsCache;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsProvider;
use LupaSearch\LupaSearchPlugin\Model\Provider\Attributes\ContainsProductCodeAttributeMapInterface;
use LupaSearch\LupaSearchPlugin\Model\Provider\Attributes\SystemAttributeMapInterface;
use LupaSearch\LupaSearchPlugin\Model\ResourceModel\Product\RelevantAttributeIds;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RelevantAttributeIdsProviderTest extends TestCase
{
    /**
     * @var RelevantAttributeIds|MockObject
     */
    private $relevantAttributeIds;

    /**
     * @var RelevantAttributeIdsCache|MockObject
     */
    private $cache;

    /**
     * @var ProductConfigInterface|MockObject
     */
    private $queriesProductConfig;

    /**
     * @var IndexProductConfigInterface|MockObject
     */
    private $indexProductConfig;

    /**
     * @var SystemAttributeMapInterface|MockObject
     */
    private $systemAttributeMap;

    /**
     * @var ContainsProductCodeAttributeMapInterface|MockObject
     */
    private $containsProductCodeAttributeMap;

    public function testGetIdsMergesStaticBoostAndSystemCodes(): void
    {
        $this->queriesProductConfig->method('getBoostFields')->willReturn(['lupasearch_boost', 'name']);
        $this->systemAttributeMap->method('getList')->willReturn(['title' => 'name', 'sku' => 'sku']);
        $this->containsProductCodeAttributeMap->method('getList')->willReturn(['title' => 'name']);

        $this->relevantAttributeIds
            ->expects(self::once())
            ->method('fetchIds')
            ->with(['status', 'lupasearch_boost', 'name', 'sku'], true, [])
            ->willReturn([5, 7, 5]);

        $this->cache->expects(self::once())->method('save')->with(self::isType('string'), [5, 7]);

        $provider = $this->createProvider(['status', ''], true, [], true, true);

        self::assertSame([5, 7], $provider->getIds());
    }

    public function testGetIdsWithoutBoostAndSystemCodes(): void
    {
        $this->queriesProductConfig->expects(self::never())->method('getBoostFields');
        $this->systemAttributeMap->expects(self::never())->method('getList');
        $this->containsProductCodeAttributeMap->expects(self::never())->method('getList');

        $this->relevantAttributeIds
            ->expects(self::once())
            ->method('fetchIds')
            ->with(['price', 'special_price'], true, ['decimal'])
            ->willReturn([77, 78]);

        $provider = $this->createProvider(['price', 'special_price'], true, ['decimal'], false, false);

        self::assertSame([77, 78], $provider->getIds());
    }

    public function testGetIdsIncludesConfiguredAdditionalCodes(): void
    {
        $this->indexProductConfig->method('getAdditionalRelevantAttributeCodes')->willReturn(['erp_color', 'name']);
        $this->relevantAttributeIds
            ->expects(self::once())
            ->method('fetchIds')
            ->with(['name', 'erp_color'], true, [])
            ->willReturn([3, 99]);

        self::assertSame([3, 99], $this->createProvider(['name'], true, [], false, false)->getIds());
    }

    public function testGetIdsReturnsCachedIdsWithoutQuery(): void
    {
        $this->cache = $this->createMock(RelevantAttributeIdsCache::class);
        $this->cache->method('load')->willReturn([11, 12]);
        $this->cache->expects(self::never())->method('save');
        $this->relevantAttributeIds->expects(self::never())->method('fetchIds');

        $provider = $this->createProvider(['name'], true, [], false, false);

        self::assertSame([11, 12], $provider->getIds());
    }

    public function testProductAndPriceProvidersUseDifferentCacheKeys(): void
    {
        $keys = [];
        $this->cache = $this->createMock(RelevantAttributeIdsCache::class);
        $this->cache->method('load')->willReturnCallback(static function (string $key) use (&$keys): array {
            $keys[] = $key;

            return [1];
        });

        $this->createProvider(['name'], true, [], true, true)->getIds();
        $this->createProvider(['price'], true, ['decimal'], false, false)->getIds();

        self::assertCount(2, array_unique($keys));
    }

    protected function setUp(): void
    {
        $this->relevantAttributeIds = $this->createMock(RelevantAttributeIds::class);
        $this->cache = $this->createMock(RelevantAttributeIdsCache::class);
        $this->cache->method('load')->willReturn(null);
        $this->queriesProductConfig = $this->createMock(ProductConfigInterface::class);
        $this->indexProductConfig = $this->createMock(IndexProductConfigInterface::class);
        $this->systemAttributeMap = $this->createMock(SystemAttributeMapInterface::class);
        $this->containsProductCodeAttributeMap = $this->createMock(ContainsProductCodeAttributeMapInterface::class);
    }

    /**
     * @param string[] $attributeCodes
     * @param string[] $backendTypes
     */
    private function createProvider(
        array $attributeCodes,
        bool $includeFlagged,
        array $backendTypes,
        bool $includeBoost,
        bool $includeSystem
    ): RelevantAttributeIdsProvider {
        return new RelevantAttributeIdsProvider(
            $this->relevantAttributeIds,
            $this->cache,
            $this->queriesProductConfig,
            $this->indexProductConfig,
            $this->systemAttributeMap,
            $this->containsProductCodeAttributeMap,
            $attributeCodes,
            $includeFlagged,
            $backendTypes,
            $includeBoost,
            $includeSystem,
        );
    }
}
