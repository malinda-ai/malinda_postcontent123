<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Category\Upload;

use Omnyfy\ContentPosts\Controller\Adminhtml\Upload\Image\Action;

/**
 * Cms featured image upload controller
 */
class CategoryIcon extends Action
{
    /**
     * File key
     *
     * @var string
     */
    protected $_fileKey = 'category_icon';

    /**
     * Check admin permissions for this controller
     *
     * @return boolean
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('Omnyfy_ContentPosts::post_category');
    }

}
