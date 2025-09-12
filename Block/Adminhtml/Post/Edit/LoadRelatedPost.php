<?php

namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit;

use Magenest\MapList\Helper\Location;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

class LoadRelatedPost extends \Magento\Backend\Block\Template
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

    public function getSelectedPosts()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedPostId();
        $postIds = $postModel->getData('related_post_id');
        if ($postIds) {
            return $postIds;
        }
        return [];
    }
}
