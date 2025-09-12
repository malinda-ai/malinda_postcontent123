<?php
/**
 * Real-time Search Service Implementation
 */
namespace Omnyfy\ContentPosts\Model\Search;

use Omnyfy\ContentPosts\Api\SearchInterface;
use Omnyfy\ContentPosts\Api\Data\SearchResultInterface;
use Omnyfy\ContentPosts\Api\Data\SearchResultInterfaceFactory;
use Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface;
use Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterfaceFactory;
use Omnyfy\ContentPosts\Model\ResourceModel\Post\CollectionFactory as PostCollectionFactory;
use Omnyfy\ContentPosts\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Session\SessionManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Class SearchService
 */
class SearchService implements SearchInterface
{
    /**
     * @var SearchResultInterfaceFactory
     */
    private $searchResultFactory;

    /**
     * @var SearchSuggestionInterfaceFactory
     */
    private $suggestionFactory;

    /**
     * @var PostCollectionFactory
     */
    private $postCollectionFactory;

    /**
     * @var CategoryCollectionFactory
     */
    private $categoryCollectionFactory;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var SessionManagerInterface
     */
    private $sessionManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var SearchAnalytics
     */
    private $searchAnalytics;

    /**
     * @var SearchIndexer
     */
    private $searchIndexer;

    /**
     * Constructor
     */
    public function __construct(
        SearchResultInterfaceFactory $searchResultFactory,
        SearchSuggestionInterfaceFactory $suggestionFactory,
        PostCollectionFactory $postCollectionFactory,
        CategoryCollectionFactory $categoryCollectionFactory,
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager,
        SessionManagerInterface $sessionManager,
        LoggerInterface $logger,
        SearchAnalytics $searchAnalytics,
        SearchIndexer $searchIndexer
    ) {
        $this->searchResultFactory = $searchResultFactory;
        $this->suggestionFactory = $suggestionFactory;
        $this->postCollectionFactory = $postCollectionFactory;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->sessionManager = $sessionManager;
        $this->logger = $logger;
        $this->searchAnalytics = $searchAnalytics;
        $this->searchIndexer = $searchIndexer;
    }

    /**
     * Perform real-time search with suggestions
     *
     * @param string $query
     * @param int $limit
     * @param int|null $storeId
     * @return SearchResultInterface
     */
    public function search($query, $limit = 10, $storeId = null)
    {
        $startTime = microtime(true);
        
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            // Sanitize and prepare query
            $query = $this->sanitizeQuery($query);
            if (empty($query)) {
                return $this->createEmptyResult($query, microtime(true) - $startTime);
            }

            // Create search result object
            $searchResult = $this->searchResultFactory->create();
            $searchResult->setQuery($query);

            // Search posts using full-text search
            $posts = $this->searchPosts($query, $limit, $storeId);
            $searchResult->setPosts($posts);

            // Search categories
            $categories = $this->searchCategories($query, 5, $storeId);
            $searchResult->setCategories($categories);

            // Generate suggestions
            $suggestions = $this->generateSearchSuggestions($query, $storeId);
            $searchResult->setSuggestions($suggestions);

            // Get available filters based on search results
            $filters = $this->getSearchFilters($query, $storeId);
            $searchResult->setFilters($filters);

            // Set total count
            $totalCount = count($posts) + count($categories);
            $searchResult->setTotalCount($totalCount);

            // Set search time
            $searchTime = microtime(true) - $startTime;
            $searchResult->setSearchTime($searchTime);

            // Save search analytics
            $this->saveSearchQuery($query, $totalCount, $this->sessionManager->getSessionId(), $storeId);

            return $searchResult;

        } catch (\Exception $e) {
            $this->logger->error('Search error: ' . $e->getMessage(), [
                'query' => $query,
                'store_id' => $storeId,
                'exception' => $e
            ]);

            return $this->createEmptyResult($query, microtime(true) - $startTime);
        }
    }

    /**
     * Get search suggestions
     *
     * @param string $query
     * @param int $limit
     * @param int|null $storeId
     * @return SearchSuggestionInterface[]
     */
    public function getSuggestions($query, $limit = 5, $storeId = null)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $query = $this->sanitizeQuery($query);
            if (empty($query)) {
                return [];
            }

            $suggestions = [];

            // Get query suggestions (autocomplete)
            $querySuggestions = $this->getQuerySuggestions($query, $limit, $storeId);
            $suggestions = array_merge($suggestions, $querySuggestions);

            // Get category suggestions
            $categorySuggestions = $this->getCategorySuggestions($query, 3, $storeId);
            $suggestions = array_merge($suggestions, $categorySuggestions);

            // Get tag suggestions
            $tagSuggestions = $this->getTagSuggestions($query, 2, $storeId);
            $suggestions = array_merge($suggestions, $tagSuggestions);

            // Limit and sort suggestions by relevance
            usort($suggestions, function($a, $b) {
                return $b->getCount() - $a->getCount();
            });

            return array_slice($suggestions, 0, $limit);

        } catch (\Exception $e) {
            $this->logger->error('Suggestions error: ' . $e->getMessage(), [
                'query' => $query,
                'store_id' => $storeId
            ]);
            return [];
        }
    }

    /**
     * Get popular search terms
     *
     * @param int $limit
     * @param int|null $storeId
     * @return string[]
     */
    public function getPopularSearchTerms($limit = 10, $storeId = null)
    {
        return $this->searchAnalytics->getPopularTerms($limit, $storeId);
    }

    /**
     * Get recent searches for user
     *
     * @param string $sessionId
     * @param int $limit
     * @return string[]
     */
    public function getRecentSearches($sessionId, $limit = 5)
    {
        return $this->searchAnalytics->getRecentSearches($sessionId, $limit);
    }

    /**
     * Save search query for analytics
     *
     * @param string $query
     * @param int $resultsCount
     * @param string $sessionId
     * @param int|null $storeId
     * @return bool
     */
    public function saveSearchQuery($query, $resultsCount, $sessionId, $storeId = null)
    {
        return $this->searchAnalytics->saveSearchQuery($query, $resultsCount, $sessionId, $storeId);
    }

    /**
     * Search posts using full-text search
     *
     * @param string $query
     * @param int $limit
     * @param int $storeId
     * @return array
     */
    private function searchPosts($query, $limit, $storeId)
    {
        $collection = $this->postCollectionFactory->create();
        
        // Add store filter
        $collection->addStoreFilter($storeId);
        
        // Add search conditions with relevance scoring
        $collection->addFieldToFilter([
            ['attribute' => 'title', 'like' => '%' . $query . '%'],
            ['attribute' => 'post_type_excerpt', 'like' => '%' . $query . '%'],
            ['attribute' => 'content', 'like' => '%' . $query . '%'],
            ['attribute' => 'meta_keywords', 'like' => '%' . $query . '%']
        ]);

        // Add relevance scoring
        $collection->getSelect()->columns([
            'relevance' => new \Zend_Db_Expr(
                "CASE 
                    WHEN title LIKE '%" . $query . "%' THEN 100
                    WHEN post_type_excerpt LIKE '%" . $query . "%' THEN 75
                    WHEN content LIKE '%" . $query . "%' THEN 50
                    WHEN meta_keywords LIKE '%" . $query . "%' THEN 25
                    ELSE 0
                END"
            )
        ]);

        // Order by relevance and date
        $collection->getSelect()->order(['relevance DESC', 'created_at DESC']);
        
        // Limit results
        $collection->setPageSize($limit);

        return $collection->getItems();
    }

    /**
     * Search categories
     *
     * @param string $query
     * @param int $limit
     * @param int $storeId
     * @return array
     */
    private function searchCategories($query, $limit, $storeId)
    {
        $collection = $this->categoryCollectionFactory->create();
        
        // Add search conditions
        $collection->addFieldToFilter([
            ['attribute' => 'title', 'like' => '%' . $query . '%'],
            ['attribute' => 'description', 'like' => '%' . $query . '%']
        ]);

        // Limit results
        $collection->setPageSize($limit);

        return $collection->getItems();
    }

    /**
     * Generate search suggestions based on query
     *
     * @param string $query
     * @param int $storeId
     * @return SearchSuggestionInterface[]
     */
    private function generateSearchSuggestions($query, $storeId)
    {
        $suggestions = [];

        // Add "Search for..." suggestion
        $searchSuggestion = $this->suggestionFactory->create();
        $searchSuggestion->setText("Search for \"$query\"");
        $searchSuggestion->setType(SearchSuggestionInterface::TYPE_QUERY);
        $searchSuggestion->setHighlight($this->highlightQuery($query, "Search for \"$query\""));
        $suggestions[] = $searchSuggestion;

        return $suggestions;
    }

    /**
     * Get query suggestions (autocomplete)
     *
     * @param string $query
     * @param int $limit
     * @param int $storeId
     * @return SearchSuggestionInterface[]
     */
    private function getQuerySuggestions($query, $limit, $storeId)
    {
        // This would typically use a pre-built search index or external service
        // For now, return basic suggestions based on existing content
        
        $suggestions = [];
        $popularTerms = $this->getPopularSearchTerms($limit * 2, $storeId);
        
        foreach ($popularTerms as $term) {
            if (stripos($term, $query) !== false) {
                $suggestion = $this->suggestionFactory->create();
                $suggestion->setText($term);
                $suggestion->setType(SearchSuggestionInterface::TYPE_POPULAR);
                $suggestion->setHighlight($this->highlightQuery($query, $term));
                $suggestions[] = $suggestion;
                
                if (count($suggestions) >= $limit) {
                    break;
                }
            }
        }

        return $suggestions;
    }

    /**
     * Get category suggestions
     *
     * @param string $query
     * @param int $limit
     * @param int $storeId
     * @return SearchSuggestionInterface[]
     */
    private function getCategorySuggestions($query, $limit, $storeId)
    {
        $categories = $this->searchCategories($query, $limit, $storeId);
        $suggestions = [];

        foreach ($categories as $category) {
            $suggestion = $this->suggestionFactory->create();
            $suggestion->setText($category->getTitle());
            $suggestion->setType(SearchSuggestionInterface::TYPE_CATEGORY);
            $suggestion->setCategory($category->getTitle());
            $suggestion->setUrl($category->getUrl());
            $suggestion->setHighlight($this->highlightQuery($query, $category->getTitle()));
            $suggestions[] = $suggestion;
        }

        return $suggestions;
    }

    /**
     * Get tag suggestions
     *
     * @param string $query
     * @param int $limit
     * @param int $storeId
     * @return SearchSuggestionInterface[]
     */
    private function getTagSuggestions($query, $limit, $storeId)
    {
        // Implementation would depend on how tags are stored
        // This is a placeholder for tag-based suggestions
        return [];
    }

    /**
     * Get search filters based on results
     *
     * @param string $query
     * @param int $storeId
     * @return array
     */
    private function getSearchFilters($query, $storeId)
    {
        // Return available filters for search results
        // This would include categories, date ranges, authors, etc.
        return [];
    }

    /**
     * Sanitize search query
     *
     * @param string $query
     * @return string
     */
    private function sanitizeQuery($query)
    {
        // Remove special characters, trim, and limit length
        $query = trim($query);
        $query = preg_replace('/[^\w\s-]/', '', $query);
        return substr($query, 0, 100);
    }

    /**
     * Highlight query terms in text
     *
     * @param string $query
     * @param string $text
     * @return string
     */
    private function highlightQuery($query, $text)
    {
        $pattern = '/(' . preg_quote($query, '/') . ')/i';
        return preg_replace($pattern, '<mark>$1</mark>', $text);
    }

    /**
     * Create empty search result
     *
     * @param string $query
     * @param float $searchTime
     * @return SearchResultInterface
     */
    private function createEmptyResult($query, $searchTime)
    {
        $searchResult = $this->searchResultFactory->create();
        $searchResult->setQuery($query);
        $searchResult->setTotalCount(0);
        $searchResult->setSearchTime($searchTime);
        $searchResult->setPosts([]);
        $searchResult->setCategories([]);
        $searchResult->setSuggestions([]);
        $searchResult->setFilters([]);

        return $searchResult;
    }
}