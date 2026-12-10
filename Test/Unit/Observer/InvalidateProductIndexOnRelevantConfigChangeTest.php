<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Observer;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product\Processor;
use LupaSearch\LupaSearchPlugin\Observer\InvalidateProductIndexOnRelevantConfigChange;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class InvalidateProductIndexOnRelevantConfigChangeTest extends TestCase
{
    /**
     * @var ProductConfigInterface|MockObject
     */
    private $productConfig;

    /**
     * @var Processor|MockObject
     */
    private $processor;

    private InvalidateProductIndexOnRelevantConfigChange $object;

    public function testInvalidatesWhenBoostFieldsChanged(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::once())->method('markIndexerAsInvalid');

        $this->object->execute($this->createObserver(['lupasearch/queries/product/boost_fields']));
    }

    public function testInvalidatesWhenAdditionalRelevantAttributesChanged(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::once())->method('markIndexerAsInvalid');

        $this->object->execute($this->createObserver(['lupasearch/index/product/additional_relevant_attributes']));
    }

    public function testIgnoresOtherPaths(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::never())->method('markIndexerAsInvalid');

        $this->object->execute($this->createObserver(['lupasearch/index/batch_size']));
    }

    public function testIgnoresWhenTrackingDisabled(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(false);
        $this->processor->expects(self::never())->method('markIndexerAsInvalid');

        $this->object->execute($this->createObserver(['lupasearch/queries/product/boost_fields']));
    }

    protected function setUp(): void
    {
        $this->productConfig = $this->createMock(ProductConfigInterface::class);
        $this->processor = $this->createMock(Processor::class);
        $this->object = new InvalidateProductIndexOnRelevantConfigChange($this->productConfig, $this->processor);
    }

    /**
     * @param string[] $changedPaths
     */
    private function createObserver(array $changedPaths): Observer
    {
        return new Observer(['event' => new Event(['changed_paths' => $changedPaths])]);
    }
}
