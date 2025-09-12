<?php

namespace Omnyfy\ContentPosts\Api\Data;

interface PostTypeSearchResultInterface extends \Magento\Framework\Api\SearchResultsInterface
{
    /**
     * @return \Omnyfy\ContentPosts\Api\Data\PostTypeInterface[]
     */
    public function getItems();

    /**
     * @param \Omnyfy\ContentPosts\Api\Data\PostTypeInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
