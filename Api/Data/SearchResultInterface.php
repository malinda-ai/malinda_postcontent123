<?php
/**
 * Search Result Data Interface
 */
namespace Omnyfy\ContentPosts\Api\Data;

/**
 * Interface SearchResultInterface
 */
interface SearchResultInterface
{
    const QUERY = 'query';
    const TOTAL_COUNT = 'total_count';
    const SEARCH_TIME = 'search_time';
    const POSTS = 'posts';
    const CATEGORIES = 'categories';
    const SUGGESTIONS = 'suggestions';
    const FILTERS = 'filters';

    /**
     * Get search query
     *
     * @return string
     */
    public function getQuery();

    /**
     * Set search query
     *
     * @param string $query
     * @return $this
     */
    public function setQuery($query);

    /**
     * Get total count of results
     *
     * @return int
     */
    public function getTotalCount();

    /**
     * Set total count of results
     *
     * @param int $count
     * @return $this
     */
    public function setTotalCount($count);

    /**
     * Get search execution time in seconds
     *
     * @return float
     */
    public function getSearchTime();

    /**
     * Set search execution time
     *
     * @param float $time
     * @return $this
     */
    public function setSearchTime($time);

    /**
     * Get matching posts
     *
     * @return \Omnyfy\ContentPosts\Api\Data\PostSearchResultInterface[]
     */
    public function getPosts();

    /**
     * Set matching posts
     *
     * @param \Omnyfy\ContentPosts\Api\Data\PostSearchResultInterface[] $posts
     * @return $this
     */
    public function setPosts(array $posts);

    /**
     * Get matching categories
     *
     * @return \Omnyfy\ContentPosts\Api\Data\CategorySearchResultInterface[]
     */
    public function getCategories();

    /**
     * Set matching categories
     *
     * @param \Omnyfy\ContentPosts\Api\Data\CategorySearchResultInterface[] $categories
     * @return $this
     */
    public function setCategories(array $categories);

    /**
     * Get search suggestions
     *
     * @return \Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface[]
     */
    public function getSuggestions();

    /**
     * Set search suggestions
     *
     * @param \Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface[] $suggestions
     * @return $this
     */
    public function setSuggestions(array $suggestions);

    /**
     * Get available filters
     *
     * @return \Omnyfy\ContentPosts\Api\Data\SearchFilterInterface[]
     */
    public function getFilters();

    /**
     * Set available filters
     *
     * @param \Omnyfy\ContentPosts\Api\Data\SearchFilterInterface[] $filters
     * @return $this
     */
    public function setFilters(array $filters);
}