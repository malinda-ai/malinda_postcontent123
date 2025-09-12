<?php

namespace Omnyfy\ContentPosts\Model;

use Omnyfy\ContentPosts\Api\Data\SearchResultInterface;
use Magento\Framework\Model\AbstractModel;

class SearchResult extends AbstractModel implements SearchResultInterface
{
    /**
     * Get search result items
     *
     * @return array
     */
    public function getItems()
    {
        return $this->getData(self::ITEMS) ?: [];
    }

    /**
     * Set search result items
     *
     * @param array $items
     * @return $this
     */
    public function setItems($items)
    {
        return $this->setData(self::ITEMS, $items);
    }

    /**
     * Get total count
     *
     * @return int
     */
    public function getTotalCount()
    {
        return (int)$this->getData(self::TOTAL_COUNT);
    }

    /**
     * Set total count
     *
     * @param int $totalCount
     * @return $this
     */
    public function setTotalCount($totalCount)
    {
        return $this->setData(self::TOTAL_COUNT, $totalCount);
    }

    /**
     * Get current page number
     *
     * @return int
     */
    public function getPage()
    {
        return (int)$this->getData(self::PAGE);
    }

    /**
     * Set current page number
     *
     * @param int $page
     * @return $this
     */
    public function setPage($page)
    {
        return $this->setData(self::PAGE, $page);
    }

    /**
     * Get page size
     *
     * @return int
     */
    public function getPageSize()
    {
        return (int)$this->getData(self::PAGE_SIZE);
    }

    /**
     * Set page size
     *
     * @param int $pageSize
     * @return $this
     */
    public function setPageSize($pageSize)
    {
        return $this->setData(self::PAGE_SIZE, $pageSize);
    }

    /**
     * Get total pages
     *
     * @return int
     */
    public function getTotalPages()
    {
        return (int)$this->getData(self::TOTAL_PAGES);
    }

    /**
     * Set total pages
     *
     * @param int $totalPages
     * @return $this
     */
    public function setTotalPages($totalPages)
    {
        return $this->setData(self::TOTAL_PAGES, $totalPages);
    }
}