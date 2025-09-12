<?php

namespace Omnyfy\ContentPosts\Model;

use Omnyfy\ContentPosts\Model\Url;

/**
 * Category model
 *
 * @method \Omnyfy\ContentPosts\Model\Resource\Category _getResource()
 * @method \Omnyfy\ContentPosts\Model\Resource\Category getResource()
 * @method int getStoreId()
 * @method $this setStoreId(int $value)
 * @method string getTitle()
 * @method $this setTitle(string $value)
 * @method string getMetaKeywords()
 * @method $this setMetaKeywords(string $value)
 * @method $this setMetaDescription(string $value)
 * @method string getIdentifier()
 * @method $this setIdentifier(string $value)
 */
class Category extends \Magento\Framework\Model\AbstractModel {

    /**
     * Category's Statuses
     */
    const STATUS_ENABLED = 1;
    const STATUS_DISABLED = 0;

    const TREE_ROOT_ID = 1;

    /**
     * Prefix of model events names
     *
     * @var string
     */
    protected $_eventPrefix = 'omnyfy_contentposts_category';

    /**
     * Parameter name in event
     *
     * In observe method you can use $observer->getEvent()->getObject() in this case
     *
     * @var string
     */
    protected $_eventObject = 'contentposts_category';

    /**
     * @var \Magento\Framework\UrlInterface
     */
    protected $_url;
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory
     */
    private $_postCollectionFactory;

    /**
     * @var \Omnyfy\ContentPosts\Model\CategoryFactory $categoryFactory
     */
    protected $_categoryFactory;
    
    /**
     * Initialize dependencies.
     *
     * @param \Magento\Framework\Model\Context $context
     * @param \Magento\Framework\Registry $registry
     * @param \Omnyfy\ContentPosts\Model\Url $url
     * @param \Magento\Framework\Model\ResourceModel\AbstractResource $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb $resourceCollection
     * @param array $data
     */
    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        Url $url,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        \Omnyfy\ContentPosts\Model\CategoryFactory $categoryFactory,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->_url = $url;
        $this->_postCollectionFactory = $postCollectionFactory;
        $this->_categoryFactory = $categoryFactory;
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct() {
        $this->_init('Omnyfy\ContentPosts\Model\Resource\Category');
    }

    /**
     * Retrieve model title
     * @param  boolean $plural
     * @return string
     */
    public function getOwnTitle($plural = false) {
        return $plural ? 'Category' : 'Categories';
    }

    /**
     * Retrieve true if category is active
     * @return boolean [description]
     */
    public function isActive() {
        return ($this->getStatus() == self::STATUS_ENABLED);
    }

    /**
     * Retrieve available category statuses
     * @return array
     */
    public function getAvailableStatuses() {
        return [self::STATUS_DISABLED => __('Disabled'), self::STATUS_ENABLED => __('Enabled')];
    }

    /**
     * Check if category identifier exist for specific store
     * return category id if category exists
     *
     * @param string $identifier
     * @param int $storeId
     * @return int
     */
    public function checkIdentifier($identifier, $storeId) {
        return $this->_getResource()->checkIdentifier($identifier, $storeId);
    }

    /**
     * Check if category identifier exist for specific store
     * return category count if matched
     *
     * @param string $identifier
     * @param int $storeId
     * @return int
     */
    public function checkIdentifierCount($identifier, $storeId) {
        return $this->_getResource()->checkIdentifierCount($identifier, $storeId);
    }

    /**
     * Retrieve parent category ids
     * @return array
     */
    public function getParentIds() {
        $k = 'parent_ids';
        if (!$this->hasData($k)) {
            $this->setData($k, $this->getPath() ? explode('/', $this->getPath()) : []
            );
        }

        return $this->getData($k);
    }

    /**
     * @return int|mixed
     */
    public function getParentId() {
        $parentIds = $this->getParentIds();
        if ($parentIds) {
            return $parentIds[count($parentIds) - 1];
        }

        return 0;
    }

    /**
     * Retrieve parent category
     * @return self || false
     */
    public function getParentCategory() {
        $k = 'parent_category';
        if (!$this->hasData($k)) {

            if ($pId = $this->getParentId()) {
                $category = clone $this;
                $category->load($pId);

                if ($category->getId()) {
                    $this->setData($k, $category);
                }
            }
        }

        if ($category = $this->getData($k)) {
            if ($category->isVisibleOnStore($this->getStoreId())) {
                return $category;
            }
        }

        return false;
    }

    /**
     * Check if current category is parent category
     * @param  self  $category
     * @return boolean
     */
    public function isParent($category) {
        if (is_object($category)) {
            $category = $category->getId();
        }

        return in_array($category, $this->getParentIds());
    }

    /**
     * Retrieve children category ids
     * @return array
     */
    public function getChildrenIds() {
        $k = 'children_ids';
        if (!$this->hasData($k)) {

            $categories = \Magento\Framework\App\ObjectManager::getInstance()
                ->create($this->_collectionName);

            $ids = [];
            foreach ($categories as $category) {
                if ($category->isParent($this)) {
                    $ids[] = $category->getId();
                }
            }

            $this->setData($k, $ids
            );
        }

        return $this->getData($k);
    }

    /**
     * Check if current category is child category
     * @param  self  $category
     * @return boolean
     */
    public function isChild($category) {
        return $category->isParent($this);
    }

    /**
     * Retrieve category depth level
     * @return int
     */
    public function getLevel() {
        return count($this->getParentIds());
    }

    public function getUrl() {
        return $this->_url->getUrlPath($this, URL::CONTROLLER_CATEGORY);
    }

    public function getCategoryUrl() {
        return $this->_url->getUrl($this, URL::CONTROLLER_CATEGORY);
    }

    /**
     * Retrieve meta title
     * @return string
     */
    public function getMetaTitle() {
        $title = $this->getData('meta_title');
        if (!$title) {
            $title = $this->getData('title');
        }

        return trim($title);
    }

    /**
     * Retrieve meta description
     * @return string
     */
    public function getMetaDescription() {
        $desc = $this->getData('meta_description');
        if (!$desc) {
            $desc = $this->getData('category_snippet');
        }

        $desc = strip_tags($desc);
        if (mb_strlen($desc) > 240) {
            $desc = mb_substr($desc, 0, 240);
        }

        return trim($desc);
    }

    /**
     * Retrieve if is visible on store
     * @return bool
     */
    public function isVisibleOnStore($storeId) {
        return $this->getIsActive() && array_intersect([0, $storeId], $this->getStoreIds());
    }

    /**
     * Retrieve category icon url
     * @return string
     */
    public function getCategoryIcon() {
        if ($file = $this->getData('category_icon')) {
            $image = $this->_url->getMediaUrl($file);
        } else {
            $image = false;
        }
        return $image;
    }

    /**
     * Retrieve category icon url
     * @return string
     */
    public function getCategoryIconFrontend() {
        if ($file = $this->getData('category_icon')) {
            $image = $this->_url->getMediaUrl($file);
        } else {
            $image = false;
        }
        $this->setData('category_icon', $image);

        return $file;
    }

    /**
     * Retrieve category icon url
     * @return string
     */
    public function getCategoryBanner() {
        if ($file = $this->getData('category_banner')) {
            $image = $this->_url->getMediaUrl($file);
        } else {
            $image = false;
        }
        $this->setData('category_banner', $image);

        return $this->getData('category_banner');
    }

    /**
     * Retrieve category icon url
     * @return string
     */
    public function getCategoryBannerFrontend() {
        if ($file = $this->getData('category_banner')) {
            $image = $this->_url->getMediaUrl($file);
        } else {
            $image = false;
        }
        $this->setData('category_banner', $image);

        return $file;
    }

    /**
     * Retrieve post related products
     * @return \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory
     */
    public function getCategoryPosts() {
        if (!$this->hasData('category_posts')) {
            $collection = $this->_postCollectionFactory->create();
            $collection->getSelect()->joinLeft(
                ['rl' => $this->getResource()->getTable('omnyfy_post_post_category')], 'e.entity_id = rl.post_id', ['position']
            )->where(
                'rl.category_id = ?', $this->getId()
            );
            $this->setData('category_posts', $collection);
        }
        return $this->getData('category_posts');
    }

    /**
     * Check if there's post assigned to this category or its sub-categories
     */
    public function isPostsAssigned($category)
    {
        /**
         * This $result is used to count if there is a post assigne:
         * $result = 0 => No posts
         * $result > 0 => There is at least a post
         */
        $result = 0;
        foreach ($category->getChildrenIds() as $id){
            $result = $this->isPostsAssigned($this->_categoryFactory->create()->load($id));
            if ($result > 0) {
                return $result;
            }
        }

        if ($category->getCategoryPosts()->getSize() > 0) {
            $result++;
        }
        return $result;
    }
}
