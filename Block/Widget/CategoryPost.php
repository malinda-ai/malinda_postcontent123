<?php

namespace Omnyfy\ContentPosts\Block\Widget;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Omnyfy\ContentPosts\Helper\Data;
use Omnyfy\ContentPosts\Helper\Post;
use Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory;
use Omnyfy\ContentPosts\Model\CategoryFactory;

class CategoryPost extends \Omnyfy\ContentPosts\Block\Widget\Post
{
    protected $_template = "widget/post-by-category.phtml";

    /**
     * @var CategoryFactory
     */
    protected CategoryFactory $categoryFactory;

    /**
     * @param Context $context
     * @param \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory
     * @param CollectionFactory $postTypeCollectionFactory
     * @param Data $postDataHelper
     * @param Post $postHelper
     * @param CategoryFactory $categoryFactory
     * @param array $data
     */

    public function __construct(
        Template\Context $context,
        \Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory $postCollectionFactory,
        CollectionFactory $postTypeCollectionFactory,
        Data $postDataHelper,
        \Omnyfy\ContentPosts\Helper\Post $postHelper,
        CategoryFactory $categoryFactory,
        array $data = []
    )
    {
        parent::__construct($context, $postCollectionFactory, $postTypeCollectionFactory, $postDataHelper, $postHelper, $data);
//        $this->setTemplate('Omnyfy_ContentPosts::widget/post-by-category.phtml');
        $this->categoryFactory = $categoryFactory;
    }

    /**
     * @return mixed
     */
    public function getPostByCategory()
    {
        $categoryId = $this->getData('post-category');
        if (!empty($categoryId)) {
            $category = $this->categoryFactory->create()->load($categoryId);
            return $category->getCategoryPosts();
        }
        return null;
    }
}
