<?php
namespace Omnyfy\ContentPosts\Controller\Post;

use Omnyfy\ContentPosts\Model\Config\Source\PostStatus;
use Omnyfy\ContentPosts\Model\Post;
use Omnyfy\ContentPosts\Model\PostFactory;
use Omnyfy\ContentPosts\Model\PostTypeFactory;

class Index extends \Magento\Framework\App\Action\Action
{
    protected $_pageFactory;
    /**
     * @var PostFactory
     */
    private $postFactory;

    protected $postTypeFactory;

    protected $resultForwardFactory;

    protected $helperData;

    /**
     * Index constructor.
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Framework\View\Result\PageFactory $pageFactory
     * @param PostTypeFactory $postTypeFactory
     * @param \Magento\Framework\Controller\Result\ForwardFactory $resultForwardFactory
     * @param PostFactory $postFactory
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Helper\Data $helperData,
        \Magento\Framework\Controller\Result\ForwardFactory $resultForwardFactory,
        PostFactory $postFactory
    ){
        $this->_pageFactory = $pageFactory;
        $this->postFactory = $postFactory;
        $this->helperData = $helperData;
        $this->postTypeFactory = $postTypeFactory;
        $this->resultForwardFactory = $resultForwardFactory;
        parent::__construct($context);
    }

    public function execute()
    {
        $postId = $this->getRequest()->getParam('post_id');
        $post = $this->postFactory->create()->load($postId);
        $typeId = $post->getData('type_id');
        $postType = $this->postTypeFactory->create()->load($typeId);
        $isVisiableCustomerGroup = $this->helperData->isVisiableCustomerGroupInPostType($typeId);
        if($post->getId()
            && $post->getData('is_enable')
            && $post->getData('post_status') == PostStatus::PUBLISHED
            && $this->checkClosingDate($post)
            && $postType->getStatus()
            && $isVisiableCustomerGroup
        ){
            return $this->_pageFactory->create();
        }else {
            $resultForward = $this->resultForwardFactory->create();
            return $resultForward->forward('noroute');
        }
    }

    public function checkClosingDate($post) {
        $now = new \DateTime();
        $closing_date = $post->getData('closing_date');
        if(!$closing_date || ($closing_date >= $now->format('Y-m-d'))) {
            return true;
        }
        return false;
    }
}
