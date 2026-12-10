<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Model\Attribute\Product\AfterSave;

use LupaSearch\LupaSearchPlugin\Model\Attribute\Product\AfterSave\RelevantAttribute;
use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product\Processor;
use LupaSearch\LupaSearchPlugin\Model\Provider\ProductsProviderInterface;
use LupaSearch\LupaSearchPlugin\Model\QueriesGeneratorInterface;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RelevantAttributeTest extends TestCase
{
    private RelevantAttribute $object;

    /**
     * @var Processor|MockObject
     */
    private $processor;

    /**
     * @var ProductsProviderInterface|MockObject
     */
    private $productsProvider;

    /**
     * @var ProductConfigInterface|MockObject
     */
    private $productConfig;

    public function testReindexesWhenAttributeBecomesSortable(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->productsProvider->method('getAllIdsByAttribute')->willReturn([1, 2]);
        $this->processor->expects(self::once())->method('reindexList')->with([1, 2], true);

        $this->object->process($this->createAttribute([], ['used_for_sort_by' => 1]));
    }

    public function testSkipsWhenTrackingDisabled(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(false);
        $this->processor->expects(self::never())->method('reindexList');

        $this->object->process($this->createAttribute([], ['used_for_sort_by' => 1]));
    }

    public function testSkipsWhenAttributeWasAlreadyRelevant(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::never())->method('reindexList');

        $this->object->process(
            $this->createAttribute(['is_searchable' => 1], ['is_searchable' => 1, 'used_for_sort_by' => 1]),
        );
    }

    public function testSkipsWhenFilterableHandlerAlreadyReindexes(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::never())->method('reindexList');

        $this->object->process($this->createAttribute([], ['is_filterable' => 1]));
    }

    public function testInvalidatesWhenTooManyProducts(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->productConfig->method('getAttributeMaxProductSize')->willReturn(1);
        $this->productsProvider->method('getAllIdsByAttribute')->willReturn([1, 2]);
        $this->processor->expects(self::never())->method('reindexList');
        $this->processor->expects(self::once())->method('markIndexerAsInvalid');

        $this->object->process($this->createAttribute([], ['is_visible_in_advanced_search' => 1]));
    }

    protected function setUp(): void
    {
        $this->processor = $this->createMock(Processor::class);
        $this->productsProvider = $this->createMock(ProductsProviderInterface::class);
        $this->productConfig = $this->createMock(ProductConfigInterface::class);
        $this->productConfig->method('getAttributeMaxProductSize')->willReturn(10000);

        $this->object = new RelevantAttribute(
            $this->createMock(QueriesGeneratorInterface::class),
            $this->processor,
            $this->productsProvider,
            $this->productConfig,
        );
    }

    /**
     * @param array<string, int> $origData
     * @param array<string, int> $data
     */
    private function createAttribute(array $origData, array $data): Attribute
    {
        $attribute = $this->getMockBuilder(Attribute::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        foreach ($origData as $key => $value) {
            $attribute->setOrigData($key, $value);
        }

        $attribute->setData($data);

        return $attribute;
    }
}
