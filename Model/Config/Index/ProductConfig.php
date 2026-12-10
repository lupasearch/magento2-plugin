<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Config\Index;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

use function array_filter;
use function array_map;
use function array_values;
use function explode;

class ProductConfig implements ProductConfigInterface
{
    private const XML_CONFIG_PATH_ENABLE_PRODUCT_CONTENT_HASH_CHECK
        = 'lupasearch/index/product/enable_product_content_hash_check';

    private const XML_CONFIG_PATH_ATTRIBUTE_MAX_PRODUCT_SIZE = 'lupasearch/index/product/attribute_max_product_size';
    private const XML_CONFIG_PATH_INDEX_PRODUCT_ZERO_PRICE = 'lupasearch/index/product/zero_price';
    private const XML_CONFIG_PATH_TRACK_RELEVANT_CHANGES_ONLY = 'lupasearch/index/product/track_relevant_changes_only';
    public const XML_CONFIG_PATH_ADDITIONAL_RELEVANT_ATTRIBUTES
        = 'lupasearch/index/product/additional_relevant_attributes';

    protected ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isHashCheckEnabled(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_CONFIG_PATH_ENABLE_PRODUCT_CONTENT_HASH_CHECK,
            ScopeInterface::SCOPE_STORES,
            $storeId,
        );
    }

    public function getAttributeMaxProductSize(): int
    {
        return (int)$this->scopeConfig->getValue(self::XML_CONFIG_PATH_ATTRIBUTE_MAX_PRODUCT_SIZE);
    }

    public function isZeroPriceEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_CONFIG_PATH_INDEX_PRODUCT_ZERO_PRICE);
    }

    public function isRelevantChangesTrackingEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_CONFIG_PATH_TRACK_RELEVANT_CHANGES_ONLY);
    }

    /**
     * @inheritDoc
     */
    public function getAdditionalRelevantAttributeCodes(): array
    {
        $value = (string)$this->scopeConfig->getValue(self::XML_CONFIG_PATH_ADDITIONAL_RELEVANT_ATTRIBUTES);

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
