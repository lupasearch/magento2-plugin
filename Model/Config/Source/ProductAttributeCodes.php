<?php

declare(strict_types=1);

namespace LupaSearch\LupaSearchPlugin\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

use function sprintf;

class ProductAttributeCodes implements OptionSourceInterface
{
    private CollectionFactory $collectionFactory;

    /**
     * @var array<array{label: string, value: string}>|null
     */
    private ?array $options = null;

    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        if (null !== $this->options) {
            return $this->options;
        }

        $collection = $this->collectionFactory->create();
        $collection->setOrder('frontend_label', 'ASC');
        $this->options = [];

        foreach ($collection as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            $label = (string)($attribute->getDefaultFrontendLabel() ?: $code);
            $this->options[] = ['value' => $code, 'label' => sprintf('%s (%s)', $label, $code)];
        }

        return $this->options;
    }
}
