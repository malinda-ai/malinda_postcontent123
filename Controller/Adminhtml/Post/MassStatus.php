<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;


class MassStatus extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    const ADMIN_RESOURCE = 'Omnyfy_ContentPosts::post_type';

    protected $resourceKey = 'Omnyfy_ContentPosts::post_type';

    protected $filter;

    protected $collectionFactory;

    protected $postTypeRepository;

    protected $urlRewriteCollectionFactory;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Ui\Component\MassAction\Filter $filter,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $collectionFactory,
        \Omnyfy\ContentPosts\Model\PostTypeRepository $postTypeRepository    )
    {
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->postTypeRepository = $postTypeRepository;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }


    public function execute()
    {
        $typeId = $this->_request->getParam('type_id');
        $collection = $this->filter->getCollection($this->collectionFactory->create()->addFieldToSelect('*')->addFieldToFilter('type_id', $typeId));
        $postChangeStatus = 0;
        foreach ($collection->getItems() as $post) {
            /** @var $post \Omnyfy\ContentPosts\Model\Post */
            $post->setData('post_status', $this->_request->getParam('status'));
            $post->save();
            $postChangeStatus++;
        }
        $this->messageManager->addSuccessMessage(
            'A total of ' . $postChangeStatus . ' record(s) have been updated Post Status.'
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
