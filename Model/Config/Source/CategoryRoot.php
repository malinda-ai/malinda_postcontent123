<?php

namespace Omnyfy\ContentPosts\Model\Config\Source;

class CategoryRoot implements \Magento\Framework\Option\ArrayInterface {

    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory
     */
    protected $_categoryCollectionFactory;

    /**
     * @var array
     */
    protected $_options;

    /**
     * Initialize dependencies.
     *
     * @param \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory $authorCollectionFactory
     * @param void
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory $categoryCollectionFactory
    ) {
        $this->_categoryCollectionFactory = $categoryCollectionFactory;
    }

    /**
     * Options getter
     *
     * @return array
     */
    public function toOptionArray() {
        /** @var \Omnyfy\ContentPosts\Model\Resource\Category\Collection $collection */
        $collection = $this->_categoryCollectionFactory->create();
        $collection->addFieldToFilter('path', ['eq' => ''])

        ->addFieldToSelect('category_id', 'value')
            ->addFieldToSelect('title', 'label')
            ->setOrder(
                'title',
                \Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection::SORT_ORDER_ASC
            );

        $collectionData = $collection->getData() ?? [];

        return $collectionData;
    }
}
