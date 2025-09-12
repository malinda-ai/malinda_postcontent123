<?php

namespace Omnyfy\ContentPosts\Controller\Adminhtml\Post;

use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\Filter\DateTime;
use Omnyfy\ContentPosts\Helper\Post;
use Omnyfy\ContentPosts\Model\Config\Source\PostStatus;

class Save extends \Omnyfy\ContentPosts\Controller\Adminhtml\AbstractAction
{
    protected $vendorBankAccountFactory;
    protected $transportBuilder;
    protected $storeManager;

    protected $resourceKey = 'Omnyfy_ContentPosts::post';

    protected $adminTitle = 'Post';

    protected $uploaderFactory;

    protected $adapterFactory;

    protected $filesystem;

    protected $postHelper;

    protected $postRepository;

    protected $postTypeRepository;

    protected $dateTimeFilter;

    protected $resourceConnection;
    /**
     * @var Post
     */
    private $postHlp;

    /**
     * @var \Magento\Backend\Model\Session
     */
    protected $session;

    /**
     * @var \Magento\Framework\Stdlib\DateTime\TimezoneInterface
     */
    protected $timezoneInterface;

    /**
     * @var \Magento\Framework\Locale\ResolverInterface $localeResolver
     */
    protected $localeResolver;

    /**
     * @var \Magento\Backend\Model\View\Result\RedirectFactory
     */
    protected $resultRedirectFactory;

    /**
     * @param \Omnyfy\Mcm\Model\VendorBankAccountFactory $vendorBankAccountFactory
     * @param \Magento\Store\Model\StoreManagerInterface $storeManager
     * @param \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder
     * @param \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory
     * @param \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory
     * @param \Magento\UrlRewrite\Model\UrlRewriteFactory $urlRewriteFactory
     * @param \Magento\Backend\App\Action\Context $context
     * @param \Magento\Framework\Registry $coreRegistry
     * @param \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory
     * @param \Magento\Framework\View\Result\PageFactory $resultPageFactory
     * @param \Magento\Backend\Model\Auth\Session $authSession
     * @param \Magento\Backend\Model\Session $session
     * @param \Psr\Log\LoggerInterface $logger
     * @param \Omnyfy\ContentPosts\Model\PostFactory $postFactory
     * @param \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory
     * @param \Magento\Framework\Image\AdapterFactory $adapterFactory
     * @param \Magento\Framework\Filesystem $filesystem
     * @param \Omnyfy\ContentPosts\Helper\Data $postHelper
     * @param \Omnyfy\ContentPosts\Api\PostTypeRepositoryInterface $postTypeRepository
     * @param \Magento\Framework\App\Request\Http $request
     * @param DateTime $dateTimeFilter
     * @param \Magento\Framework\App\ResourceConnection $resourceConnection
     * @param Post $postHlp
     * @param \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezoneInterface
     * @param \Magento\Framework\Locale\ResolverInterface $localeResolver
     * @param \Magento\Backend\Model\View\Result\RedirectFactory $resultRedirectFactory
     */
    public function __construct(
        \Omnyfy\Mcm\Model\VendorBankAccountFactory $vendorBankAccountFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory $urlRewriteCollectionFactory,
        \Magento\UrlRewrite\Model\UrlRewriteFactory $urlRewriteFactory,
        \Magento\Backend\App\Action\Context $context,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Backend\Model\View\Result\ForwardFactory $resultForwardFactory,
        \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Magento\Backend\Model\Session $session,
        \Psr\Log\LoggerInterface $logger,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        \Magento\Framework\Image\AdapterFactory $adapterFactory,
        \Magento\Framework\Filesystem $filesystem,
        \Omnyfy\ContentPosts\Helper\Data $postHelper,
        \Omnyfy\ContentPosts\Api\PostTypeRepositoryInterface $postTypeRepository,
        \Magento\Framework\App\Request\Http $request,
        DateTime $dateTimeFilter,
        \Magento\Framework\App\ResourceConnection $resourceConnection,
        Post $postHlp,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezoneInterface,
        \Magento\Framework\Locale\ResolverInterface $localeResolver,
        \Magento\Backend\Model\View\Result\RedirectFactory $resultRedirectFactory
    ) {
        $this->_backendUrl = $context->getBackendUrl();
        $this->vendorBankAccountFactory = $vendorBankAccountFactory;
        $this->storeManager = $storeManager;
        $this->transportBuilder = $transportBuilder;
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        $this->_urlRewriteFactory = $urlRewriteFactory;
        $this->postFactory = $postFactory;
        $this->uploaderFactory = $uploaderFactory;
        $this->adapterFactory = $adapterFactory;
        $this->filesystem = $filesystem;
        $this->postHelper = $postHelper;
        $this->postTypeRepository = $postTypeRepository;
        $this->request = $request;
        $this->dateTimeFilter = $dateTimeFilter;
        $this->resourceConnection = $resourceConnection;
        parent::__construct($context, $coreRegistry, $resultForwardFactory, $resultPageFactory, $authSession, $logger);
        $this->postHlp = $postHlp;
        $this->session = $session;
        $this->timezoneInterface = $timezoneInterface;
        $this->localeResolver = $localeResolver;
        $this->resultRedirectFactory = $resultRedirectFactory;
    }

    public function execute()
    {
        $data = $this->getRequest()->getPostValue();

        if (empty($data)) {
            $this->_redirect('omnyfy_contentposts/*/');
            return;
        }

        $data['post']['vendor_id'] = $data['post']['vendor_id'] ? : null;

        $vendorSession = $this->session->getVendorInfo();

        if (!empty($vendorSession))
            $data['post']['vendor_id']  = $vendorSession['vendor_id'];

        $postType = $this->postTypeRepository->getById($data['post']['type_id']);
        if (0 == $postType->getId()) {
            $this->messageManager->addErrorMessage(__('Post Type for this post is missing'));
            $this->_redirect('omnyfy_contentposts/*/');
            return;
        }
        $id = !empty($data['post']['id']) ? $data['post']['id'] : null;
        if (isset($data['post']) && isset($data['post']['category_ids'])) {
            $category = $data['post']['category_ids'];
            if (is_array($category)) {
                $category = implode(',', $category);
            }
        } else {
            $category = $postType->getRootCategory();
        }

        // Show error if root category is unselected
        if (empty($category)) {
            $this->messageManager->addErrorMessage(__('Please select root category for the post type %1 before creating new post!', $postType->getTypeName()));
            $resultRedirect = $this->resultRedirectFactory->create();
            return $resultRedirect->setPath('omnyfy_contentposts/*/', ['type_id' => $postType->getId()]);
        }

        $data['post']['category_ids'] = $category;
        $model = $this->postFactory->create();

        try {

            $oldUrl = '';
            $inputFilter = new \Zend_Filter_Input(
                [],
                [],
                $data
            );
            $data = $inputFilter->getUnescaped();
            if ($id) {
                $model->load($id);
                $oldUrl = $model->getData('identifier');
                if ($id != $model->getId()) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('The wrong post is specified.'));
                }

                // Don't update publish date
                unset($data['post']['publish_date']);
            } else {
                $data['post']['publish_date'] = time();
            }

            if ($postType->getPostAttributeSetId()) {
                $data['post']['attribute_set_id'] = $postType->getPostAttributeSetId();
            }
            $postTypeUrl = $postType->getPageUrl();

            // Set SEO Optimization Data
            !empty($data['post']['meta_title']) ? : $data['post']['meta_title'] = $data['post']['title'];
            !empty($data['post']['search_snippet']) ? : $data['post']['search_snippet'] = $data['post']['post_type_excerpt'];

            $this->initFromData($model, $data['post']);
            $postStatus = $this->postHlp->getShowPostStatus($postType->getId(), true, $model->getData('post_status'));
            $model->setData('post_status',$postStatus);
            $this->_session->setPageData($model->getData());
            $model->save();

            $data['post']['identifier'] = $model->getIdentifier();

            $vendorInfo = $this->session->getVendorInfo();
            if (!empty($vendorInfo) && $postStatus == PostStatus::PENDING_APPROVAL && $this->postHelper->getMoEmail()) {
                $vendorBankAccountModel = $this->vendorBankAccountFactory->create();
                $vendorBankAccountModel->load($vendorInfo['vendor_id'], 'vendor_id');
                $dataSendMail = [
                    'vendor_name' => $vendorInfo['vendor_name'],
                    'vendor_company_name' => $vendorBankAccountModel->getCompanyName() ? $vendorBankAccountModel->getCompanyName() : '',
                    'post_name' => $data['post']['title'],
                    'post_type' => $postType->getTypeName(),
                    'backend_url' => $this->_backendUrl->getBaseUrl().''.$this->_backendUrl->getAreaFrontName()
                ];
                if ($id){
                    $this->sendMailAddPost($dataSendMail, 'update');
                }else{
                    $this->sendMailAddPost($dataSendMail, 'add');
                }
            }

            $relatedProduct = json_decode($data['post']['related_product_ids']);
            $this->updateRow('omnyfy_post_product', $model->getId(), $relatedProduct, 'product_id');

            $relatedPost = json_decode($data['post']['related_post_ids']);
            $this->updateRow('omnyfy_post_related_post', $model->getId(), $relatedPost, 'related_post_id');

            $vendorIds = json_decode($data['post']['related_vendor_ids']);
            $this->updateRow('omnyfy_post_vendor', $model->getId(), $vendorIds, 'vendor_id');
            if(!$id){
                $model = $this->saveNewModel($model->getId(),$data);
            }
            if ($model->getId()) {

                $newUrl = $data['post']['identifier'];
                $request_path = $postTypeUrl . '/' . $oldUrl;
                $newRequestPath = $postTypeUrl . '/' . $newUrl;
                if (!$oldUrl) {
                    $this->saveUrlRewrite($model->getid(), $newRequestPath);
                /* Update Url */
                } else {
                    if ($oldUrl != $newUrl) {
                        $urlRewriteModel = $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $request_path)->getFirstItem();
                        if ($urlRewriteModel->getId()) {
                            $urlRewriteModel->setRequestPath($newRequestPath);
                            $urlRewriteModel->save();
                        } else {
                            $this->saveUrlRewrite($model->getid(), $newRequestPath);
                        }

                    } else {
                        $urlRewriteModel = $this->urlRewriteCollectionFactory->create()->addFieldToFilter('request_path', $request_path)->getFirstItem();
                        if (!$urlRewriteModel->getId()) {
                            $this->saveUrlRewrite($model->getid(), $newRequestPath);
                        }
                    }
                }
            }

            $this->messageManager->addSuccess(__('You saved the post.'));
            $this->_session->setPageData(false);
            if ($this->getRequest()->getParam('back')) {
                return $this->_redirect('omnyfy_contentposts/*/edit', ['id' => $model->getId()]);
            }
            return $this->_redirect('omnyfy_contentposts/post/index/', ['type_id' => $postType->getId()]);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->messageManager->addError($e->getMessage());
            $id = (int)$this->getRequest()->getParam('id');
            if (!empty($id)) {
                $redirect = $this->_redirect('omnyfy_contentposts/*/edit', ['id' => $id]);
            } else {
                $redirect = $this->_redirect('omnyfy_contentposts/*/new', ['type_id' => $postType->getId()]);
            }
            return $redirect;
        } catch (\Exception $e) {
            $this->messageManager->addError(
                __($e->getMessage())
            );
            $this->_logger->critical($e);
            $this->_session->setPageData($data);
            return $this->_redirect('omnyfy_contentposts/*/edit', ['id' => $this->getRequest()->getParam('id')]);
        }
    }

    protected function initFromData($model, $data)
    {
        $dateFieldFilters = [];
        $attributes = $model->getResource()->loadAllAttributes($model)
            ->getSortedAttributes($data['attribute_set_id']);
        foreach ($attributes as $key => $attribute) {
            if ($attribute->getBackend()->getType() == 'datetime') {
                if (array_key_exists($key, $data) && $data[$key] != '') {
                    $data[$key] = date('Y-m-d', (new \IntlDateFormatter(
                        $this->localeResolver->getDefaultLocale(),
                        \IntlDateFormatter::SHORT,
                        \IntlDateFormatter::NONE
                    ))->parse($data[$key]));
                }
            }
            if ('image' == $attribute->getFrontendInput() || 'media_image' == $attribute->getFrontendInput()) {
                // if input attribute image is disabled
                if(empty($data[$key])) {
                    $data[$key] = null;
                }
                if (array_key_exists($key, $data) && is_array($data[$key])) {
                    if (!empty($data[$key]['delete'])) {
                        $data[$key] = null;
                    } else {
                        if (isset($data[$key][0]['name']) && isset($data[$key][0]['tmp_name'])) {
                            $data[$key] = $data[$key][0]['name'];
                        } else {
                            unset($data[$key]);
                        }
                    }
                }
            }
        }

        $model->addData($data);

        return $model;
    }

    public function updateRow($table, $postId, $arrInsert, $thirdColumn)
    {
        $this->deleteExitRow($table, $postId);
        if (!empty($arrInsert)) {
            foreach ($arrInsert as $value) {
                if($value) {
                    $this->insertRow($table, $postId, $thirdColumn, $value);
                }
            }
        }
    }

    protected function deleteExitRow($table, $postId)
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName($table);

        $connection->delete(
            $tableName,
            ['post_id = ?' => $postId]
        );
    }

    /**
     * insert Sql Query
     */
    protected function insertRow($table, $postId, $thirdColumn, $thirdColumnValues)
    {
        $connection  = $this->resourceConnection->getConnection();
        $tableName = $connection->getTableName($table);

        $data = [
            'post_id' => $postId,
            $thirdColumn => $thirdColumnValues
        ];

        $connection->insert($tableName, $data);
    }

    protected function saveNewModel($postId, $data){
        $post = $this->postFactory->create()->load($postId);
        $this->initFromData($post, $data['post']);
        $post->save();
        return $post;
    }

    public function sendMailAddPost($data, $typeSend){
        $moEmail = $this->postHelper->getMoEmail();
        $bcc = $this->postHelper->getBccEmail();
        $from = $this->postHelper->getEmailSendFrom();
        if ($typeSend == 'add'){
            $templateId = $this->postHelper->getEmailTemplateAddPost();
        }else{
            $templateId = $this->postHelper->getEmailTemplateUpdatePost();
        }

        $transportData = [
            'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
            'vendor' => [
                'name' => $data['vendor_name'],
                'company_name' => $data['vendor_company_name']
            ],
            'post' => [
                'post_name' => $data['post_name'],
                'post_type' => $data['post_type'],
                'url' => $data['backend_url']
            ]
        ];
        $transportObject = new DataObject($transportData);
        if(!$bcc){

            $bcc = [];
        }
        $transport = $this->transportBuilder->setTemplateIdentifier($templateId)
            ->setTemplateOptions(
                [
                    'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                    'store' => $this->storeManager->getStore()->getId(),
                ]
            )
            ->setTemplateVars($transportObject->getData())
            ->setFrom($from)
            ->addTo($moEmail)
            ->addBcc($bcc)
            ->getTransport();
        $transport->sendMessage();
    }

    public function saveUrlRewrite($id, $newRequestPath){
        $urlRewriteModel = $this->_urlRewriteFactory->create();
        /* set store id is 1 */
        $urlRewriteModel->setStoreId(1);
        $urlRewriteModel->setIsSystem(0);
        $urlRewriteModel->setIdPath(rand(1, 100000));
        $urlRewriteModel->setTargetPath('contentposts/post/index/post_id/' . $id);
        $urlRewriteModel->setRequestPath($newRequestPath);
        $urlRewriteModel->save();
    }
}
