<?php

namespace Omnyfy\ContentPosts\Api\Data;

interface PostTypeInterface
{
    const TYPE_NAME = 'type_name';
    const PAGE_URL = 'page_url';

    const POST_ATTR_SET_ID = 'attribute_set_id';
    const ROOT_CATEGORY = 'root_category';
    const IS_VENDOR_ASSIGNMENT = 'is_vendor_assignment_enabled';
    const ENABLE_RELATED_VENDORS = 'enable_related_vendors';
    const SORT_ORDER = 'sort_order';
    const STATUS = 'status';
    const VISIABLE_CUSTOMER_GROUP = 'visiable_customer_group_id';
    const LIMIT_POST_TO_CUSTOMER_GROUPS = 'limit_post_to_customer_groups';
    /**
     * @return int|null
     */
    public function getId();

    /**
     * @param int $id
     * @return $this
     */
    public function setId($id);

    /**
     * @return string|null
     */
    public function getTypeName();

    /**
     * @param string $name
     * @return $this
     */
    public function setTypeName($name);

    /**
     * @return string|null
     */
    public function getPageUrl();

    /**
     * @param string $url
     * @return $this
     */
    public function setPageUrl($url);


    public function getPostAttributeSetId();

    /**
     * @param int $postAttributeSetId
     * @return $this
     */
    public function setPostAttributeSetId($postAttributeSetId);

    /**
     * @return mixed
     */
    public function getRootCategory();

    /**
     * @param int $rootCategory
     * @return $this
     */
    public function setRootCategory($rootCategory);

    /**
     * @return boolean
     */
    public function getIsVendorAssignment();

    /**
     * @param boolean $isAssignVendor
     * @return $this
     */
    public function setIsVendorAssignment($isAssignVendor);

    /**
     * @return boolean
     */
    public function getIsEnableRelatedVendor();

    /**
     * @param boolean $isEnableRelatedVendors
     * @return $this
     */
    public function setIsEnableRelatedVendor($isEnableRelatedVendors);

    /**
     * @return int
     */
    public function getSortOrder();

    /**
     * @param int $sortOrder
     * @return $this
     */
    public function setSortOrder($sortOrder);

    /**
     * @return int
     */
    public function getStatus();

    /**
     * @param int $status
     * @return $this
     */
    public function setStatus($status);

    /**
     * @return string
     */
    public function getIsVisiableCustomerGroup();

    /**
     * @param string $visiableCustomerGroup
     * @return $this
     */
    public function setIsVisiableCustomerGroup($visiableCustomerGroup);

    /**
     * @return int
     */
    public function getLimitPostToCustomGroups();

    /**
     * @param int $status
     * @return $this
     */
    public function setLimitPostToCustomGroups($isLimitPostToCustomGroups);


}
