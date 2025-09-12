<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set;

class Index extends \Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set
{
    protected $resultPageFactory;

    public function __construct(
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory
    )
    {
        parent::__construct($context, $coreRegistry, $postFactory);
        $this->resultPageFactory = $resultPageFactory;
    }

    public function execute()
    {
        $this->_setTypeId();

        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Omnyfy_ContentPosts::contentposts_attribute_set');
        $resultPage->getConfig()->getTitle()->prepend(__('Post Type Attribute Sets'));
        $resultPage->addBreadcrumb(__('Post'), __('Post'));
        $resultPage->addBreadcrumb(__('Manage Attribute Sets'), __('Attribute Sets'));
        return $resultPage;
    }
}

