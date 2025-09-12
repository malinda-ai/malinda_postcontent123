<?php

namespace Omnyfy\ContentPosts\Model;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\AbstractExtensibleModel;
use Omnyfy\ContentPosts\Api\Data\PostsInterface;

/**
 * Article model
 *
 * @method \Omnyfy\ContentPosts\Model\Resource\Post _getResource()
 * @method \Omnyfy\ContentPosts\Model\Resource\Post getResource()
 * @method int getStoreId()
 * @method $this setStoreId(int $value)
 */

class Post extends AbstractExtensibleModel implements IdentityInterface, PostsInterface
{

    const CACHE_TAG = 'omnyfy_post_post';
    const ENTITY = 'omnyfy_post_post';

    const CUSTOMER_GROUP_CODE = 'Post';
    const PHOTO_PATH = 'omnyfy/post';


    protected $_eventPrefix = 'omnyfy_post_post';

    protected $_eventObject = 'post';

    protected $customAttributesCodes = null;

    protected $metadataService;

    protected $interfaceAttributes = [
        PostsInterface::IS_ENABLE
    ];

    protected $_flatIndexerProcessor;

    /**
     * @var \Magento\Framework\UrlInterface
     */
    protected $_urlBuilder;

    protected $locationRepository;

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Api\ExtensionAttributesFactory $extensionFactory,
        \Magento\Framework\Api\AttributeValueFactory $customAttributeFactory,
        \Omnyfy\ContentPosts\Api\PostAttributeRepositoryInterface $metadataService,
        \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Processor $flatIndexerProcessor,
        \Magento\Framework\UrlInterface $urlBuilder,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->metadataService = $metadataService;
        parent::__construct($context, $registry, $extensionFactory, $customAttributeFactory, $resource, $resourceCollection, $data);

        $this->_flatIndexerProcessor = $flatIndexerProcessor;
        $this->_urlBuilder = $urlBuilder;

    }

    /**
     * Construct
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Omnyfy\ContentPosts\Model\Resource\Post');
    }

    /**
     * Get identities
     *
     * @return array
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    public function beforeSave()
    {
        $this->validate();
        return parent::beforeSave();
    }

    /**
     * Validate Post Data
     *
     * @todo implement full validation process with errors returning which are ignoring now
     *
     * @return array
     */
    public function validate()
    {
        $this->_eventManager->dispatch($this->_eventPrefix . '_validate_before', $this->_getEventData());
        $result = $this->_getResource()->validate($this);
        $this->_eventManager->dispatch($this->_eventPrefix . '_validate_after', $this->_getEventData());
        return $result;
    }

    /**
     * Get custom attributes codes
     *
     * @return array
     */
    protected function getCustomAttributesCodes()
    {
        if ($this->customAttributesCodes === null) {
            $this->customAttributesCodes = $this->getEavAttributesCodes($this->metadataService);
            $this->customAttributesCodes = array_diff($this->customAttributesCodes, $this->interfaceAttributes);
        }

        return $this->customAttributesCodes;
    }

    /**
     * After save
     *
     * @return $this
     */
    public function afterSave()
    {
        parent::afterSave();

        $this->_getResource()->addCommitCallback([$this, 'reindex']);

        return $this;
    }

    public function reindex()
    {
        $this->_flatIndexerProcessor->reindexRow($this->getId());
    }

    /**
     * Check if post identifier exist for specific store
     * return post id if post exists
     *
     * @param string $identifier
     * @param int $storeId
     * @return int
     */
    public function checkIdentifier($identifier, $storeId)
    {
        return $this->_getResource()->checkIdentifier($identifier, $storeId);
    }

    public function loadRelatedProductId(){
        $this->_getResource()->loadRelatedProductId($this);
        return $this;
    }

    public function loadRelatedPostId(){
        $this->_getResource()->loadRelatedPostId($this);
        return $this;
    }

    public function loadRelatedVendorId(){
        $this->_getResource()->loadRelatedVendorId($this);
        return $this;
    }

    public function getNextPost()
    {
        if (!$this->hasNextPost()) {
            $this->setNextPost(false);

            $collection = $this->getCollection()->addFieldToSelect('*')
                ->addFilterActivePost()
                ->addFieldToFilter('type_id',$this->getData('type_id'))
                ->addFieldToFilter('publish_date',['gt' => $this->getData('publish_date')])
                ->setOrder('publish_date', 'ASC');

            if ($collection->count() > 0) {
                $this->setNextPost($collection->getFirstItem());
            }
        }

        return $this->_getData('next_post');
    }

    public function getPrePost()
    {
        if (!$this->hasPrePost()) {
            $this->setPrePost(false);

            $collection = $this->getCollection()->addFieldToSelect('*')
                ->addFieldToFilter('type_id',$this->getData('type_id'))
                ->addFilterActivePost()
                ->addFieldToFilter('publish_date',['lt' => $this->getData('publish_date')])
                ->setOrder('publish_date', 'DESC');

            if ($collection->count() > 0) {
                $this->setPrePost($collection->getFirstItem());
            }
        }

        return $this->_getData('pre_post');
    }

    /**
     * Retrieve meta title
     * @return string
     */
    public function getMetaTitle() {
        $title = $this->getData('meta_title');

        return trim($title);
    }

    /**
     * Retrieve meta search snippet
     * @return string
     */
    public function getMetaSearchSnippet() {
        $snippet = $this->getData('search_snippet');

        $snippet = strip_tags($snippet);
        if (mb_strlen($snippet) > 240) {
            $snippet = mb_substr($snippet, 0, 240);
        }

        return trim($snippet);
    }

    /**
     * Retrieve meta key words
     * @return string
     */
    public function getMetaKeyWords() {
        $keywords = $this->getData('keywords');

        return trim($keywords);
    }

    /**
     * Return Attribute Set Id
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getAttributeSetId()
    {
        return $this->_getResource()->getAttributeSetId($this);
    }
}
