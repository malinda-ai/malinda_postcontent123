<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post;

class Attribute extends \Magento\Backend\Block\Widget\Grid\Container
{
    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_controller = 'adminhtml_post_attribute';
        $this->_blockGroup = 'Omnyfy_ContentPosts';
        $this->_headerText = __('Post Type Attributes');
        $this->_addButtonLabel = __('Add New Attribute');
        parent::_construct();
    }
}
