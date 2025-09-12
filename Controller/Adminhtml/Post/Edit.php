<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

class Edit extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    protected $resourceKey = 'Omnyfy_ContentPosts::post';

    protected $adminTitle = 'Post';

    protected $postFactory;

    private $postTypeFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory
    )
    {
        $this->postFactory = $postFactory;
        $this->postTypeFactory = $postTypeFactory;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }

    public function execute()
    {
        $id = $this->getRequest()->getParam('id');
        $model = $this->postFactory->create();
        $_title = $typeId = '';

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addError(__('This Post no longer exists.'));
                $this->_redirect('adminhtml');
                return;
            }

            // Check assigned vendor
            $vendorData = $this->_session->getVendorInfo();
            if (!empty($vendorData) && isset($vendorData['vendor_id']) && ($vendorData['vendor_id'] != $model->getData('vendor_id'))) {
                $this->messageManager->addError(__('This Post no longer exists.'));
                $this->_redirect('adminhtml');
                return;
            }
            $_title = __("Edit Post " . $model->getTitle());
        }
        else{
            $_title = __('New Post');
            $typeId = $this->getRequest()->getParam('type_id');
        }
        // set entered data if was error when we do save
        $data = $this->_session->getPageData(true);
        if (!empty($data['post'])) {
            $model->addData($data['post']);
        }

        $this->_coreRegistry->register('current_omnyfy_contentposts_post', $model);
        $postType = $this->postTypeFactory->create();
        if ($typeId) {
            $postType->load($typeId);
        } else {
            $postType->load($model->getTypeId());
        }

        $this->_coreRegistry->register('post_type', $postType);
        $this->_initAction();
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set($_title);

        $this->_view->getLayout()->getBlock('omnyfy_contentposts_post_edit');
        $this->_view->renderLayout();

    }
}
