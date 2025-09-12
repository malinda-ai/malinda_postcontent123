<?php

namespace Omnyfy\ContentPosts\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

interface PostAttributeSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \Omnyfy\ContentPosts\Api\Data\PostAttributeInterface[]
     */
    public function getItems();

    /**
     * @param \Omnyfy\ContentPosts\Api\Data\PostAttributeInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
