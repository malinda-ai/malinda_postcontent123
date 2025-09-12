<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Button;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Omnyfy\ContentPosts\Model\PostFactory;
use Omnyfy\Core\Block\Adminhtml\Button;

class Back extends Button implements ButtonProviderInterface
{
    /**
     * @var \Magento\Framework\App\RequestInterface
     */
    private $request;
    /**
     * @var PostFactory
     */
    private $postFactory;

    public function __construct(
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\Backend\Block\Widget\Context $context,
        \Magento\Framework\Registry $registry
    ){
        $this->postFactory = $postFactory;
        $this->request = $context->getRequest();
        parent::__construct($context, $registry);
    }

    public function getButtonData()
    {
        // id for edit page, type_id for new page
        $postId = $this->request->getParam('id');
        $typeId = $this->request->getParam('type_id');
        if (!$typeId) {
            $post = $this->postFactory->create()->load($postId);
            $typeId = $post->getData('type_id');
        }
        return [
            'label' => __('Back'),
            'on_click' => sprintf("location.href = '%s';", $this->getUrl('*/post/index/type_id/'. $typeId)),
            'class' => 'back',
            'sort_order' => 10
        ];
    }
}
