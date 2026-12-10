<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Observer;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product\Processor;
use LupaSearch\LupaSearchPlugin\Observer\InvalidateProductIndexOnBoostFieldsChange;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class InvalidateProductIndexOnBoostFieldsChangeTest extends TestCase
{
    /**
     * @var ProductConfigInterface|MockObject
     */
    private $productConfig;

    /**
     * @var Processor|MockObject
     */
    private $processor;

    private InvalidateProductIndexOnBoostFieldsChange $object;

    public function testInvalidatesWhenBoostFieldsChanged(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->processor->expects(self::once())->method('markIndexerAsInvalid');

        $this->object->execute($this->createObserver(['lupasearch/queries/product/boost_fields']));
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
        $this->object = new InvalidateProductIndexOnBoostFieldsChange($this->productConfig, $this->processor);
    }

    /**
     * @param string[] $changedPaths
     */
    private function createObserver(array $changedPaths): Observer
    {
        return new Observer(['event' => new Event(['changed_paths' => $changedPaths])]);
    }
}
