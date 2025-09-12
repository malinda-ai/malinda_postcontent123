<?php

namespace Omnyfy\ContentPosts\Block\Vendor\View;

class PostType extends \Magento\Framework\View\Element\Template
{

    protected $postTypeResource;

    protected $helperData;

    protected $helperPost;

    public function __construct(
        \Omnyfy\ContentPosts\Helper\Data $helperData,
        \Omnyfy\ContentPosts\Helper\Post $helperPost,
        \Magento\Framework\View\Element\Template\Context $context,
        array $data = []
    ) {
        $this->helperData = $helperData;
        $this->helperPost = $helperPost;
        parent::__construct($context, $data);
    }

    public function displayPostTypes(){
        $vendorId = $this->_request->getParam('id');
        return $this->helperData->displayPostTypes($vendorId);
    }

    public function getPostTypeById($typeId) {
        return $this->helperData->getPostTypeById($typeId);
    }

    public function getPostCollection($typeId){
        $vendorId = $this->_request->getParam('id');
        // Add filter vendor_id
        return $this->helperPost->getPostCollectionByTypeId($typeId)->addFieldToFilter('vendor_id', $vendorId);
    }

    public function formatDateTime($dateTime, $format) {
        return $this->helperData->formatDateTime($dateTime, $format);
    }

    public function getPostUrl($postTypeId, $post)
    {
        $url = $this->helperData->getPostUrl($postTypeId, $post);
        return $this->getUrl($url);
    }
}