<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Observer;

use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsCache;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class CleanRelevantAttributeIdsCache implements ObserverInterface
{
    private RelevantAttributeIdsCache $relevantAttributeIdsCache;

    public function __construct(RelevantAttributeIdsCache $relevantAttributeIdsCache)
    {
        $this->relevantAttributeIdsCache = $relevantAttributeIdsCache;
    }

    public function execute(Observer $observer): void
    {
        $this->relevantAttributeIdsCache->clean();
    }
}
