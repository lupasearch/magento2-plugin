<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\ResourceModel\Product;

use Magento\Catalog\Model\Product;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

use function array_map;
use function array_unique;
use function array_values;
use function implode;
use function sprintf;

class RelevantAttributeIds extends AbstractDb
{
    private const MAIN_TABLE_ALIAS = 'main_table';
    private const ADDITIONAL_TABLE_ALIAS = 'additional_table';
    private const ENTITY_TYPE_TABLE_ALIAS = 'entity_type';

    /**
     * Returns product attribute IDs which are exported to LupaSearch:
     * attributes flagged as searchable/filterable/sortable (optionally limited by backend type)
     * and attributes explicitly listed by code.
     *
     * @param string[] $attributeCodes
     * @param string[] $flaggedBackendTypes limit flagged attributes to these backend types (empty = all)
     * @return int[]
     */
    public function fetchIds(array $attributeCodes, bool $includeFlagged, array $flaggedBackendTypes = []): array
    {
        $connection = $this->getConnection();
        $conditions = [];

        if ($attributeCodes) {
            $conditions[] = $connection->quoteInto(
                self::MAIN_TABLE_ALIAS . '.attribute_code IN (?)',
                array_values(array_unique($attributeCodes)),
            );
        }

        if ($includeFlagged) {
            $conditions[] = $this->getFlaggedCondition($flaggedBackendTypes);
        }

        if (!$conditions) {
            return [];
        }

        $select = $connection->select();
        $select->from([self::MAIN_TABLE_ALIAS => $this->getMainTable()], ['attribute_id']);
        $select->join(
            [self::ENTITY_TYPE_TABLE_ALIAS => $this->getTable('eav_entity_type')],
            sprintf(
                '%s.entity_type_id = %s.entity_type_id',
                self::ENTITY_TYPE_TABLE_ALIAS,
                self::MAIN_TABLE_ALIAS,
            ),
            [],
        );
        $select->joinLeft(
            [self::ADDITIONAL_TABLE_ALIAS => $this->getTable('catalog_eav_attribute')],
            sprintf('%s.attribute_id = %s.attribute_id', self::ADDITIONAL_TABLE_ALIAS, self::MAIN_TABLE_ALIAS),
            [],
        );
        $select->where(self::ENTITY_TYPE_TABLE_ALIAS . '.entity_type_code = ?', Product::ENTITY);
        $select->where(sprintf('(%s)', implode(' OR ', $conditions)));

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * @phpcs:disable PSR2.Methods.MethodDeclaration.Underscore
     */
    protected function _construct(): void
    {
        $this->_init('eav_attribute', 'attribute_id');
    }

    /**
     * @param string[] $backendTypes
     */
    private function getFlaggedCondition(array $backendTypes): string
    {
        $flagged = sprintf(
            '%1$s.is_searchable = 1 OR %1$s.is_visible_in_advanced_search = 1 OR %1$s.is_filterable > 0'
            . ' OR %1$s.is_filterable_in_search = 1 OR %1$s.used_for_sort_by = 1',
            self::ADDITIONAL_TABLE_ALIAS,
        );

        if (!$backendTypes) {
            return sprintf('(%s)', $flagged);
        }

        return sprintf(
            '((%s) AND %s)',
            $flagged,
            $this->getConnection()->quoteInto(self::MAIN_TABLE_ALIAS . '.backend_type IN (?)', $backendTypes),
        );
    }
}
