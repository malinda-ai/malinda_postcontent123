<?php

namespace Omnyfy\ContentPosts\Model;

use \Omnyfy\ContentPosts\Api\Data\PostTypeInterface;
use \Omnyfy\ContentPosts\Model\PostType\Config\Sort as SortConfig;

class PostType extends \Magento\Framework\Model\AbstractModel implements PostTypeInterface
{
    const CACHE_TAG = 'omnyfy_post_type';

    protected $_eventPrefix = 'omnyfy_post_type';
    /**
     * @var \Magento\Framework\App\Request\Http
     */
    protected $request;
    /**
     * @var SortConfig
     */
    private $sortConfig;

    public function __construct(
        SortConfig $sortConfig,
        \Magento\Framework\App\Request\Http $request,
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ){
        $this->sortConfig = $sortConfig;
        $this->request = $request;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    protected function _construct()
    {
        $this->_init('Omnyfy\ContentPosts\Model\Resource\PostType');
    }

    public function getTypeName()
    {
        return $this->getData(self::TYPE_NAME);
    }

    public function setTypeName($name)
    {
        return $this->setData(self::TYPE_NAME, $name);
    }

    public function getPageUrl()
    {
        return $this->getData(self::PAGE_URL);
    }

    public function setPageUrl($url)
    {
        return $this->setData(self::PAGE_URL, $url);
    }

    public function getPostAttributeSetId()
    {
        return $this->getData(self::POST_ATTR_SET_ID);
    }

    public function setPostAttributeSetId($postAttributeSetId)
    {
        return $this->setData(self::POST_ATTR_SET_ID, $postAttributeSetId);
    }

    public function getRootCategory()
    {
        return $this->getData(self::ROOT_CATEGORY);
    }

    public function setRootCategory($rootCategory)
    {
        return $this->setData(self::ROOT_CATEGORY, $rootCategory);
    }

    public function getIsVendorAssignment()
    {
        return $this->getData(self::IS_VENDOR_ASSIGNMENT);
    }

    public function setIsVendorAssignment($isVendorAssignment)
    {
        return $this->setData(self::IS_VENDOR_ASSIGNMENT, $isVendorAssignment);
    }

    public function getIsEnableRelatedVendor()
    {
        return $this->getData(self::ENABLE_RELATED_VENDORS);
    }

    public function setIsEnableRelatedVendor($isEnableRelatedVendors)
    {
        return $this->setData(self::ENABLE_RELATED_VENDORS, $isEnableRelatedVendors);
    }

    public function getSortOrder()
    {
        return $this->getData(self::SORT_ORDER);
    }

    public function setSortOrder($sortOrder)
    {
        return $this->setData(self::SORT_ORDER, $sortOrder);
    }

    public function getStatus()
    {
        return $this->getData(self::STATUS);
    }

    public function setStatus($status)
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getIsVisiableCustomerGroup()
    {
        return $this->getData(self::VISIABLE_CUSTOMER_GROUP);
    }

    public function setIsVisiableCustomerGroup($visiableCustomerGroup)
    {
        return $this->setData(self::VISIABLE_CUSTOMER_GROUP, $visiableCustomerGroup);
    }

    public function getLimitPostToCustomGroups()
    {
        return $this->getData(self::LIMIT_POST_TO_CUSTOMER_GROUPS);
    }

    public function setLimitPostToCustomGroups($isLimitPostToCustomGroups)
    {
        return $this->setData(self::LIMIT_POST_TO_CUSTOMER_GROUPS, $isLimitPostToCustomGroups);
    }


    /**
     * @return array[]
     */
    public function getArraySortOrder(){
        return $this->sortConfig->getArraySortOrder();
    }

    /**
     * @param $postType \Omnyfy\ContentPosts\Model\PostType
     * @return mixed
     */
    public function getCurrentSortBy($postType){
        $sortbyParam = $this->request->getParam('sortby');
        if(!$sortbyParam) {
            $sortby = $postType->getSortOrder();
            foreach($this->sortConfig->getArraySortOrder() as $data) {
                if($sortby == $data['value']) {
                    return $data['code'];
                }
            }
        }

        return $sortbyParam;
    }

}
