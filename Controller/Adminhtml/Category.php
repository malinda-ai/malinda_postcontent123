<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml;

use Omnyfy\ContentPosts\Controller\Adminhtml\Category\Actions;

/**
 * Admin cms category edit controller
 */
class Category extends Actions
{
    /**
     * Form session key
     * @var string
     */
    protected $_formSessionKey  = 'contentposts_post_form_data';

    /**
     * Allowed Key
     * @var string
     */
    protected $_allowedKey      = 'Omnyfy_ContentPosts::post_category';

    /**
     * Active menu key
     * @var string
     */
    protected $_activeMenu      = 'Omnyfy_ContentPosts::post_category';

    /**
     * Status field name
     * @var string
     */
    protected $_statusField     = 'is_active';

    protected $_massActionRequestKey = 'id';
}
