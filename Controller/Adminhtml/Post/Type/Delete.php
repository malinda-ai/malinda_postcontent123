<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

class Delete extends \Magento\Backend\App\Action
{
    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    protected $postTypeFactory;

    /**
     * @var \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory
     */
    protected $urlRewriteCollectionFactory;

    protected $postCollectionFactory;

    /**
     * Delete constructor.
     * @param  \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory
     */
    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory
    ) {
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->postCollectionFactory = $postCollectionFactory;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\Result\Redirect|\Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $id = $this->getRequest()->getParam('id');
        $model = $this->postTypeFactory->create();
        $pageUrl = $model->getData('page_url');
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($id) {
            $model->load($id);

            try {
                $typeName = $model->getTypeName();
                if($this->postCollectionFactory->create()->addFieldToFilter('type_id', $id)->getSize()) {
                    $this->messageManager->addErrorMessage(__('Post type %1 could not been removed.', $typeName));
                    return $resultRedirect->setPath(
                        'omnyfy_contentposts/*/'
                    );
                }
                $model->delete();
                $this->messageManager->addSuccess(__('Post type has been deleted.'));

                /* delete url Rewrite */
                $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $pageUrl)->walk('delete');
                return $resultRedirect->setPath('omnyfy_contentposts/*/');
            } catch (\Exception $e) {
                $this->messageManager->addError($e->getMessage());
                return $resultRedirect->setPath(
                    'omnyfy_contentposts/post_type/index'
                );
            }
        }
        $this->messageManager->addError(__('We can\'t find Post type to delete.'));
        return $resultRedirect->setPath('omnyfy_contentposts/*/');
    }
}
