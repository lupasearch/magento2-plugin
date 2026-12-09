<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Setup\Patch\Schema;

use LupaSearch\LupaSearchPlugin\Model\Indexer\Price;
use LupaSearch\LupaSearchPlugin\Model\Indexer\Product;
use LupaSearch\LupaSearchPlugin\Model\Mview\ChangelogBatchWalker\RelevantAttributesIdsSelectBuilder;
use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class AddAttributeIdToMviewChangelog implements SchemaPatchInterface
{
    private const CHANGELOG_SUFFIX = '_cl';

    private SchemaSetupInterface $schemaSetup;

    public function __construct(SchemaSetupInterface $schemaSetup)
    {
        $this->schemaSetup = $schemaSetup;
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();
        $column = RelevantAttributesIdsSelectBuilder::ATTRIBUTE_ID_COLUMN;

        foreach ([Product::INDEXER_ID, Price::INDEXER_ID] as $viewId) {
            $tableName = $this->schemaSetup->getTable($viewId . self::CHANGELOG_SUFFIX);

            if (!$connection->isTableExists($tableName) || $connection->tableColumnExists($tableName, $column)) {
                continue;
            }

            $connection->addColumn(
                $tableName,
                $column,
                [
                    'type' => Table::TYPE_TEXT,
                    'length' => 255,
                    'nullable' => true,
                    'default' => null,
                    'comment' => $column,
                ],
            );
        }

        $this->schemaSetup->endSetup();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
