<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

use Magento\Backend\App\Action;



class Grid extends Action
{

    protected $resultRawFactory;
    protected $layoutFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Controller\Result\RawFactory $resultRawFactory,
        \Magento\Framework\View\LayoutFactory $layoutFactory
    ) {
        $this->layoutFactory = $layoutFactory;
        $this->resultRawFactory = $resultRawFactory;
        parent::__construct(
            $context,
        );
    }

    public function execute()
    {
        $resultRaw = $this->resultRawFactory->create();

        return $resultRaw->setContents(
            $this->layoutFactory->create()->createBlock(
                \Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab\AddProduct\Grid::class,
                'product.tab.list'
            )->toHtml()
        );
    }
}
