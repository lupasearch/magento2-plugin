<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Mview\ChangelogBatchWalker;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsProviderInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;
use Magento\Framework\Mview\View\ChangelogBatchWalker\IdsSelectBuilderInterface;
use Magento\Framework\Mview\View\ChangelogInterface;
use Psr\Log\LoggerInterface;
use Throwable;

use function array_map;
use function sprintf;

class RelevantAttributesIdsSelectBuilder implements IdsSelectBuilderInterface
{
    public const ATTRIBUTE_ID_COLUMN = 'attribute_id';

    private IdsSelectBuilderInterface $idsSelectBuilder;

    private ResourceConnection $resourceConnection;

    private ProductConfigInterface $productConfig;

    private RelevantAttributeIdsProviderInterface $relevantAttributeIdsProvider;

    private LoggerInterface $logger;

    /**
     * @var array<string, true>
     */
    private array $tablesWithAttributeIdColumn = [];

    public function __construct(
        IdsSelectBuilderInterface $idsSelectBuilder,
        ResourceConnection $resourceConnection,
        ProductConfigInterface $productConfig,
        RelevantAttributeIdsProviderInterface $relevantAttributeIdsProvider,
        LoggerInterface $logger
    ) {
        $this->idsSelectBuilder = $idsSelectBuilder;
        $this->resourceConnection = $resourceConnection;
        $this->productConfig = $productConfig;
        $this->relevantAttributeIdsProvider = $relevantAttributeIdsProvider;
        $this->logger = $logger;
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
        $tableName = $changelog->getName();

        try {
            $tableName = $this->resourceConnection->getTableName($changelog->getName());

            if (isset($this->tablesWithAttributeIdColumn[$tableName])) {
                return true;
            }

            if (!$this->resourceConnection->getConnection()->tableColumnExists($tableName, self::ATTRIBUTE_ID_COLUMN)) {
                $this->logger->warning(sprintf(
                    'LupaSearch MView: column %s is missing in %s, relevant changes filtering is skipped. '
                    . 'Run bin/magento setup:upgrade.',
                    self::ATTRIBUTE_ID_COLUMN,
                    $tableName,
                ));

                return false;
            }

            $this->tablesWithAttributeIdColumn[$tableName] = true;

            return true;
        } catch (Throwable $exception) {
            $this->logger->error(
                sprintf(
                    'LupaSearch MView: cannot check column %s in %s, relevant changes filtering is skipped: %s',
                    self::ATTRIBUTE_ID_COLUMN,
                    $tableName,
                    $exception->getMessage(),
                ),
                ['exception' => $exception],
            );

            return false;
        }
    }
}
