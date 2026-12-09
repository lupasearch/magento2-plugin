<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Mview;

interface RelevantAttributeIdsProviderInterface
{
    /**
     * Product attribute IDs whose value changes must trigger reindex.
     *
     * @return int[]
     */
    public function getIds(): array;
}
