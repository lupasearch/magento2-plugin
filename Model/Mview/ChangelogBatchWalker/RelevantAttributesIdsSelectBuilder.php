<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Mview\ChangelogBatchWalker;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsProviderInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\Mview\View\ChangelogBatchWalker\IdsSelectBuilder;
use Magento\Framework\Mview\View\ChangelogBatchWalker\IdsSelectBuilderInterface;
use Magento\Framework\Mview\View\ChangelogInterface;
use Throwable;

use function array_map;
use function sprintf;

class RelevantAttributesIdsSelectBuilder implements IdsSelectBuilderInterface
{
    public const ATTRIBUTE_ID_COLUMN = 'attribute_id';

    private IdsSelectBuilder $idsSelectBuilder;

    private ResourceConnection $resourceConnection;

    private ProductConfigInterface $productConfig;

    private RelevantAttributeIdsProviderInterface $relevantAttributeIdsProvider;

    /**
     * @var array<string, true>
     */
    private array $tablesWithAttributeIdColumn = [];

    public function __construct(
        IdsSelectBuilder $idsSelectBuilder,
        ResourceConnection $resourceConnection,
        ProductConfigInterface $productConfig,
        RelevantAttributeIdsProviderInterface $relevantAttributeIdsProvider
    ) {
        $this->idsSelectBuilder = $idsSelectBuilder;
        $this->resourceConnection = $resourceConnection;
        $this->productConfig = $productConfig;
        $this->relevantAttributeIdsProvider = $relevantAttributeIdsProvider;
    }

    public function build(ChangelogInterface $changelog): Select
    {
        $select = $this->idsSelectBuilder->build($changelog);

        if (!$this->productConfig->isRelevantChangesTrackingEnabled() || !$this->hasAttributeIdColumn($changelog)) {
            return $select;
        }

        $attributeIds = $this->relevantAttributeIdsProvider->getIds();

        if (!$attributeIds) {
            return $select;
        }

        $connection = $this->resourceConnection->getConnection();
        $column = $connection->quoteIdentifier(self::ATTRIBUTE_ID_COLUMN);

        // attribute_id is stored as text in the changelog (Mview DefaultProcessor), so compare as strings
        $select->where(
            sprintf('%1$s IS NULL OR %2$s', $column, $connection->quoteInto($column . ' IN (?)', array_map(
                'strval',
                $attributeIds,
            ))),
        );

        return $select;
    }

    private function hasAttributeIdColumn(ChangelogInterface $changelog): bool
    {
        try {
            $tableName = $this->resourceConnection->getTableName($changelog->getName());

            if (isset($this->tablesWithAttributeIdColumn[$tableName])) {
                return true;
            }

            if (!$this->resourceConnection->getConnection()->tableColumnExists($tableName, self::ATTRIBUTE_ID_COLUMN)) {
                return false;
            }

            $this->tablesWithAttributeIdColumn[$tableName] = true;

            return true;
        } catch (Throwable $exception) {
            return false;
        }
    }
}
