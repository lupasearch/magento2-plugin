<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Attribute\Product\AfterSave;

use LupaSearch\LupaSearchPlugin\Model\Attribute\Product\AttributeAfterSaveAbstract;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;

class RelevantAttribute extends AttributeAfterSaveAbstract
{
    private const RELEVANT_FLAGS = [
        Attribute::IS_SEARCHABLE,
        Attribute::IS_VISIBLE_IN_ADVANCED_SEARCH,
        Attribute::IS_FILTERABLE,
        Attribute::IS_FILTERABLE_IN_SEARCH,
        'used_for_sort_by',
    ];

    public function process(Attribute $attribute): void
    {
        if (!$this->isRelevantChangesTrackingEnabled()) {
            return;
        }

        if (
            $this->isRelevant($attribute->getOrigData()) ||
            !$this->isRelevant($attribute->getData()) ||
            $this->isReindexedByFilterableHandler($attribute) ||
            $this->isReindexedBySearchableHandler($attribute)
        ) {
            return;
        }

        $this->reindex($attribute);
    }

    private function isReindexedByFilterableHandler(Attribute $attribute): bool
    {
        $changed = (int)$attribute->getOrigData(Attribute::IS_FILTERABLE) !== (int)$attribute->getIsFilterable()
            || (int)$attribute->getOrigData(Attribute::IS_FILTERABLE_IN_SEARCH)
                !== (int)$attribute->getIsFilterableInSearch();

        return $changed && ($attribute->getIsFilterable() || $attribute->getIsFilterableInSearch());
    }

    private function isReindexedBySearchableHandler(Attribute $attribute): bool
    {
        $changed = (int)$attribute->getOrigData(Attribute::IS_SEARCHABLE) !== (int)$attribute->getIsSearchable()
            || (int)$attribute->getOrigData('search_weight') !== (int)$attribute->getSearchWeight();

        return $changed
            && 1 === (int)$attribute->getIsSearchable()
            && 0 === (int)$attribute->getOrigData('search_weight');
    }

    /**
     * @param mixed[]|null $data
     */
    private function isRelevant(?array $data): bool
    {
        foreach (self::RELEVANT_FLAGS as $flag) {
            if ((int)($data[$flag] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }
}
