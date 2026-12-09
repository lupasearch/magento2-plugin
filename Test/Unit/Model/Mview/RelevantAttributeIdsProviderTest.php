<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Model\Mview;

use LupaSearch\LupaSearchPlugin\Model\Config\Queries\ProductConfigInterface;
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
     * @var ProductConfigInterface|MockObject
     */
    private $queriesProductConfig;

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

    protected function setUp(): void
    {
        $this->relevantAttributeIds = $this->createMock(RelevantAttributeIds::class);
        $this->queriesProductConfig = $this->createMock(ProductConfigInterface::class);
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
            $this->queriesProductConfig,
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
