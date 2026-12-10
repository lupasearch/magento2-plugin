<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Observer;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product\Processor;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

use function in_array;
use function is_array;

class InvalidateProductIndexOnBoostFieldsChange implements ObserverInterface
{
    private const BOOST_FIELDS_PATH = 'lupasearch/queries/product/boost_fields';

    private ProductConfigInterface $productConfig;

    private Processor $processor;

    public function __construct(ProductConfigInterface $productConfig, Processor $processor)
    {
        $this->productConfig = $productConfig;
        $this->processor = $processor;
    }

    public function execute(Observer $observer): void
    {
        $changedPaths = $observer->getEvent()->getData('changed_paths');

        if (
            !is_array($changedPaths) ||
            !in_array(self::BOOST_FIELDS_PATH, $changedPaths, true) ||
            !$this->productConfig->isRelevantChangesTrackingEnabled()
        ) {
            return;
        }

        $this->processor->markIndexerAsInvalid();
    }
}
