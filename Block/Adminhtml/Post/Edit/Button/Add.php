<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Button;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Omnyfy\Core\Block\Adminhtml\Button;

class Add extends Button implements ButtonProviderInterface
{
    protected $request;

    public function __construct(
        \Magento\Backend\Block\Widget\Context $context,
        \Magento\Framework\Registry           $registry
    )
    {
        parent::__construct($context, $registry);
        $this->request = $context->getRequest();
    }

    public function getButtonData()
    {
        return [
            'label' => __('Add New Post'),
            'on_click' => sprintf("location.href = '%s';", $this->getUrl('omnyfy_contentposts/post/new/', ['type_id' => $this->request->getParam('type_id')])),
            'class' => 'add primary',
            'sort_order' => 10
        ];
    }
}
