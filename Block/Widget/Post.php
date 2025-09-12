<?php

namespace Omnyfy\ContentPosts\Block\Widget;

use Magento\Framework\View\Element\Template;
use Omnyfy\ContentPosts\Helper\Data;
use Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory;

class Post extends Template implements \Magento\Widget\Block\BlockInterface
{
    protected $_template = "widget/post.phtml";

    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory
     */
    protected $postCollectionFactory;

    /**
     * @var CollectionFactory
     */
    protected $postTypeCollectionFactory;

    /**
     * @var Data
     */
    protected $postDataHelper;

    /**
     * @var \Omnyfy\ContentPosts\Helper\Post
     */
    protected $postHelper;

    /**
     * @param Template\Context $context
     * @param \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory
     * @param CollectionFactory $postTypeCollectionFactory
     * @param Data $postDataHelper
     * @param \Omnyfy\ContentPosts\Helper\Post $postHelper
     * @param array $data
     */
    public function __construct(
        Template\Context $context,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        CollectionFactory $postTypeCollectionFactory,
        Data $postDataHelper,
        \Omnyfy\ContentPosts\Helper\Post $postHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->postCollectionFactory = $postCollectionFactory;
        $this->postTypeCollectionFactory = $postTypeCollectionFactory;
        $this->postDataHelper = $postDataHelper;
        $this->postHelper = $postHelper;
    }

    public function getPostTypeShowHomepage()
    {
        return $this->postTypeCollectionFactory->create()->addFieldToFilter('is_homepage_display_enable', true);
    }

    public function getPostByPostType($postType)
    {
        if(!$postType->getData('home_page_post_number')){
            return false;
        }
        $postCollection = $this->postHelper->getPostCollectionByTypeId($postType->getId());
        if ($postType->getData('is_homepage_display_featured_post')) {
            $postCollection->addFieldToFilter('is_featured_post', 1);
        }
        $postCollection->setOrder('publish_date', 'DESC');
        $postCollection->setCurPage(1);
        $postCollection->setPageSize($postType->getData('home_page_post_number'));

        return $postCollection;
    }

    /**
     * @return mixed
     */
    public function getAttribute($postType, $post)
    {
        $mode = $this->getMode($postType);
        if ($mode == 'gird') {
            $isShowInPostType = 'display_on_post_grid_tile';
        } elseif ($mode == 'list') {
            $isShowInPostType = 'display_on_post_list_tile';
        } else {
            $isShowInPostType = 'display_on_post_table';
        }
        return $this->postDataHelper->getPostAttribute($post)->addFieldToFilter($isShowInPostType, ['neq' => 0]);
    }

    public function getMode($postType)
    {
        $mode = $postType->getData('post_collection_style');
        return !empty($mode) ? $mode : 'grid';
    }

    /**
     * @param $post
     * @param $attrCode
     * @return mixed
     */
    public function getAttributeValue($post, $attrCode)
    {
        $postModel = $this->postDataHelper->getPostById($post->getId());
        return $this->postDataHelper->getAttributeValue($postModel, $attrCode);
    }

    public function formatDateTime($dateTime, $format)
    {
        return $this->postDataHelper->formatDateTime($dateTime, $format);
    }

    public function getUrlPost($postType, $post)
    {
        if (empty($postType)) {
            $postType = $this->postDataHelper->getPostTypeById($post->getTypeId());
        }
        $postTypeUrl = $postType->getPageUrl();
        $postUrl = $post->getData('identifier');
        $url = $postTypeUrl . '/' . $postUrl;
        return $this->getUrl($url);
    }

    public function getImageUrl($imageName)
    {
        return $this->postDataHelper->getImageUrl($imageName);
    }
}
