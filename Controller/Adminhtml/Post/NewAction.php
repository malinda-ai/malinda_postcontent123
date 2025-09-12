<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

use Omnyfy\ContentPosts\Model\PostFactory;

class NewAction extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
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
        $vendorInfo = $this->session->getVendorInfo();
        if(!empty($vendorInfo)){
            $post = $this->postTypeFactory->create()->load($typeId);
            return $this->_authorization->isAllowed(Type\Index::ADMIN_RESOURCE . "_" . $typeId) && $post->getData('is_vendor_assignment_enabled');
        }

        return $this->_authorization->isAllowed(Type\Index::ADMIN_RESOURCE . "_" . $typeId);
    }

    public function execute()
    {
        $this->_forward('edit');
    }
}
