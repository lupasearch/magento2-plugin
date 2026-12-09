<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Mview;

use LupaSearch\LupaSearchPlugin\Model\Config\Queries\ProductConfigInterface;
use LupaSearch\LupaSearchPlugin\Model\Provider\Attributes\ContainsProductCodeAttributeMapInterface;
use LupaSearch\LupaSearchPlugin\Model\Provider\Attributes\SystemAttributeMapInterface;
use LupaSearch\LupaSearchPlugin\Model\ResourceModel\Product\RelevantAttributeIds;

use function array_filter;
use function array_merge;
use function array_unique;
use function array_values;

class RelevantAttributeIdsProvider implements RelevantAttributeIdsProviderInterface
{
    private RelevantAttributeIds $relevantAttributeIds;

    private ProductConfigInterface $queriesProductConfig;

    private SystemAttributeMapInterface $systemAttributeMap;

    private ContainsProductCodeAttributeMapInterface $containsProductCodeAttributeMap;

    /**
     * @var string[]
     */
    private array $attributeCodes;

    private bool $includeFlaggedAttributes;

    /**
     * @var string[]
     */
    private array $flaggedBackendTypes;

    private bool $includeBoostAttributes;

    private bool $includeSystemAttributes;

    /**
     * @param string[] $attributeCodes
     * @param string[] $flaggedBackendTypes
     */
    public function __construct(
        RelevantAttributeIds $relevantAttributeIds,
        ProductConfigInterface $queriesProductConfig,
        SystemAttributeMapInterface $systemAttributeMap,
        ContainsProductCodeAttributeMapInterface $containsProductCodeAttributeMap,
        array $attributeCodes = [],
        bool $includeFlaggedAttributes = true,
        array $flaggedBackendTypes = [],
        bool $includeBoostAttributes = true,
        bool $includeSystemAttributes = true
    ) {
        $this->relevantAttributeIds = $relevantAttributeIds;
        $this->queriesProductConfig = $queriesProductConfig;
        $this->systemAttributeMap = $systemAttributeMap;
        $this->containsProductCodeAttributeMap = $containsProductCodeAttributeMap;
        $this->attributeCodes = array_values(array_filter($attributeCodes));
        $this->includeFlaggedAttributes = $includeFlaggedAttributes;
        $this->flaggedBackendTypes = array_values(array_filter($flaggedBackendTypes));
        $this->includeBoostAttributes = $includeBoostAttributes;
        $this->includeSystemAttributes = $includeSystemAttributes;
    }

    /**
     * @inheritDoc
     */
    public function getIds(): array
    {
        return array_values(array_unique($this->relevantAttributeIds->fetchIds(
            $this->getAttributeCodes(),
            $this->includeFlaggedAttributes,
            $this->flaggedBackendTypes,
        )));
    }

    /**
     * @return string[]
     */
    private function getAttributeCodes(): array
    {
        $codes = $this->attributeCodes;

        if ($this->includeBoostAttributes) {
            $codes = array_merge($codes, $this->queriesProductConfig->getBoostFields());
        }

        if ($this->includeSystemAttributes) {
            $codes = array_merge(
                $codes,
                array_values($this->systemAttributeMap->getList()),
                array_values($this->containsProductCodeAttributeMap->getList()),
            );
        }

        return array_values(array_unique(array_filter($codes)));
    }
}
