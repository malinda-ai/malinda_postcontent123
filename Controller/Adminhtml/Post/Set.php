<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

abstract class Set extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::contentposts_attribute_set';

    protected $_coreRegistry;

    protected $postFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory
    )
    {
        $this->_coreRegistry = $coreRegistry;
        $this->postFactory = $postFactory;
        parent::__construct($context);
    }

    protected function _setTypeId()
    {
        $this->_coreRegistry->register(
            'entityType',
            $this->postFactory->create()->getResource()->getTypeId()
        );
    }
}
