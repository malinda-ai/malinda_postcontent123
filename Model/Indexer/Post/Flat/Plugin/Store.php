<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Plugin;

class Store
{

    protected $_postFlatIndexerProcessor;

    /**
     * @param \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Processor $postFlatIndexerProcessor
     */
    public function __construct(\Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Processor $postFlatIndexerProcessor)
    {
        $this->_postFlatIndexerProcessor = $postFlatIndexerProcessor;
    }

    /**
     * Before save handler
     *
     * @param \Magento\Store\Model\ResourceModel\Store $subject
     * @param \Magento\Framework\Model\AbstractModel $object
     *
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeSave(\Magento\Store\Model\ResourceModel\Store $subject, \Magento\Framework\Model\AbstractModel $object)
    {
        if (!$object->getId() || $object->dataHasChangedFor('group_id')) {
            $this->_postFlatIndexerProcessor->markIndexerAsInvalid();
        }
    }
}
