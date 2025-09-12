<?php

namespace Omnyfy\ContentPosts\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface PostSearchResultInterface extends SearchResultsInterface
{
    /**
     * @return \Omnyfy\ContentPosts\Api\Data\PostsInterface[]
     */
    public function getItems();

    /**
     * @param \Omnyfy\ContentPosts\Api\Data\PostsInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
