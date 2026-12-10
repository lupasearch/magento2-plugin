<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Observer;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfig;
use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product\Processor;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

use function array_intersect;
use function is_array;

class InvalidateProductIndexOnRelevantConfigChange implements ObserverInterface
{
    private const PATHS = [
        'lupasearch/queries/product/boost_fields',
        ProductConfig::XML_CONFIG_PATH_ADDITIONAL_RELEVANT_ATTRIBUTES,
    ];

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
            !array_intersect(self::PATHS, $changedPaths) ||
            !$this->productConfig->isRelevantChangesTrackingEnabled()
        ) {
            return;
        }

        $this->processor->markIndexerAsInvalid();
    }
}
