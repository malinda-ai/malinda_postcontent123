<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

use Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction;

class Edit extends AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $adminTitle = 'Post Type';

    protected $_postTypeFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory
    )
    {
        $this->_postTypeFactory = $postTypeFactory;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }

    public function execute()
    {
        $id = $this->getRequest()->getParam('id');
        $model = $this->_postTypeFactory->create();

        if ($id) {
            $model->load($id);
            if (!$model->getId()) {
                $this->messageManager->addErrorMessage('Post Type not exists.');
                $this->_redirect('omnyfy_contentposts/*');
                return;
            }
        }

        $data = $this->_session->getPageData(true);
        if (!empty($data)) {
            $model->addData($data);
        }

        $this->_coreRegistry->register('current_omnyfy_contentposts_type', $model);

        $resultPage = $this->resultPageFactory->create();

        $resultPage->setActiveMenu('Omnyfy_ContentPosts::post_type');
        $resultPage->getConfig()->getTitle()->prepend(__('Post Type'));
        if ($id) {
            $resultPage->getConfig()->getTitle()->prepend($model->getTypeName());
        }
        else{
            $resultPage->getConfig()->getTitle()->prepend(__('New Post Type'));
        }

        $resultPage->getLayout()->getBlock('omnyfy_post_post_type_edit');

        return $resultPage;
    }
}
