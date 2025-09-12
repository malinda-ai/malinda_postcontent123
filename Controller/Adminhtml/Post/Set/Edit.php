<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set;

class Edit extends \Omnyfy\ContentPosts\Controller\Adminhtml\Post\Set
{
    /**
     * @var \Magento\Framework\View\Result\PageFactory
     */
    protected $resultPageFactory;
    /**
     * @var \Magento\Eav\Model\Entity\Attribute\SetFactory
     */
    private $setFactory;

    /**
     * @param \Omnyfy\ContentPosts\Model\ReSource\Post $postResource
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\Registry $coreRegistry
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Eav\Model\Entity\Attribute\SetFactory $setFactory
    ) {
        parent::__construct($context, $coreRegistry, $postFactory);
        $this->resultPageFactory = $resultPageFactory;
        $this->setFactory = $setFactory;
    }

    public function execute()
    {
        $this->_setTypeId();
        $attributeSet = $this->setFactory->create()
            ->load($this->getRequest()->getParam('id'));

        if (!$attributeSet->getId()) {
            return $this->resultRedirectFactory->create()->setPath('omnyfy_contentposts/*/index');
        }

        $this->_coreRegistry->register('current_attribute_set', $attributeSet);

        /** @var \Magento\Backend\Model\View\Result\Page $resultPage */
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Omnyfy_ContentPosts::contentposts_attribute_set');
        $resultPage->getConfig()->getTitle()->prepend(__('Post Sets'));
        $resultPage->getConfig()->getTitle()->prepend(
            $attributeSet->getId() ? $attributeSet->getAttributeSetName() : __('New Set')
        );
        $resultPage->addBreadcrumb(__('Marketplace'), __('Marketplace'));
        $resultPage->addBreadcrumb(__('Manage Post Sets'), __('Manage Post Sets'));
        return $resultPage;
    }
}
