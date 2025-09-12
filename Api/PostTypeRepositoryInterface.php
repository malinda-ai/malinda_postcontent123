<?php

namespace Omnyfy\ContentPosts\Api;

interface PostTypeRepositoryInterface
{
    /**
     * Get by id
     *
     * @param int $postId
     * @param boolean $forceReload
     * @return \Omnyfy\ContentPosts\Api\Data\PostTypeInterface
     */
    public function getById($postId, $forceReload = false);

    /**
     * Get list
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Omnyfy\ContentPosts\Api\Data\PostSearchResultInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

}
