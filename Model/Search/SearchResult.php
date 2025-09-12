<?php
/**
 * Search Result Data Model
 */
namespace Omnyfy\ContentPosts\Model\Search;

use Omnyfy\ContentPosts\Api\Data\SearchResultInterface;
use Magento\Framework\DataObject;

/**
 * Class SearchResult
 */
class SearchResult extends DataObject implements SearchResultInterface
{
    /**
     * Get search query
     *
     * @return string
     */
    public function getQuery()
    {
        return $this->getData(self::QUERY);
    }

    /**
     * Set search query
     *
     * @param string $query
     * @return $this
     */
    public function setQuery($query)
    {
        return $this->setData(self::QUERY, $query);
    }

    /**
     * Get total count of results
     *
     * @return int
     */
    public function getTotalCount()
    {
        return (int)$this->getData(self::TOTAL_COUNT);
    }

    /**
     * Set total count of results
     *
     * @param int $count
     * @return $this
     */
    public function setTotalCount($count)
    {
        return $this->setData(self::TOTAL_COUNT, (int)$count);
    }

    /**
     * Get search execution time in seconds
     *
     * @return float
     */
    public function getSearchTime()
    {
        return (float)$this->getData(self::SEARCH_TIME);
    }

    /**
     * Set search execution time
     *
     * @param float $time
     * @return $this
     */
    public function setSearchTime($time)
    {
        return $this->setData(self::SEARCH_TIME, (float)$time);
    }

    /**
     * Get matching posts
     *
     * @return \Omnyfy\ContentPosts\Api\Data\PostSearchResultInterface[]
     */
    public function getPosts()
    {
        return $this->getData(self::POSTS) ?: [];
    }

    /**
     * Set matching posts
     *
     * @param \Omnyfy\ContentPosts\Api\Data\PostSearchResultInterface[] $posts
     * @return $this
     */
    public function setPosts(array $posts)
    {
        return $this->setData(self::POSTS, $posts);
    }

    /**
     * Get matching categories
     *
     * @return \Omnyfy\ContentPosts\Api\Data\CategorySearchResultInterface[]
     */
    public function getCategories()
    {
        return $this->getData(self::CATEGORIES) ?: [];
    }

    /**
     * Set matching categories
     *
     * @param \Omnyfy\ContentPosts\Api\Data\CategorySearchResultInterface[] $categories
     * @return $this
     */
    public function setCategories(array $categories)
    {
        return $this->setData(self::CATEGORIES, $categories);
    }

    /**
     * Get search suggestions
     *
     * @return \Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface[]
     */
    public function getSuggestions()
    {
        return $this->getData(self::SUGGESTIONS) ?: [];
    }

    /**
     * Set search suggestions
     *
     * @param \Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface[] $suggestions
     * @return $this
     */
    public function setSuggestions(array $suggestions)
    {
        return $this->setData(self::SUGGESTIONS, $suggestions);
    }

    /**
     * Get available filters
     *
     * @return \Omnyfy\ContentPosts\Api\Data\SearchFilterInterface[]
     */
    public function getFilters()
    {
        return $this->getData(self::FILTERS) ?: [];
    }

    /**
     * Set available filters
     *
     * @param \Omnyfy\ContentPosts\Api\Data\SearchFilterInterface[] $filters
     * @return $this
     */
    public function setFilters(array $filters)
    {
        return $this->setData(self::FILTERS, $filters);
    }
}