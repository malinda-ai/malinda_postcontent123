<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class AttributeSet implements \Magento\Framework\Option\ArrayInterface
{
    public function __construct(
        \Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\CollectionFactory $attributeSetCollectionFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post $postResource
    ) {
        $this->attributeSetCollectionFactory = $attributeSetCollectionFactory;
        $this->postTypeId = $postResource->getTypeId();
    }

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        $collection = $this->attributeSetCollectionFactory->create();
        $collection->setEntityTypeFilter($this->postTypeId)
            ->addFieldToSelect('attribute_set_id')
            ->addFieldToSelect('attribute_set_name')
            ->setOrder(
                'attribute_set_name',
                \Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection::SORT_ORDER_ASC
            );
        $result = [];
        if(!empty($collection->getData())) {
            foreach ($collection->getData() as $value) {
                $result[] = ['value' => $value['attribute_set_id'], 'label' => $value['attribute_set_name']];
            }
        }

        return $result;
    }
}
