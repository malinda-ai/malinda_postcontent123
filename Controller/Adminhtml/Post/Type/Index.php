<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

use Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction;

class Index extends AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $adminTitle = 'Post Types';

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('Manage Post Types'));
        $resultPage->addBreadcrumb(__('Omnyfy'), __('Omnyfy'));
        $resultPage->addBreadcrumb(__('Post Types'), __('Post Types'));
        return $resultPage;
    }
}
