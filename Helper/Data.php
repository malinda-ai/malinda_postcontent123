<?php

namespace Omnyfy\ContentPosts\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Omnyfy\ContentPosts\Model\PostType;
use Magento\Framework\Locale\CurrencyInterface;
use Magento\Store\Model\StoreManagerInterface;
use Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory as CategoryCollectionFactory;

class Data extends AbstractHelper
{
    const ENABLE_MAIL_CONFIRM_APPROVE = 'content_posts/post_mail/enable';
    const EMAIL_TEMPLATE_ADD_POST = 'content_posts/post_mail/add_post';
    const EMAIL_TEMPLATE_UPDATE_POST = 'content_posts/post_mail/update_post';
    const SEND_TO_MO_EMAIL = 'content_posts/post_mail/mo_email';
    const SEND_TO_BCC_EMAIL = 'content_posts/post_mail/bcc';
    const EMAIL_SEND_FROM = 'content_posts/post_mail/sent_from';

    /**
     * @var \Magento\Framework\App\ResourceConnection
     */
    private $resource;
    /**
     * @var \Omnyfy\ContentPosts\Model\PostFactory
     */
    private $postFactory;
    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    private $dateTime;
    /**
     * @var \Magento\Framework\Stdlib\DateTime\TimezoneInterface
     */
    private $_timezone;
    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    private $_storeManager;
    /**
     * @var \Omnyfy\Core\Helper\Sms
     */
    private $_smsHelper;
    /**
     * @var \Magento\Framework\View\Asset\Repository
     */
    private $_assetRepo;
    /**
     * @var \Magento\Framework\Filesystem
     */
    private $_filesystem;
    /**
     * @var \Omnyfy\Vendor\Model\VendorFactory
     */
    private $_vendorFactory;
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory
     */
    private $postTypeCollectionFactory;
    /**
     * @var \Magento\Framework\Acl\Data\CacheInterface
     */
    private $aclCache;
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Post\Eav\Attribute
     */
    private $omAtrribute;
    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface
     */
    protected $scopeConfig;
    /**
     * @var \Magento\Customer\Model\Session
     */
    protected $_customerSession;
    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    protected $postTypeFactory;
    /**
     * @var \Omnyfy\ContentPosts\Model\CategoryFactory
     */
    protected $categoryFactory;
    /**
     * @var CurrencyInterface
     */
    private $localeCurrency;

    protected $userFactory;

    protected $roleFactory;

    protected $postTypeResource;

    protected $vendorResource;

    protected $postCollectionFactory;
    /**
     * @var \Magento\Framework\Pricing\Helper\Data
     */
    protected $pirceHelper;

    /**
     * @var CategoryCollectionFactory
     */
    protected CategoryCollectionFactory $categoryCollectionFactory;

    /**
     * @param \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory
     * @param \Omnyfy\Vendor\Model\Resource\Vendor $vendorResource
     * @param \Omnyfy\ContentPosts\Model\Resource\PostType $postTypeResource
     * @param \Magento\User\Model\UserFactory $userFactory
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory
     * @param \Omnyfy\ContentPosts\Model\CategoryFactory $categoryFactory
     * @param \Omnyfy\ContentPosts\Model\Resource\Post\Eav\Attribute $omAtrribute
     * @param \Magento\Framework\App\Helper\Context $context
     * @param \Magento\Framework\App\ResourceConnection $resource
     * @param \Omnyfy\ContentPosts\Model\PostFactory $postFactory
     * @param \Magento\Framework\Stdlib\DateTime\DateTime $dateTime
     * @param \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone
     * @param StoreManagerInterface $storeManager
     * @param \Omnyfy\Core\Helper\Sms $smsHelper
     * @param \Magento\Framework\View\Asset\Repository $assetRepository
     * @param \Magento\Framework\Filesystem $filesystem
     * @param \Omnyfy\Vendor\Model\VendorFactory $vendorFactory
     * @param \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $postTypeCollectionFactory
     * @param \Magento\Framework\Acl\Data\CacheInterface $aclCache
     * @param \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
     * @param \Magento\Framework\Pricing\Helper\Data $pirceHelper
     * @param CurrencyInterface $localeCurrency
     * @param CategoryCollectionFactory $categoryCollectionFactory
     */

    public function __construct(
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Omnyfy\Vendor\Model\Resource\Vendor $vendorResource,
        \Omnyfy\ContentPosts\Model\Resource\PostType $postTypeResource,
        \Magento\User\Model\UserFactory $userFactory,
        \Magento\Customer\Model\Session $customerSession,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Model\CategoryFactory $categoryFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\Eav\Attribute $omAtrribute,
        \Magento\Framework\App\Helper\Context $context,
        \Magento\Framework\App\ResourceConnection $resource,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Magento\Framework\Stdlib\DateTime\DateTime $dateTime,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Omnyfy\Core\Helper\Sms $smsHelper,
        \Magento\Framework\View\Asset\Repository $assetRepository,
        \Magento\Framework\Filesystem $filesystem,
        \Omnyfy\Vendor\Model\VendorFactory $vendorFactory,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $postTypeCollectionFactory,
        \Magento\Framework\Acl\Data\CacheInterface $aclCache,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\Pricing\Helper\Data $pirceHelper,
        CurrencyInterface $localeCurrency,
        CategoryCollectionFactory $categoryCollectionFactory
    )
    {
        $this->postCollectionFactory = $postCollectionFactory;
        $this->vendorResource = $vendorResource;
        $this->postTypeResource = $postTypeResource;
        $this->userFactory = $userFactory;
        $this->_customerSession = $customerSession;
        $this->categoryFactory = $categoryFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->omAtrribute = $omAtrribute;
        $this->resource = $resource;
        $this->postFactory = $postFactory;
        $this->dateTime = $dateTime;
        $this->_timezone = $timezone;
        $this->_storeManager = $storeManager;
        $this->_smsHelper = $smsHelper;
        $this->_assetRepo = $assetRepository;
        $this->_filesystem = $filesystem;
        $this->_vendorFactory = $vendorFactory;
        parent::__construct($context);
        $this->postTypeCollectionFactory = $postTypeCollectionFactory;
        $this->aclCache = $aclCache;
        $this->scopeConfig = $scopeConfig;
        $this->localeCurrency = $localeCurrency;
        $this->pirceHelper = $pirceHelper;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
    }


    public function getPostTypeById($typeId) {
        return $this->postTypeFactory->create()->load($typeId);
    }

    public function getPostById($postId) {
        return $this->postFactory->create()->load($postId);
    }

    public function getCustomerGroupId()
    {
        if($this->_customerSession->isLoggedIn()) {
            return $this->_customerSession->getCustomer()->getGroupId();

        }
        return 0;
    }

    public function isVisiableCustomerGroupInPostType($typeId) {
        $customerGroupId = $this->getCustomerGroupId();
        $postType = $this->getPostTypeById($typeId);
        $isLitmit = $postType->getLimitPostToCustomGroups();
        if($isLitmit) {
            $visiableCustomerGroup = $postType->getIsVisiableCustomerGroup();
            if($visiableCustomerGroup == '') {
                return false;
            }
            $arrCustomerGroup = explode(',', $visiableCustomerGroup);
            if(in_array($customerGroupId, $arrCustomerGroup)){
                return true;
            }
            return false;
        }
        return true;

    }


    public function getViewFileUrl($fileId, array $params = [])
    {
        try {
            $params = array_merge(['_secure' => $this->_getRequest()->isSecure()], $params);
            return $this->_assetRepo->getUrlWithParams($fileId, $params);
        } catch (\Magento\Framework\Exception\LocalizedException $e) {
            $this->_logger->critical($e);
            return $this->_getNotFoundUrl();
        }
    }

    public function getLinkUrl($path, array $params=[])
    {
        return $this->_getUrl($path, $params);
    }

    protected function _getNotFoundUrl($route = '', $params = ['_direct' => 'core/index/notFound'])
    {
        return $this->_getUrl($route, $params);
    }

    public function getPhotoUrl($filePath, $defaultImage='Omnyfy_ContentPosts::img/user-pic.jpg')
    {
        $url = $this->getViewFileUrl($defaultImage);

        if (empty($filePath)) {
            return $url;
        }

        if (empty($this->_mediaDirectory)) {
            $this->_mediaDirectory =
                $this->_filesystem->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);
        }

        if (empty($this->_mediaUrl)) {
            $this->_mediaUrl =
                $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
        }

        if ($this->_mediaDirectory->isReadable($filePath)) {
            $url = $this->_mediaUrl . $filePath;
        }

        return $url;
    }

    public function getCustomerFirstName($customer)
    {
        $name = $customer->getFirstname();
        $name = empty($name) ? $customer->getFirstName() : $name;
        return $name;
    }

    /**
     * @return mixed
     */

    public function getVendorById($vendorId)
    {
        if (!$vendorId) {
            return false;
        }
        $vendor = $this->_vendorFactory->create()->load($vendorId);
        return $vendor;
    }

    public function getAclResource(){
        $postTypeCollection = $this->postTypeCollectionFactory->create();
        $role = $this->aclCache->load('acl_resource_post_type');
        if($role){
            return json_decode($role, true);
        }
        if($postTypeCollection->getSize()){
            /* @var PostType $postType*/
            $sort = 0;
            foreach ($postTypeCollection as $postType) {
                $role[] =
                [
                    'id' => 'Omnyfy_ContentPosts::post_type_'.$postType->getId(),
                    'title' => __('Post Type: %1',$postType->getTypeName()) ,
                    'sortOrder' => $sort + 10,
                    'children' => []
                ];
            }
            $this->aclCache->save('acl_resource_post_type',json_encode($role));
        }
        return $role;
    }

    /**
     * @param $post \Omnyfy\ContentPosts\Model\Post
     * @return mixed
     */
    public function getPostAttribute($post)
    {
        $attributesetId = $post->getData('attribute_set_id');
        $connection = $this->resource->getConnection();
        // $table is table name
        $table = $connection->getTableName('eav_entity_attribute');
        $query = $connection->select()->from($table,'attribute_id')->where('attribute_set_id = ?', $attributesetId);
        $eavArr = $connection->fetchCol($query);
        return $this->omAtrribute->getCollection()
            ->join(
                ['eav' => $table],
                'eav.attribute_id = main_table.attribute_id AND eav.attribute_set_id = ' . $attributesetId,
                ['sort_order']
            )
            ->addFieldToFilter('is_visible', ['neq' => 0])
            ->addFieldToFilter('main_table.attribute_id', ['in' => $eavArr]);
    }

    public function getAttributesShownPostHeader($post){
        $result = $this->getPostAttribute($post)->addFieldToFilter('is_shown_in_post_header', ['neq' => 0]);
        return $result;
    }

    public function getAttributeShowPostSummary($post){
        return $this->getPostAttribute($post)->addFieldToFilter('is_shown_in_post_summary', ['neq' => 0]);
    }

    public function getAttributeShownPostContent($post){
        $result =  $this->getPostAttribute($post)->addFieldToFilter('is_shown_in_post_content', ['neq' => 0]);
        return $result;
    }

    /**
     * @return datetime
     */

    public function formatDateTime($datetime, $format) {
        return $this->_timezone->date(new \DateTime($datetime))->format($format);
    }

    public function getIdentifierSeo($category, $ignored = false){
        /* @var \Omnyfy\ContentPosts\Model\Category $category */
        $identifier = 'cat_'.$category->getData('identifier');
        if(!$category->getParentId() && $ignored){
            return '';
        }
        if($category->getParentCategory()){
            $parentCategory = $category->getParentCategory();
            $identifier = $this->getIdentifierSeo($parentCategory, $ignored).'/'.$identifier;
        }
        return $identifier;
    }

    public function isEnableSendMailConfirmApprove()
    {
        return $this->scopeConfig->getValue(
            self::ENABLE_MAIL_CONFIRM_APPROVE, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getEmailTemplateAddPost()
    {
        return $this->scopeConfig->getValue(
            self::EMAIL_TEMPLATE_ADD_POST, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getEmailTemplateUpdatePost()
    {
        return $this->scopeConfig->getValue(
            self::EMAIL_TEMPLATE_UPDATE_POST, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getMoEmail()
    {
        return $this->scopeConfig->getValue(
            self::SEND_TO_MO_EMAIL, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getBccEmail()
    {
        return $this->scopeConfig->getValue(
            self::SEND_TO_BCC_EMAIL, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getVendorSenderEmail()
    {
        return $this->scopeConfig->getValue(
            'trans_email/ident_vendor/email',
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getVendorSenderName()
    {
        return $this->scopeConfig->getValue(
            'trans_email/ident_vendor/name',
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getEmailSendFrom(){
        return $this->scopeConfig->getValue(
            self::EMAIL_SEND_FROM, \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        );
    }

    public function getCategory($categoryId){
        return $this->categoryFactory->create()->load($categoryId);
    }

    public function getMetaTitle($categoryId){
        $category = $this->getCategory($categoryId);
        return $category->getMetaTitle();
    }

    public function getMetaDescription($categoryId){
        $category = $this->getCategory($categoryId);
        return $category->getMetaDescription();
    }

    public function getMetaKeywords($categoryId){
        $category = $this->getCategory($categoryId);
        return $category->getMetaKeywords();
    }

    public function getCategoryUrl($categoryId){
        $category = $this->getCategory($categoryId);
        return $category->getCategoryUrl();
    }

    public function getCurrencySymbol(){
        $store = $this->_storeManager->getStore();
        return $this->localeCurrency->getCurrency($store->getBaseCurrencyCode())->getSymbol();
    }

    /**
     * @param $post
     * @param $attrCode
     * @return mixed
     */
    public function getAttributeValue($post, $attrCode)
    {
        $frontendInput = $post->getResource()->getAttribute($attrCode)->getData('frontend_input');
        $valueAttribute = $post->getResource()->getAttribute($attrCode)->getFrontend()->getValue($post);
        if($frontendInput == 'image' || $frontendInput == 'media_image') {
            $src = $this->getImageUrl($valueAttribute);
            return '<img src= "' . $src . '"/>';
        }
        if($frontendInput == 'price') {
            return $this->pirceHelper->currency($valueAttribute);
        }
        return $valueAttribute;
    }

    public function getImageUrl($imageName)
    {
        return $this->_storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . \Omnyfy\ContentPosts\Api\Data\PostsInterface::BASE_MEDIA_PATH . '/' . $imageName;
    }

    public function displayPostTypes($vendorId) {
        $postTypeData = [];
        $vendorUserId = $this->vendorResource->getUserIdsByVendorId($vendorId);
        if(is_array($vendorUserId)) {
            $vendorUserId = $vendorUserId[0];
        }
        $roleId = $this->getRoleId($vendorUserId);
        $postTypes = $this->getPostTypesAssignToVendor();
        $key = 0;
        foreach ($postTypes as $postType) {
            if (!$postType->getData('is_visible_on_vendor_store_front')) {
                continue;
            }
            $typeId = $postType->getData('type_id');
            $typeName = $postType->getData('type_name');
            $pageUrl = $postType->getData('page_url');
            $reSourceId = 'Omnyfy_ContentPosts::post_type' .'_' . $typeId;
            $postCollection = $this->postCollectionFactory->create();
            $postCollection = $postCollection
                ->addAttributeToFilter('vendor_id', array('eq' => $vendorId))
                ->addAttributeToFilter('type_id', array('eq' => $postType->getTypeId()));
            // check to show if not empty collection
            if(empty($postCollection->getData())){
                continue ;
            }
            if($this->postTypeResource->isAllowPostTypeBySourceId($roleId, $reSourceId)) {
                $postTypeData[$key]['type_name'] = $typeName;
                $postTypeData[$key]['type_id'] = $typeId;
                $postTypeData[$key]['page_url'] = $pageUrl;
                $key++;
            }
        }
        return $postTypeData;

    }

    public function getPostTypesAssignToVendor(){
        return $this->postTypeCollectionFactory->create()
            ->addFieldToFilter('is_vendor_assignment_enabled', ['eq' => 1])
            ->addFieldToFilter('status', ['eq' => 1]);
    }

    public function getRoleId($userId)
    {
        $user = $this->userFactory->create()->load($userId);
        $data = $user->getRole()->getData();
        return $data['role_id'];
    }

    public function getPostUrl($postTypeId, $post)
    {
        $postTypeUrl = $this->postTypeFactory->create()->load($postTypeId)->getPageUrl();
        $postUrl = $post->getData('identifier');
        $url = $postTypeUrl . '/' . $postUrl;
        return $url;
    }

    /**
     * Get First Top Level Category
     *
     * @return int | null
     */
    public function getDefaultTopLevelCategory(): ? int
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->addFieldToFilter('path', ['eq' => ''])->setOrder(
            'category_id',
            \Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection::SORT_ORDER_ASC
        );

        $category = $collection->getFirstItem();

        return $category->getCategoryId() ?? null;
    }
}
