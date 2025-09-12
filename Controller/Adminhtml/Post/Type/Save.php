<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post\Type;

class Save extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    protected $_postTypeFactory;

    protected $collectionFactory;

    public function __construct(
        \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory,
        \Magento\UrlRewrite\Model\UrlRewriteFactory  $urlRewriteFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Psr\Log\LoggerInterface $logger,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $collectionFactory
    )
    {
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        $this->_urlRewriteFactory = $urlRewriteFactory;
        $this->_storeManager = $storeManager;
        $this->_postTypeFactory = $postTypeFactory;
        $this->collectionFactory = $collectionFactory;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
    }

    public function execute()
    {
        if (! $this->getRequest()->getPostValue()) {
            $this->_redirect('omnyfy_contentposts/*/');
            return;
        }

        $oldPageUrl = '';
        $data = $this->getRequest()->getParams();

        try{
            $model = $this->_postTypeFactory->create();

            $inputFilter = new \Zend_Filter_Input([], [], $data);

            $data = $inputFilter->getUnescaped();
            $id = $this->getRequest()->getParam('id');
            if (empty($id) && isset($data['type_id'])) {
                $id = intval($data['type_id']);
            }

            if ($id) {
                $model->load($id);
                $oldPageUrl = $model->getData('page_url');
                if ($id != $model->getId()) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('The wrong post type is specified.'));
                }
            }

            $this->_eventManager->dispatch('omnyfy_post_type_form_validation', ['form_data' => $data]);

            if(!empty($data['visiable_customer_group_id'])){
                $data['visiable_customer_group_id'] = implode(',', $data['visiable_customer_group_id']);
            }

            // Check unique page_url
            $postTypePageUrl = $this->collectionFactory->create()->addFieldToFilter('page_url', $data['page_url'])->getFirstItem();
            if($postTypePageUrl->getId() && (empty($model->getId()) || ($postTypePageUrl->getId() != $model->getId()))) {
                throw new \Magento\Framework\Exception\LocalizedException(__('Request path for specified store already exists.'));
            }

            // if(!empty($data['external_link_button_display'])){
            //     $data['external_link_button_display'] = implode(',', $data['external_link_button_display']);
            // }

            $model->setData($data);

            $this->_session->setPageData($model->getData());
            $model->save();

            $this->_eventManager->dispatch('omnyfy_post_type_form_save_after',
                [
                    'post_type' => $model,
                    'form_data' => $data
                ]
            );

            if ($model->getId()) {
                $newPageUrl = $data['page_url'];

                /* delete old url Rewrite */
                if($oldPageUrl && ($oldPageUrl != $newPageUrl)) {
                    $urlRewriteModel = $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $oldPageUrl)->getFirstItem();
                    if($urlRewriteModel->getId()) {
                        $urlRewriteModel->setRequestPath($newPageUrl);
                        $urlRewriteModel->save();
                    }
                }

                /* add url Rewrite */
                if(!$oldPageUrl) {
                    $urlRewriteModel = $this->_urlRewriteFactory->create();
                    /* set store id is 1 */
                    $urlRewriteModel->setStoreId(1);
                    $urlRewriteModel->setIsSystem(0);
                    $urlRewriteModel->setIdPath(rand(1, 100000));
                    $urlRewriteModel->setTargetPath('contentposts/post_type/index/type_id/'.$model->getId());
                    $urlRewriteModel->setRequestPath($newPageUrl);
                    $urlRewriteModel->save();
                }

            }

            $this->messageManager->addSuccessMessage(__('You saved the post type'));
            $this->_session->setPageData(false);

            if ($this->getRequest()->getParam('back')) {
                $this->_redirect('omnyfy_contentposts/*/edit', ['id' => $model->getId()]);
                return;
            }
            $this->_redirect('omnyfy_contentposts/*/');
            return;
        }
        catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $id = (int) $this->getRequest()->getParam('id');
            if(!empty($model) && empty($id)) {
                $id = (int) $model->getId();
            }
            if (!empty($id)) {
                $this->_redirect('omnyfy_contentposts/*/edit', ['id' => $id]);
            } else {
                $this->_redirect('omnyfy_contentposts/*/new');
            }
            return;
        }
        catch(\Exception $e)
        {
            $this->messageManager->addErrorMessage(
                __($e->getMessage())
            );
            $this->_logger->critical($e);
            $this->_session->setPageData($data);
            $id = (int) $this->getRequest()->getParam('id');
            $p = empty($id) ? [] : ['id' => $id];
            $this->_redirect('omnyfy_contentposts/*/edit', $p);
            return;
        }
    }
}
