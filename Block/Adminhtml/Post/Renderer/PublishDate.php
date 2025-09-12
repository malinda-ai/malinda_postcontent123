<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Renderer;

use Magento\Framework\DataObject;
class PublishDate extends \Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer
{
    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     */
    protected $postDataHelper;
    
    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     * @var \Magento\Backend\Block\Context
     * @var array
     */
    public function __construct(
        \Omnyfy\ContentPosts\Helper\Data $postDataHelper,
        \Magento\Backend\Block\Context $context,
        array $data = []
    )
    {
        $this->postDataHelper = $postDataHelper;
        parent::__construct($context, $data);
    }
    public function render(DataObject $row)
    {
        $pub = $row->getData('publish_date');
        if ($pub) {
            return $this->postDataHelper->formatDateTime($pub, 'j F Y g:ia');
        }
    }
}