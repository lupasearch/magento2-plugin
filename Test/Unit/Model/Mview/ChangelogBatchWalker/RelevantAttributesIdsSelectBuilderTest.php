<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Test\Unit\Model\Mview\ChangelogBatchWalker;

use LupaSearch\LupaSearchPlugin\Model\Config\Index\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Mview\ChangelogBatchWalker\RelevantAttributesIdsSelectBuilder;
use LupaSearch\LupaSearchPlugin\Model\Mview\RelevantAttributeIdsProviderInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Mview\View\ChangelogBatchWalker\IdsSelectBuilderInterface;
use Magento\Framework\Mview\View\ChangelogInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class RelevantAttributesIdsSelectBuilderTest extends TestCase
{
    private RelevantAttributesIdsSelectBuilder $object;

    /**
     * @var IdsSelectBuilderInterface|MockObject
     */
    private $idsSelectBuilder;

    /**
     * @var ResourceConnection|MockObject
     */
    private $resourceConnection;

    /**
     * @var AdapterInterface|MockObject
     */
    private $connection;

    /**
     * @var ProductConfigInterface|MockObject
     */
    private $productConfig;

    /**
     * @var RelevantAttributeIdsProviderInterface|MockObject
     */
    private $relevantAttributeIdsProvider;

    /**
     * @var ChangelogInterface|MockObject
     */
    private $changelog;

    /**
     * @var Select|MockObject
     */
    private $select;

    /**
     * @var LoggerInterface|MockObject
     */
    private $logger;

    public function testReturnsCoreSelectWhenDisabled(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(false);
        $this->relevantAttributeIdsProvider->expects(self::never())->method('getIds');
        $this->select->expects(self::never())->method('where');

        self::assertSame($this->select, $this->object->build($this->changelog));
    }

    public function testReturnsCoreSelectWhenColumnIsMissing(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->connection->method('tableColumnExists')->willReturn(false);
        $this->relevantAttributeIdsProvider->expects(self::never())->method('getIds');
        $this->select->expects(self::never())->method('where');

        self::assertSame($this->select, $this->object->build($this->changelog));
    }

    public function testLogsWarningWhenColumnIsMissing(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->connection->method('tableColumnExists')->willReturn(false);
        $this->logger->expects(self::once())->method('warning')->with(self::stringContains('lupasearch_product_cl'));

        $this->object->build($this->changelog);
    }

    public function testLogsErrorAndSkipsFilterWhenColumnCheckFails(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->connection->method('tableColumnExists')->willThrowException(new RuntimeException('DB is gone'));
        $this->relevantAttributeIdsProvider->expects(self::never())->method('getIds');
        $this->select->expects(self::never())->method('where');
        $this->logger->expects(self::once())->method('error')->with(self::stringContains('DB is gone'));

        self::assertSame($this->select, $this->object->build($this->changelog));
    }

    public function testReturnsCoreSelectWhenNoRelevantAttributes(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->connection->method('tableColumnExists')->willReturn(true);
        $this->relevantAttributeIdsProvider->method('getIds')->willReturn([]);
        $this->select->expects(self::never())->method('where');

        self::assertSame($this->select, $this->object->build($this->changelog));
    }

    public function testAddsAttributeFilterWhenEnabled(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->connection
            ->method('tableColumnExists')
            ->with('lupasearch_product_cl', 'attribute_id')
            ->willReturn(true);
        $this->relevantAttributeIdsProvider->method('getIds')->willReturn([73, 97]);
        $this->connection->method('quoteIdentifier')->willReturnCallback(
            static function (string $identifier): string {
                return '`' . $identifier . '`';
            },
        );
        $this->connection
            ->method('quoteInto')
            ->with('`attribute_id` IN (?)', ['73', '97'])
            ->willReturn("`attribute_id` IN ('73', '97')");

        $this->select
            ->expects(self::once())
            ->method('where')
            ->with("`attribute_id` IS NULL OR `attribute_id` IN ('73', '97')")
            ->willReturnSelf();

        self::assertSame($this->select, $this->object->build($this->changelog));
    }

    public function testColumnCheckIsCachedOncePositive(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->relevantAttributeIdsProvider->method('getIds')->willReturn([73]);
        $this->connection->method('quoteIdentifier')->willReturnArgument(0);
        $this->connection->method('quoteInto')->willReturn('attribute_id IN (73)');
        $this->select->method('where')->willReturnSelf();

        $this->connection
            ->expects(self::once())
            ->method('tableColumnExists')
            ->willReturn(true);

        $this->object->build($this->changelog);
        $this->object->build($this->changelog);
    }

    public function testMissingColumnIsCheckedAgain(): void
    {
        $this->productConfig->method('isRelevantChangesTrackingEnabled')->willReturn(true);
        $this->select->expects(self::never())->method('where');

        $this->connection
            ->expects(self::exactly(2))
            ->method('tableColumnExists')
            ->willReturn(false);

        $this->object->build($this->changelog);
        $this->object->build($this->changelog);
    }

    protected function setUp(): void
    {
        $this->idsSelectBuilder = $this->createMock(IdsSelectBuilderInterface::class);
        $this->resourceConnection = $this->createMock(ResourceConnection::class);
        $this->connection = $this->createMock(AdapterInterface::class);
        $this->productConfig = $this->createMock(ProductConfigInterface::class);
        $this->relevantAttributeIdsProvider = $this->createMock(RelevantAttributeIdsProviderInterface::class);
        $this->changelog = $this->createMock(ChangelogInterface::class);
        $this->select = $this->createMock(Select::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->changelog->method('getName')->willReturn('lupasearch_product_cl');
        $this->idsSelectBuilder->method('build')->with($this->changelog)->willReturn($this->select);
        $this->resourceConnection->method('getConnection')->willReturn($this->connection);
        $this->resourceConnection->method('getTableName')->willReturnArgument(0);

        $this->object = new RelevantAttributesIdsSelectBuilder(
            $this->idsSelectBuilder,
            $this->resourceConnection,
            $this->productConfig,
            $this->relevantAttributeIdsProvider,
            $this->logger,
        );
    }
}
