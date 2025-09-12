<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

class MassDelete extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $filter;

    protected $collectionFactory;

    protected $postCollectionFactory;

    protected $urlRewriteCollectionFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Ui\Component\MassAction\Filter $filter,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $collectionFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory
    )
    {
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->postCollectionFactory = $postCollectionFactory;
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }


    public function execute()
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());

        $postTypeDeleted = 0;
        foreach ($collection->getItems() as $postType) {
            $typeId = $postType->getId();
            $typeName = $postType->getTypeName();
            if($this->postCollectionFactory->create()->addFieldToFilter('type_id', $typeId)->getSize()) {
                $this->messageManager->addErrorMessage(__('Post type %1 could not been removed.', $typeName));
                continue;
            }

            $postType->delete();

            /* delete url Rewrite */
            $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $postType->getData('page_url'))->walk('delete');
            $postTypeDeleted++;
        }
        if ($postTypeDeleted > 0) {
            $this->messageManager->addSuccessMessage(
                'A total of ' . $postTypeDeleted . ' record(s) have been deleted.'
            );
        }

        return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)->setPath('omnyfy_contentposts/post_type/index');
    }
}
