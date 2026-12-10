<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Mview;

use Magento\Eav\Model\Cache\Type as EavCache;
use Magento\Framework\App\Cache\Type\Config as ConfigCache;
use Magento\Framework\App\CacheInterface;

use function array_filter;
use function array_map;
use function explode;
use function implode;

class RelevantAttributeIdsCache
{
    public const CACHE_TAG = 'LUPASEARCH_MVIEW_RELEVANT_ATTRIBUTES';

    private const LIFETIME = 3600;

    private const KEY_PREFIX = 'lupasearch_mview_relevant_attribute_ids_';

    private CacheInterface $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    /**
     * @return int[]|null null when not cached
     */
    public function load(string $key): ?array
    {
        $value = $this->cache->load(self::KEY_PREFIX . $key);

        if (!$value) {
            return null;
        }

        return array_map('intval', array_filter(explode(',', $value)));
    }

    /**
     * @param int[] $ids
     */
    public function save(string $key, array $ids): void
    {
        if (!$ids) {
            return;
        }

        $this->cache->save(
            implode(',', $ids),
            self::KEY_PREFIX . $key,
            [self::CACHE_TAG, EavCache::CACHE_TAG, ConfigCache::CACHE_TAG],
            self::LIFETIME,
        );
    }

    public function clean(): void
    {
        $this->cache->clean([self::CACHE_TAG]);
    }
}
