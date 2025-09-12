<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

class MassDelete extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $filter;

    protected $collectionFactory;

    protected $postTypeRepository;

    protected $urlRewriteCollectionFactory;

    protected $session;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Ui\Component\MassAction\Filter $filter,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $collectionFactory,
        \Omnyfy\ContentPosts\Model\PostTypeRepository $postTypeRepository,
        \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory,
        \Magento\Backend\Model\Session $session
    )
    {
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->postTypeRepository = $postTypeRepository;
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        $this->session = $session;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }


    public function execute()
    {
        $typeId = $this->_request->getParam('type_id');

        $collection = $this->filter->getCollection($this->collectionFactory->create()->addFieldToFilter('type_id', $typeId));

        $vendorInfo = $this->session->getVendorInfo();
        if ($vendorInfo) {
            $collection->addFieldToFilter('vendor_id', $vendorInfo['vendor_id']);
        }

        $postTypeDeleted = 0;
        foreach ($collection->getItems() as $post) {
            /** @var $post \Omnyfy\ContentPosts\Model\Post */
            $identifier = $post->getData('identifier');
            $typeId = $post->getData('type_id');
            $typeUrl = $this->postTypeRepository->getById($typeId)->getPageUrl();
            $post->delete();
            /* delete url Rewrite */
            $request_path = $typeUrl . '/' . $identifier;
            $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $request_path)->walk('delete');

            $postTypeDeleted++;
        }
        $this->messageManager->addSuccessMessage(
            'A total of ' . $postTypeDeleted . ' record(s) have been deleted.'
        );

        return $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_REDIRECT)->setPath('omnyfy_contentposts/post/index',
            ['type_id' => $typeId]);
    }

    protected function _isAllowed()
    {
        $typeId = $this->getRequest()->getParam('type_id');
        return $this->_authorization->isAllowed(\Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type\Index::ADMIN_RESOURCE . "_" . $typeId);
    }
}
