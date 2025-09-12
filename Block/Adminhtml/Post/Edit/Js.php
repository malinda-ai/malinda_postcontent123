<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit;

use Magenest\MapList\Helper\Location;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

class Js extends \Magento\Backend\Block\Template
{
    protected $_coreRegistry;
    /**
     * @var Location
     */
    private $locationHlp;

    public function __construct(
        Context $context,
        Registry $coreRegistry,
        array $data = array()
    ) {
        $this->_coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    public function getSelectedProducts()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedProductId();
        $productIds = $postModel->getData('product_id');
        if ($productIds) {
            return $productIds;
        }
        return [];
    }

    public function getSelectedVendors()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedVendorId();
        $vendorIds = $postModel->getData('related_vendor_id');
        if ($vendorIds) {
            return $vendorIds;
        }
        return [];
    }

    public function getAddressIsValid() {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return 1;
        }
        $addressIsValid = $postModel->getData('address_is_valid');
        return $addressIsValid;
    }
}
