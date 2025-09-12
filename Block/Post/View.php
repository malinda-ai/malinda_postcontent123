<?php

namespace Omnyfy\ContentPosts\Block\Post;

use Magento\Framework\View\Element\Template;

class View extends \Magento\Framework\View\Element\Template
{
    const XML_PATH_GOOGLE_MAP_API_KEY = 'google/maps/key_fe';

    protected $postFactory;
    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    protected $postTypeFactory;
    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     */
    private $postHelper;

    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    protected $productFactory;

    protected $productRepositoryFactory;

    private $postHelperData;

    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    protected $vendorFactory;

    /** @var \Omnyfy\Vendor\Helper\Media  */
    protected $_vendorMedia;

    /** @var \Omnyfy\Vendor\Api\VendorRepositoryInterface  */
    protected $_vendorRepository;

    /**
     * @param \Magento\Catalog\Helper\Image
     */
    private $_imageHelper;
    protected $_storeManager;
    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface
     */
    private $scopeConfig;

    /** @var \Omnyfy\Vendor\Api\VendorTypeRepositoryInterface  */
    protected $_vendorTypeRepository;

    /** @var \Magento\Framework\Api\SearchCriteriaBuilder  */
    protected $_searchCriteriaBuilder;

    /** @var \Omnyfy\Vendor\Api\VendorAttributeRepositoryInterface  */
    protected $_vendorMetadataService;

    /**
     * @var \Magezon\Core\Helper\Data
     */
    protected $magezonHelperData;

    public function __construct(
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Omnyfy\ContentPosts\Helper\Data $postHelper,
        \Omnyfy\ContentPosts\Model\PostFactory $postFactory,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Magento\Framework\App\Request\Http $request,
        Template\Context $context,
        \Magento\Catalog\Model\ProductFactory $productFactory,
        \Magento\Catalog\Api\ProductRepositoryInterfaceFactory $productRepositoryFactory,
        \Omnyfy\ContentPosts\Helper\Post $postHelperData,
        \Omnyfy\Vendor\Model\VendorFactory $vendorFactory,
        \Omnyfy\Vendor\Helper\Media $vendorMedia,
        \Omnyfy\Vendor\Api\VendorRepositoryInterface $vendorRepository,
        \Magento\Catalog\Helper\Image $imageHelper,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Omnyfy\Vendor\Api\VendorTypeRepositoryInterface $vendorTypeRepository,
        \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder,
        \Omnyfy\Vendor\Api\VendorAttributeRepositoryInterface $vendorMetadataService,
        \Magezon\Core\Helper\Data $magezonHelperData,
        array $data = []
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->postHelper = $postHelper;
        $this->postFactory = $postFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->request = $request;
        $this->productFactory = $productFactory;
        $this->productRepositoryFactory = $productRepositoryFactory;
        $this->postHelperData = $postHelperData;
        $this->vendorFactory = $vendorFactory;
        $this->_vendorMedia = $vendorMedia;
        $this->_vendorRepository = $vendorRepository;
        $this->_imageHelper = $imageHelper;
        $this->_storeManager = $storeManager;
        $this->_vendorTypeRepository = $vendorTypeRepository;
        $this->_searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->_vendorMetadataService = $vendorMetadataService;
        $this->magezonHelperData = $magezonHelperData;
        parent::__construct($context, $data);
    }

    public function getPost()
    {
        $postId = $this->request->getParam('post_id');
        return $this->postFactory->create()->load($postId);
    }

    public function getPostType()
    {
        $typeId = $this->getPost()->getData('type_id');
        return $this->postTypeFactory->create()->load($typeId);
    }

    public function getImageUrl($imageName)
    {
        return $this->postHelper->getImageUrl($imageName);
    }

    /**
     * @return mixed
     */
    public function getAttributesShownPostHeader()
    {
        return $this->postHelper->getAttributesShownPostHeader($this->getPost());
    }

    /**
     * @return mixed
     */
    public function getAttributeShowPostSummary()
    {
        return $this->postHelper->getAttributeShowPostSummary($this->getPost());
    }

    /**
     * @return boolean
     */
    public function isShownSummary()
    {
        foreach ($this->getAttributeShowPostSummary() as $attribute) {
            // If only one attribute has value, than return True
            if ($this->isShowAttribute($this->getPost(), $attribute->getAttributeCode())) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return mixed
     */
    public function getAttributeShownPostContent()
    {
        return $this->postHelper->getAttributeShownPostContent($this->getPost());
    }


    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        $post = $this->getPost();
        $this->pageConfig->getTitle()->set(__($post->getMetaTitle()));
        $this->pageConfig->setKeywords($post->getMetaKeywords());
        $this->pageConfig->setDescription($post->getMetaSearchSnippet());
        $this->pageConfig->addRemotePageAsset(
            $this->getPostUrl($post),
            'canonical',
            ['attributes' => ['rel' => 'canonical']]
        );
        return $this;
    }

    /**
     * @param $post
     * @param $attrCode
     * @return mixed
     */
    public function getAttributeValue($post, $attrCode)
    {
        return $this->postHelper->getAttributeValue($post, $attrCode);
    }

    /**
     * @param $post
     * @param $attrCode
     * @return bool
     */
    public function isShowAttribute($post, $attrCode)
    {
        $attributeValue = $post->getResource()->getAttribute($attrCode)->getFrontend()->getValue($post);
        // Attribute Boolean
        if(is_object($attributeValue)) {
            return $attributeValue->getText() !== 'No';
        }
        return $attributeValue !== '' && $attributeValue !== false && $attributeValue !== null;
    }

    public function getRelatedProduct()
    {
        $post = $this->getPost();
        $post->loadRelatedProductId();
        $relatedProduct = $post->getData('product_id');
        $result = $this->productFactory->create()->getCollection()->addFieldToSelect('*')->addFieldToFilter('entity_id',['in'=>$relatedProduct]);

        return $result->getItems();
    }

    public function getRelatedPost()
    {
        $post = $this->getPost();
        $post->loadRelatedPostId();
        $relatedPost = $post->getData('related_post_id');

        $result = $this->postFactory->create()->getCollection()->addFieldToSelect('*')->addFieldToFilter('entity_id',['in'=>$relatedPost]);

        return $result->getItems();
    }

    public function getPostUrl($post)
    {
        $postTypeUrl = $this->postTypeFactory->create()->load($post->getTypeId())->getPageUrl();
        $postUrl = $post->getData('identifier');
        $url = $postTypeUrl . '/' . $postUrl;
        return $this->getUrl($url);
    }

    public function getRelatedVendor()
    {
        $post = $this->getPost();
        $post->loadRelatedVendorId();
        $relatedVendor = $post->getData('related_vendor_id');
        $result = $this->vendorFactory->create()->getCollection()->addFieldToSelect('*')->addFieldToFilter('entity_id',['in'=>$relatedVendor]);

        return $result->getItems();
    }

    public function getVendorImage($vendorId)
    {
        try {
            $vendor = $this->_vendorRepository->getById($vendorId);
            if ($vendor) {
                return $this->_vendorMedia->getVendorLogoUrl($vendor);
            }
        } catch (\Exception $exception) {
            $this->_logger->debug($exception->getMessage());
        }
        return "";
    }

    public function getProductImageUrl($product)
    {
        return $this->_imageHelper
            ->init($product, 'product_base_image')
            ->getUrl();
    }

    public function getCurrencySymbol()
    {
        return $this->_storeManager->getStore()->getBaseCurrency()->getCurrencySymbol();
    }

    /**
     * @param $vendorId
     * @return string
     */
    public function getVendorName($vendorId){
        $vendor = $this->postHelper->getVendorById($vendorId);
        if(!empty($vendor)){
            return $vendor->getData('name');
        }
        return '';
    }

    /**
     * @param \Omnyfy\Vendor\Model\Vendor $vendor
     * @return array
     */
    public function getVendorData($vendor)
    {
        $this->_logger->debug("get vendor attributes for vendor" . $vendor->getId());
        try {
            $vendorTypeId = $vendor->getTypeId();
            $vendorType = $this->_vendorTypeRepository->getById($vendorTypeId, true);

            $data = [];

            if (!$vendorType->getSearchBy()) {
                $this->_logger->debug("Search by ");
                $getVendorAttributeSetId = $vendorType->getVendorAttributeSetId();

                /** @var \Magento\Framework\Api\SearchCriteria $searchCriteria */
                $searchCriteria = $this->_searchCriteriaBuilder->addFilter('attribute_set_id', $getVendorAttributeSetId);
                $attributes = $this->_vendorMetadataService->getList($searchCriteria->create())->getItems();

                /** @var \Omnyfy\Vendor\Api\Data\VendorAttributeInterface $attribute */
                foreach ($attributes as $attribute) {

                    if ($attribute->getIsVisibleOnFront() && $attribute->getUsedInListing()) {
                        $data[$attribute->getAttributeId()]['id'] = $attribute->getAttributeId();
                        $data[$attribute->getAttributeId()]['code'] = $attribute->getAttributeCode();
                        $data[$attribute->getAttributeId()]['label'] = $attribute->getDefaultFrontendLabel();
                        $data[$attribute->getAttributeId()]['type'] = $attribute->getFrontendInput();

                        if ($vendor) {
                            $customerAttribute = $vendor->getData($attribute->getAttributeCode());
                            if ($customerAttribute) {
                                $data[$attribute->getAttributeId()]['data'] = $vendor->getResource()->getAttribute($attribute)->getFrontEnd()->getValue($vendor);

                                if ($attribute->getFrontendInput() == "multiselect") {
                                    $data[$attribute->getAttributeId()]['data'] =
                                        explode(",", $vendor->getResource()->getAttribute($attribute)->getFrontEnd()->getValue($vendor));
                                }
                            }
                        }
                    }
                }
            }

            return $data;
        } catch (\Exception $exception) {
            $this->_logger->debug($exception->getMessage());
            return [];
        }
    }

    public function getGoogleMapApiKey()
    {
        return $this->scopeConfig->getValue(self::XML_PATH_GOOGLE_MAP_API_KEY);
    }

    public function getLocation()
    {
        return str_replace(' ', '+', $this->getPost()->getAddressFull());
    }

    public function addressIsValid(){
        return $this->getPost()->getData('address_is_valid');
    }

    public function getLocationData($field)
    {
        if($this->addressIsValid()) {
            return $this->getPost()->getData($field);
        } else {
            $customFiled = 'custom_' . $field;
            return $this->getPost()->getData($customFiled) ?: $this->getPost()->getData($field);
        }
    }

    /**
     * Convert to current store timezone
     * @return datetime
     */
    public function formatDateTime($dateTime, $format) {
        return $this->postHelper->formatDateTime($dateTime, $format);
    }

    /**
     * Read Magezon Page Builder Content
     */
    public function getPostContent()
    {
        $content = $this->getPost()->getData('content');
        return $this->magezonHelperData->filter($content);
    }
}
