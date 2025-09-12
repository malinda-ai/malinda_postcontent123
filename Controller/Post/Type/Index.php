<?php
namespace Omnyfy\ContentPosts\Controller\Post\Type;

use Omnyfy\ContentPosts\Model\PostTypeFactory;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;

    protected $postTypeFactory;

    protected $resultForwardFactory;

    protected $helperData;

    public function __construct(
        \Magento\Framework\Controller\Result\ForwardFactory $resultForwardFactory,
        PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Helper\Data $helperData,
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory
    ){
        $this->resultForwardFactory = $resultForwardFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->helperData = $helperData;
        $this->_pageFactory = $pageFactory;
        return parent::__construct($context);
    }

    public function execute()
    {
        $typeId = $this->_request->getParam('type_id');
        $postType = $this->postTypeFactory->create()->load($typeId);
        $status = $postType->getStatus();
        $isVisiableCustomerGroup = $this->helperData->isVisiableCustomerGroupInPostType($typeId);
        if(!$status || !$isVisiableCustomerGroup) {
            $resultForward = $this->resultForwardFactory->create();
            return $resultForward->forward('noroute');
        }
        return $this->_pageFactory->create();
    }
}
