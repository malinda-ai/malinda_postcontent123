<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab;
use Magento\Backend\Block\Widget\Grid\Container;
use Magento\Backend\Block\Widget\Tab\TabInterface;

class AddVendor extends Container implements TabInterface
{
    /**
     * @var \Magento\Framework\Registry
     */
    private $_coreRegistry;

    /**
     * @var \Magento\Backend\Model\Session
     */
    protected $session;

    public function __construct(
        \Magento\Backend\Model\Session $session,
        \Magento\Framework\Registry $registry,
        \Magento\Backend\Block\Widget\Context $context,
        array $data = []
    )
    {
        parent::__construct($context, $data);
        $this->_coreRegistry = $registry;
        $this->session = $session;
    }

    protected function _construct()
    {
        $this->_controller = 'adminhtml_post_edit_tab_addVendor';
        $this->_blockGroup = 'Omnyfy_ContentPosts';

        parent::_construct();

        $this->removeButton('add');
    }

    public function getTabLabel()
    {
        return __('Related Vendors');
    }

    public function getTabTitle()
    {
        return __('Related Vendors');
    }

    public function canShowTab()
    {
        return $this->isVendorAssignmentEnabled();
    }

    public function isHidden()
    {
        return !$this->isVendorAssignmentEnabled();
    }

    public function isAjaxLoaded()
    {
        return false;
    }

    protected function isVendorAssignmentEnabled()
    {
        $vendorInfo = $this->session->getVendorInfo();
        if (!empty($vendorInfo))
            return false;

        return (bool)$this->_coreRegistry->registry('post_type')->getIsEnableRelatedVendor();
    }
}
