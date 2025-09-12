<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

class MassActive extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $filter;

    protected $collectionFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Ui\Component\MassAction\Filter $filter,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $collectionFactory
    ){
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }


    public function execute()
    {
        $collection = $this->filter->getCollection($this->collectionFactory->create());

        $postTypeActive = 0;
        foreach ($collection->getItems() as $postType) {
            $postType->setData('status', 1);
            $postType->save();
            $postTypeActive++;
        }
        $this->messageManager->addSuccessMessage(
            'A total of ' . $postTypeActive . ' record(s) have been activated.'
        );

        return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)->setPath('omnyfy_contentposts/post_type/index');
    }
}
