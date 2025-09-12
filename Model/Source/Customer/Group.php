<?php

namespace Omnyfy\ContentPosts\Model\Source\Customer;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;

class Group implements OptionSourceInterface
{
    /**
     * @var CollectionFactory
     */
    private $collectionFactory;

    /**
     * Group constructor.
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        CollectionFactory $collectionFactory
    ) {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        $options = $this->collectionFactory->create()
            ->addFieldToFilter('customer_group_id', ['gt' => 0])
            ->load()
            ->toOptionArray();

        $options[] = [
            'label' => __('Not logged in'),
            'value' => 0,
        ];

        $result = [];
        foreach ($options as $value) {
            $result[$value['value']] = $value['label'];
        }
        return $options;
    }
}
