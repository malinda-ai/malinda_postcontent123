<?php

namespace Omnyfy\ContentPosts\Api\Data;

interface SearchResultInterface
{
    const ITEMS = 'items';
    const TOTAL_COUNT = 'total_count';
    const PAGE = 'page';
    const PAGE_SIZE = 'page_size';
    const TOTAL_PAGES = 'total_pages';

    /**
     * Get search result items
     *
     * @return array
     */
    public function getItems();

    /**
     * Set search result items
     *
     * @param array $items
     * @return $this
     */
    public function setItems($items);

    /**
     * Get total count
     *
     * @return int
     */
    public function getTotalCount();

    /**
     * Set total count
     *
     * @param int $totalCount
     * @return $this
     */
    public function setTotalCount($totalCount);

    /**
     * Get current page number
     *
     * @return int
     */
    public function getPage();

    /**
     * Set current page number
     *
     * @param int $page
     * @return $this
     */
    public function setPage($page);

    /**
     * Get page size
     *
     * @return int
     */
    public function getPageSize();

    /**
     * Set page size
     *
     * @param int $pageSize
     * @return $this
     */
    public function setPageSize($pageSize);

    /**
     * Get total pages
     *
     * @return int
     */
    public function getTotalPages();

    /**
     * Set total pages
     *
     * @param int $totalPages
     * @return $this
     */
    public function setTotalPages($totalPages);
}