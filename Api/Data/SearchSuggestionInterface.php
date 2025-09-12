<?php
/**
 * Search Suggestion Data Interface
 */
namespace Omnyfy\ContentPosts\Api\Data;

/**
 * Interface SearchSuggestionInterface
 */
interface SearchSuggestionInterface
{
    const TEXT = 'text';
    const TYPE = 'type';
    const COUNT = 'count';
    const URL = 'url';
    const HIGHLIGHT = 'highlight';
    const CATEGORY = 'category';
    const METADATA = 'metadata';

    /**
     * Suggestion types
     */
    const TYPE_QUERY = 'query';
    const TYPE_CATEGORY = 'category';
    const TYPE_TAG = 'tag';
    const TYPE_AUTHOR = 'author';
    const TYPE_RECENT = 'recent';
    const TYPE_POPULAR = 'popular';

    /**
     * Get suggestion text
     *
     * @return string
     */
    public function getText();

    /**
     * Set suggestion text
     *
     * @param string $text
     * @return $this
     */
    public function setText($text);

    /**
     * Get suggestion type
     *
     * @return string
     */
    public function getType();

    /**
     * Set suggestion type
     *
     * @param string $type
     * @return $this
     */
    public function setType($type);

    /**
     * Get result count for this suggestion
     *
     * @return int
     */
    public function getCount();

    /**
     * Set result count
     *
     * @param int $count
     * @return $this
     */
    public function setCount($count);

    /**
     * Get URL for this suggestion
     *
     * @return string|null
     */
    public function getUrl();

    /**
     * Set URL
     *
     * @param string $url
     * @return $this
     */
    public function setUrl($url);

    /**
     * Get highlighted text (with search terms emphasized)
     *
     * @return string
     */
    public function getHighlight();

    /**
     * Set highlighted text
     *
     * @param string $highlight
     * @return $this
     */
    public function setHighlight($highlight);

    /**
     * Get category for this suggestion
     *
     * @return string|null
     */
    public function getCategory();

    /**
     * Set category
     *
     * @param string $category
     * @return $this
     */
    public function setCategory($category);

    /**
     * Get additional metadata
     *
     * @return array
     */
    public function getMetadata();

    /**
     * Set additional metadata
     *
     * @param array $metadata
     * @return $this
     */
    public function setMetadata(array $metadata);
}