<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Plugin;

class StoreGroup
{
    protected $_postFlatIndexerProcessor;

    public function __construct(\Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Processor $postFlatIndexerProcessor)
    {
        $this->_postFlatIndexerProcessor = $postFlatIndexerProcessor;
    }

    /**
     * Before save handler
     *
     * @param \Magento\Store\Model\ResourceModel\Group $subject
     * @param \Magento\Framework\Model\AbstractModel $object
     *
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeSave(\Magento\Store\Model\ResourceModel\Group $subject, \Magento\Framework\Model\AbstractModel $object)
    {
        if (!$object->getId() || $object->dataHasChangedFor('root_category_id')) {
            $this->_postFlatIndexerProcessor->markIndexerAsInvalid();
        }
    }
}
