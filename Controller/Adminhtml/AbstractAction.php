<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml;

abstract class AbstractAction extends \Magento\Backend\App\Action
{
    /**
     * Authorization level of a basic admin session
     *
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $_coreRegistry;

    protected $resultForwardFactory;

    protected $resultPageFactory;

    protected $authSession;

    protected $_logger;

    protected $resourceKey;

    protected $adminTitle;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger
    )
    {
        $this->_coreRegistry = $coreRegistry;
        $this->resultForwardFactory = $resultForwardFactory;
        $this->resultPageFactory = $resultPageFactory;
        $this->authSession = $authSession;
        $this->_logger = $logger;
        parent::__construct($context);
    }

    protected function _initAction()
    {
        $this->_view->loadLayout();
        $this->_addBreadcrumb(__($this->adminTitle), __($this->adminTitle));
        return $this;
    }
}
