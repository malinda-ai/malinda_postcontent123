<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Attribute;

class Index extends \Omnyfy\ContentPosts\Controller\Adminhtml\Post\Attribute
{
    public function execute()
    {
        $resultPage = $this->createActionPage();
        $resultPage->addContent(
            $resultPage->getLayout()->createBlock('Omnyfy\ContentPosts\Block\Adminhtml\Post\Attribute')
        );
        return $resultPage;
    }
}
