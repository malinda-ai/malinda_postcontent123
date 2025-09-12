<?php

namespace Omnyfy\ContentPosts\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory as PostCollectionFactory;
use Omnyfy\ContentPosts\Model\Config\Source\PostStatus;
use Omnyfy\ContentPosts\Helper\Data as PostHelper;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;

class Search extends AbstractHelper
{
    const DEFAULT_PAGE_SIZE = 10;
    const MAX_PAGE_SIZE = 50;

    /**
     * @var PostCollectionFactory
     */
    protected $postCollectionFactory;

    /**
     * @var PostHelper
     */
    protected $postHelper;

    /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;

    /**
     * @var SortOrderBuilder
     */
    protected $sortOrderBuilder;

    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    protected $dateTime;

    /**
     * Search constructor.
     * @param Context $context
     * @param PostCollectionFactory $postCollectionFactory
     * @param PostHelper $postHelper
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param SortOrderBuilder $sortOrderBuilder
     * @param \Magento\Framework\Stdlib\DateTime\DateTime $dateTime
     */
    public function __construct(
        Context $context,
        PostCollectionFactory $postCollectionFactory,
        PostHelper $postHelper,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        \Magento\Framework\Stdlib\DateTime\DateTime $dateTime
    ) {
        parent::__construct($context);
        $this->postCollectionFactory = $postCollectionFactory;
        $this->postHelper = $postHelper;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->dateTime = $dateTime;
    }

    /**
     * Perform search with given parameters
     *
     * @param array $searchParams
     * @return array
     */
    public function search($searchParams)
    {
        $query = $searchParams['q'] ?? '';
        $page = max(1, (int)($searchParams['page'] ?? 1));
        $pageSize = min(self::MAX_PAGE_SIZE, max(1, (int)($searchParams['page_size'] ?? self::DEFAULT_PAGE_SIZE)));
        $categoryId = $searchParams['category_id'] ?? null;
        $postTypeId = $searchParams['post_type_id'] ?? null;
        $sortBy = $searchParams['sort_by'] ?? 'relevance';

        $collection = $this->postCollectionFactory->create();
        
        // Add basic filters
        $this->applyBasicFilters($collection);
        
        // Apply search query
        if (!empty($query)) {
            $this->applySearchQuery($collection, $query);
        }
        
        // Apply category filter
        if ($categoryId) {
            $collection->addFieldToFilter('category_id', $categoryId);
        }
        
        // Apply post type filter
        if ($postTypeId) {
            $collection->addFieldToFilter('type_id', $postTypeId);
        }
        
        // Apply customer group visibility
        $this->applyCustomerGroupFilter($collection);
        
        // Apply sorting
        $this->applySorting($collection, $sortBy, !empty($query));
        
        // Get total count before pagination
        $totalCount = $collection->getSize();
        
        // Apply pagination
        $collection->setPageSize($pageSize);
        $collection->setCurPage($page);
        
        $results = [];
        foreach ($collection as $post) {
            $results[] = $this->formatSearchResult($post, $query);
        }

        return [
            'items' => $results,
            'total_count' => $totalCount,
            'page' => $page,
            'page_size' => $pageSize,
            'total_pages' => ceil($totalCount / $pageSize)
        ];
    }

    /**
     * Apply basic filters to collection
     *
     * @param $collection
     */
    protected function applyBasicFilters($collection)
    {
        $collection->addFieldToFilter('is_enable', 1);
        $collection->addFieldToFilter('post_status', PostStatus::PUBLISHED);
        
        // Filter by current date for closing_date
        $now = $this->dateTime->gmtDate('Y-m-d');
        $collection->addFieldToFilter([
            ['attribute' => 'closing_date', 'null' => true],
            ['attribute' => 'closing_date', 'gteq' => $now]
        ]);
    }

    /**
     * Apply search query to collection
     *
     * @param $collection
     * @param string $query
     */
    protected function applySearchQuery($collection, $query)
    {
        $searchTerms = $this->parseSearchQuery($query);
        
        if (empty($searchTerms)) {
            return;
        }

        $searchFields = [
            'title',
            'short_content',
            'content', 
            'meta_title',
            'meta_description',
            'keywords',
            'identifier'
        ];

        $searchConditions = [];
        
        foreach ($searchTerms as $term) {
            $termConditions = [];
            foreach ($searchFields as $field) {
                $termConditions[] = ['attribute' => $field, 'like' => '%' . $term . '%'];
            }
            $searchConditions[] = $termConditions;
        }

        // Apply OR condition between fields for each term, AND condition between terms
        if (count($searchConditions) === 1) {
            $collection->addFieldToFilter($searchConditions[0]);
        } else {
            foreach ($searchConditions as $conditions) {
                $collection->addFieldToFilter($conditions);
            }
        }
    }

    /**
     * Parse search query into terms
     *
     * @param string $query
     * @return array
     */
    protected function parseSearchQuery($query)
    {
        $query = trim($query);
        if (empty($query)) {
            return [];
        }

        // Remove special characters and split by spaces
        $query = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $query);
        $terms = array_filter(array_map('trim', explode(' ', $query)));
        
        // Remove terms that are too short
        $terms = array_filter($terms, function($term) {
            return strlen($term) >= 2;
        });

        return array_unique($terms);
    }

    /**
     * Apply customer group visibility filter
     *
     * @param $collection
     */
    protected function applyCustomerGroupFilter($collection)
    {
        // Get enabled post types that are visible for current customer group
        $enabledTypeIds = [];
        $postTypeCollection = $this->postHelper->getPostTypesAssignToVendor();
        
        foreach ($postTypeCollection as $postType) {
            if ($this->postHelper->isVisiableCustomerGroupInPostType($postType->getTypeId())) {
                $enabledTypeIds[] = $postType->getTypeId();
            }
        }
        
        if (!empty($enabledTypeIds)) {
            $collection->addFieldToFilter('type_id', ['in' => $enabledTypeIds]);
        } else {
            // If no post types are visible, return empty collection
            $collection->addFieldToFilter('post_id', ['eq' => -1]);
        }
    }

    /**
     * Apply sorting to collection
     *
     * @param $collection
     * @param string $sortBy
     * @param bool $hasQuery
     */
    protected function applySorting($collection, $sortBy, $hasQuery = false)
    {
        switch ($sortBy) {
            case 'date_desc':
                $collection->setOrder('publish_date', 'DESC');
                break;
            case 'date_asc':
                $collection->setOrder('publish_date', 'ASC');
                break;
            case 'title_asc':
                $collection->setOrder('title', 'ASC');
                break;
            case 'title_desc':
                $collection->setOrder('title', 'DESC');
                break;
            case 'relevance':
            default:
                if ($hasQuery) {
                    // When searching, prioritize by publish date descending
                    $collection->setOrder('publish_date', 'DESC');
                } else {
                    $collection->setOrder('publish_date', 'DESC');
                }
                break;
        }
    }

    /**
     * Format search result item
     *
     * @param $post
     * @param string $query
     * @return array
     */
    protected function formatSearchResult($post, $query = '')
    {
        $postType = $this->postHelper->getPostTypeById($post->getTypeId());
        
        $result = [
            'id' => $post->getId(),
            'title' => $this->highlightText($post->getTitle(), $query),
            'short_content' => $this->highlightText($this->truncateText($post->getShortContent(), 150), $query),
            'content_preview' => $this->highlightText($this->truncateText(strip_tags($post->getContent()), 200), $query),
            'publish_date' => $post->getPublishDate(),
            'formatted_date' => $this->postHelper->formatDateTime($post->getPublishDate(), 'M j, Y'),
            'url' => $this->postHelper->getPostUrl($post->getTypeId(), $post),
            'post_type' => [
                'id' => $post->getTypeId(),
                'name' => $postType ? $postType->getTypeName() : ''
            ],
            'vendor_id' => $post->getVendorId()
        ];

        // Add image if available
        if ($post->getPhoto()) {
            $result['image_url'] = $this->postHelper->getPhotoUrl($post->getPhoto());
        }

        // Add category information if available
        if ($post->getCategoryId()) {
            $category = $this->postHelper->getCategory($post->getCategoryId());
            $result['category'] = [
                'id' => $category->getId(),
                'name' => $category->getName()
            ];
        }

        return $result;
    }

    /**
     * Highlight search terms in text
     *
     * @param string $text
     * @param string $query
     * @return string
     */
    protected function highlightText($text, $query)
    {
        if (empty($query) || empty($text)) {
            return $text;
        }

        $terms = $this->parseSearchQuery($query);
        
        foreach ($terms as $term) {
            $pattern = '/(' . preg_quote($term, '/') . ')/i';
            $text = preg_replace($pattern, '<mark>$1</mark>', $text);
        }

        return $text;
    }

    /**
     * Truncate text to specified length
     *
     * @param string $text
     * @param int $length
     * @return string
     */
    protected function truncateText($text, $length)
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return mb_substr($text, 0, $length) . '...';
    }

    /**
     * Get search suggestions based on popular searches
     *
     * @param string $query
     * @return array
     */
    public function getSearchSuggestions($query)
    {
        // For now, return empty array - can be enhanced with search history
        return [];
    }

    /**
     * Get available categories for filtering
     *
     * @return array
     */
    public function getAvailableCategories()
    {
        $categories = [];
        $categoryCollection = $this->postHelper->categoryCollectionFactory->create();
        
        foreach ($categoryCollection as $category) {
            $categories[] = [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'url' => $category->getCategoryUrl()
            ];
        }
        
        return $categories;
    }

    /**
     * Get available post types for filtering
     *
     * @return array
     */
    public function getAvailablePostTypes()
    {
        $postTypes = [];
        $postTypeCollection = $this->postHelper->getPostTypesAssignToVendor();
        
        foreach ($postTypeCollection as $postType) {
            if ($this->postHelper->isVisiableCustomerGroupInPostType($postType->getTypeId())) {
                $postTypes[] = [
                    'id' => $postType->getTypeId(),
                    'name' => $postType->getTypeName(),
                    'url' => $postType->getPageUrl()
                ];
            }
        }
        
        return $postTypes;
    }
}