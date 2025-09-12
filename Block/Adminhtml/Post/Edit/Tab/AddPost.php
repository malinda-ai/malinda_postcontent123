<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab;
use Magento\Backend\Block\Widget\Grid\Container;
use Magento\Backend\Block\Widget\Tab\TabInterface;

class AddPost extends Container implements TabInterface
{
    /**
     * @var \Magento\Framework\Registry
     */
    private $_coreRegistry;

    public function __construct(
        \Magento\Framework\Registry $registry,
        \Magento\Backend\Block\Widget\Context $context,
        array $data = []
    )
    {
        parent::__construct($context, $data);
        $this->_coreRegistry = $registry;
    }

    protected function _construct()
    {
        $this->_controller = 'adminhtml_post_edit_tab_addPost';
        $this->_blockGroup = 'Omnyfy_ContentPosts';

        parent::_construct();

        $this->removeButton('add');
    }

    public function getTabLabel()
    {
        return __('Related Posts');
    }

    public function getTabTitle()
    {
        return __('Related Posts');
    }

    public function canShowTab()
    {
        return $this->isRelatedPostEnable();
    }

    public function isHidden()
    {
        return !$this->isRelatedPostEnable();
    }

    public function isAjaxLoaded()
    {
        return false;
    }

    protected function isRelatedPostEnable()
    {
        return (bool)$this->_coreRegistry->registry('post_type')->getIsRelatedPostEnable();
    }
}
