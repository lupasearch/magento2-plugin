<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Observer;

use LupaSearch\LupaSearchPlugin\Model\Attribute\Product\AttributeAfterSaveInterface;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsCache;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

class AttributeSaveAfter implements ObserverInterface
{
    /**
     * @var AttributeAfterSaveInterface
     */
    private $attributeAfterSave;

    private RelevantAttributeIdsCache $relevantAttributeIdsCache;

    public function __construct(
        AttributeAfterSaveInterface $attributeAfterSave,
        RelevantAttributeIdsCache $relevantAttributeIdsCache
    ) {
        $this->attributeAfterSave = $attributeAfterSave;
        $this->relevantAttributeIdsCache = $relevantAttributeIdsCache;
    }

    public function execute(Observer $observer): void
    {
        $attribute = $observer->getEvent()->getData('data_object');

        if (!$attribute instanceof Attribute) {
            return;
        }

        $this->relevantAttributeIdsCache->clean();
        $this->attributeAfterSave->process($attribute);
    }
}
