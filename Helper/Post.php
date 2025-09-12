<?php

namespace Omnyfy\ContentPosts\Helper;

use Magento\Backend\Model\Session as BackendSession;
use Magento\Framework\App\Helper\AbstractHelper;
use Omnyfy\ContentPosts\Model\Config\Source\PostStatus;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Directory\Model\CurrencyFactory;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

class Post extends AbstractHelper
{
    protected $resource;

    protected $postFactory;

    protected $postTypeFactory;

    protected $postCollectionFactory;

    protected $request;
    /**
     * @var BackendSession
     */
    private $session;
    /**
     * @var StoreManagerInterface
     */
    private $storeConfig;

    /**
     * @var CurrencyFactory
     */
    private $currencyCode;

    protected $localeDate;

    public function __construct(
        TimezoneInterface $localeDate,
        \Magento\Framework\App\Helper\Context                      $context,
        \Magento\Framework\App\ResourceConnection                  $resource,
        \Omnyfy\ContentPosts\Model\PostFactory                     $postFactory,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Omnyfy\ContentPosts\Model\PostTypeFactory                 $postTypeFactory,
        \Magento\Framework\App\Request\Http                        $request,
        BackendSession $session,
        StoreManagerInterface $storeConfig,
        CurrencyFactory $currencyFactory
    )
    {
        $this->localeDate = $localeDate;
        $this->resource = $resource;
        $this->postFactory = $postFactory;
        $this->postCollectionFactory = $postCollectionFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->request = $request;
        $this->session = $session;
        $this->storeConfig = $storeConfig;
        $this->currencyCode = $currencyFactory->create();
        parent::__construct($context);
    }

    public function getPostCollectionByTypeId($typeId){
        return $this->postCollectionFactory->create()->addFilterActivePost()->addFieldToFilter('type_id', ['eq' => $typeId]);
    }

    public function getPostCollectionWithAttributeCodeByTypeId($typeId, $attributeCode){
        return $this->postCollectionFactory->create()
            ->addFilterActivePost()
            ->addFieldToFilter('type_id', ['eq' => $typeId])
            ->addAttributeToSelect($attributeCode);
    }

    public function getPostTypeByTypeId($typeId){
        return $this->postTypeFactory->create()->load($typeId);
    }


    /**
     * @param $categoryId
     * @return array
     */
    public function getCollectionPostByCategory($categoryId)
    {
        $connection = $this->resource->getConnection();
        $table = $connection->getTableName('omnyfy_post_post_category');
        $query = $connection->select()->from($table,'post_id')->where('category_id = ?', $categoryId);
        $arryPost = $connection->fetchCol($query);
        return $arryPost;
    }

    public function getShowPostStatus($postTypeId, $save = false, $status = false){
        $postType = $this->getPostTypeByTypeId($postTypeId);
        $isApprovalRequired = $postType->getData('is_approval_required');
        $vendorInfo = $this->session->getVendorInfo();
        if(!$save) {
            return empty($vendorInfo) && $postType->getData('is_approval_required');
        }else {
            if($isApprovalRequired){
                return empty($vendorInfo) ? $status : PostStatus::PENDING_APPROVAL;
            }
            else {
                return PostStatus::PUBLISHED;
            }
        }
    }

    /**
     * @return string
     */
    public function getSymbol()
    {
        $currentCurrency = $this->storeConfig->getStore()->getCurrentCurrencyCode();
        $currency = $this->currencyCode->load($currentCurrency);
        return $currency->getCurrencySymbol();
    }

    public function getDateFormatByLocale() {
        $storeTimeZone = $this->getConfig('general/locale/code');
        $formatter =  new \IntlDateFormatter($storeTimeZone,
            \IntlDateFormatter::SHORT, \IntlDateFormatter::SHORT);
        $pattern = $formatter->getPattern();
        $dateFormat = explode(",", $pattern);
        if(isset($dateFormat[0])) {
            return $dateFormat[0];
        }
        return 'dd/M/Y';

    }

    public function getConfig($path)
    {
        return $this->scopeConfig->getValue($path, \Magento\Store\Model\ScopeInterface::SCOPE_STORE);
    }

}
