<?php
/**
 * Search Suggestion Data Model
 */
namespace Omnyfy\ContentPosts\Model\Search;

use Omnyfy\ContentPosts\Api\Data\SearchSuggestionInterface;
use Magento\Framework\DataObject;

/**
 * Class SearchSuggestion
 */
class SearchSuggestion extends DataObject implements SearchSuggestionInterface
{
    /**
     * Get suggestion text
     *
     * @return string
     */
    public function getText()
    {
        return $this->getData(self::TEXT);
    }

    /**
     * Set suggestion text
     *
     * @param string $text
     * @return $this
     */
    public function setText($text)
    {
        return $this->setData(self::TEXT, $text);
    }

    /**
     * Get suggestion type
     *
     * @return string
     */
    public function getType()
    {
        return $this->getData(self::TYPE);
    }

    /**
     * Set suggestion type
     *
     * @param string $type
     * @return $this
     */
    public function setType($type)
    {
        return $this->setData(self::TYPE, $type);
    }

    /**
     * Get result count for this suggestion
     *
     * @return int
     */
    public function getCount()
    {
        return (int)$this->getData(self::COUNT);
    }

    /**
     * Set result count
     *
     * @param int $count
     * @return $this
     */
    public function setCount($count)
    {
        return $this->setData(self::COUNT, (int)$count);
    }

    /**
     * Get URL for this suggestion
     *
     * @return string|null
     */
    public function getUrl()
    {
        return $this->getData(self::URL);
    }

    /**
     * Set URL
     *
     * @param string $url
     * @return $this
     */
    public function setUrl($url)
    {
        return $this->setData(self::URL, $url);
    }

    /**
     * Get highlighted text (with search terms emphasized)
     *
     * @return string
     */
    public function getHighlight()
    {
        return $this->getData(self::HIGHLIGHT) ?: $this->getText();
    }

    /**
     * Set highlighted text
     *
     * @param string $highlight
     * @return $this
     */
    public function setHighlight($highlight)
    {
        return $this->setData(self::HIGHLIGHT, $highlight);
    }

    /**
     * Get category for this suggestion
     *
     * @return string|null
     */
    public function getCategory()
    {
        return $this->getData(self::CATEGORY);
    }

    /**
     * Set category
     *
     * @param string $category
     * @return $this
     */
    public function setCategory($category)
    {
        return $this->setData(self::CATEGORY, $category);
    }

    /**
     * Get additional metadata
     *
     * @return array
     */
    public function getMetadata()
    {
        return $this->getData(self::METADATA) ?: [];
    }

    /**
     * Set additional metadata
     *
     * @param array $metadata
     * @return $this
     */
    public function setMetadata(array $metadata)
    {
        return $this->setData(self::METADATA, $metadata);
    }
}