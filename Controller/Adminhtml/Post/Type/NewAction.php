<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

use Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction;

class NewAction extends AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $adminTitle = 'New Post Type';

    public function execute()
    {
        $resultForward = $this->resultForwardFactory->create();
        return $resultForward->forward('edit');
    }
}
