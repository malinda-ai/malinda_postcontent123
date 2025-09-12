<?php


namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

use Omnyfy\ContentPosts\Model\Post;
use Omnyfy\ContentPosts\Model\PostFactory;

class Index extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    /**
     * @var \Magento\Backend\Model\Session
     */
    private $session;
    /**
     * @var PostFactory
     */
    private $postTypeFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Backend\Model\Session $session,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory
    ) {
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
        $this->session = $session;
        $this->postTypeFactory = $postTypeFactory;
    }

    protected $resourceKey = 'Omnyfy_ContentPosts::post';

    protected $adminTitle = 'Manage Post';

    protected function _isAllowed()
    {
        $typeId = $this->getRequest()->getParam('type_id');
        $postType = $this->postTypeFactory->create()->load($typeId);
        if (!$postType->getId()) {
            $this->messageManager->addErrorMessage('Post Type does not exists.');
            $this->_redirect('adminhtml');
            return;
        }
        $vendorInfo = $this->session->getVendorInfo();
        if(!empty($vendorInfo)){
            return $this->_authorization->isAllowed(Type\Index::ADMIN_RESOURCE . "_" . $typeId) && $postType->getData('is_vendor_assignment_enabled');
        }

        return $this->_authorization->isAllowed(Type\Index::ADMIN_RESOURCE . "_" . $typeId);
    }

    public function execute()
    {
        $typeId = $this->getRequest()->getParam('type_id');
        if(!$typeId) {
            $this->_redirect('adminhtml');
        }
        $postType = $this->postTypeFactory->create()->load($typeId);
        $typeName = $postType->getTypeName();
        $this->_coreRegistry->register('type_id', $typeId);
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__($typeName));
        $resultPage->addBreadcrumb(__($typeName), __($typeName));
        return $resultPage;
    }
}
