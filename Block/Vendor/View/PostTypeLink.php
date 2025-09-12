<?php

namespace Omnyfy\ContentPosts\Block\Vendor\View;

class PostTypeLink extends \Omnyfy\Core\Block\Element\Html\Link\PageSectionLink
{

    protected $postTypeResource;

    protected $urlInterface;

    protected $helperData;

    protected $helperPost;

    public function __construct(
        \Omnyfy\ContentPosts\Helper\Post $helperPost,
        \Omnyfy\ContentPosts\Helper\Data $helperData,
        \Magento\Framework\UrlInterface $urlInterface,
        \Magento\Framework\View\Element\Template\Context $context,
        array $data = []
    ) {
        $this->helperPost = $helperPost;
        $this->helperData = $helperData;
        $this->urlInterface = $urlInterface;
        parent::__construct($context, $data);
    }

    public function displayPostTypes(){
        $vendorId = $this->_request->getParam('id');
        return $this->helperData->displayPostTypes($vendorId);
    }

    /**
     * Render block HTML
     *
     * @return string
     */
    protected function _toHtml()
    {
        if (false != $this->getTemplate()) {
            return parent::_toHtml();
        }

        if ($this->displayPostTypes()) {
            $html = '';
            foreach ($this->displayPostTypes() as $postType) {
                if ($this->getPostCollection((int)$postType['type_id'])->getSize() > 0) {
                    $href = $this->urlInterface->getCurrentUrl() . '#' . $postType['page_url'];
                    $html .= '<li><a href ="' . $href . '" >' . $postType['type_name'] . '</a></li>';
                }
            }
            return $html;
        } else {
            return '';
        }
    }

    public function getPostCollection($typeId){
        $vendorId = $this->_request->getParam('id');
        // Add filter vendor_id
        return $this->helperPost->getPostCollectionByTypeId($typeId)->addFieldToFilter('vendor_id', $vendorId);
    }
}