<?php
/**
 * Search API Interface for Content Posts
 * Provides real-time search functionality
 */
namespace Omnyfy\ContentPosts\Api;

/**
 * Interface SearchInterface
 */
interface SearchInterface
{
    /**
     * Perform real-time search with suggestions
     *
     * @param string $query Search query
     * @param int $limit Maximum number of results
     * @param int $storeId Store ID
     * @return \Omnyfy\ContentPosts\Api\Data\SearchResultInterface
     */
    public function search($query, $limit = 10, $storeId = null);

    /**
     * Get search suggestions
     *
     * @param string $query Search query
     * @param int $limit Maximum number of suggestions
     * @param int $storeId Store ID
     * @return \Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface[]
     */
    public function getSuggestions($query, $limit = 5, $storeId = null);

    /**
     * Get popular search terms
     *
     * @param int $limit Maximum number of terms
     * @param int $storeId Store ID
     * @return string[]
     */
    public function getPopularSearchTerms($limit = 10, $storeId = null);

    /**
     * Get recent searches for user
     *
     * @param string $sessionId Session identifier
     * @param int $limit Maximum number of recent searches
     * @return string[]
     */
    public function getRecentSearches($sessionId, $limit = 5);

    /**
     * Save search query for analytics
     *
     * @param string $query Search query
     * @param int $resultsCount Number of results returned
     * @param string $sessionId Session identifier
     * @param int $storeId Store ID
     * @return bool
     */
    public function saveSearchQuery($query, $resultsCount, $sessionId, $storeId = null);
}