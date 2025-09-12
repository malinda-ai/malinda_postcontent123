<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action;

class Eraser
{

    protected $postIndexerHelper;

    /**
     * @var \Magento\Framework\DB\Adapter\AdapterInterface
     */
    protected $connection;

    /**
     * @var \Magento\Store\Model\StoreManagerInterface
     */
    protected $storeManager;

    public function __construct(
        \Magento\Framework\App\ResourceConnection $resource,
        \Omnyfy\ContentPosts\Helper\Post\Flat\Indexer $postHelper,
        \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
        $this->postIndexerHelper = $postHelper;
        $this->connection = $resource->getConnection();
        $this->storeManager = $storeManager;
    }

    public function removeDeletedPosts(array &$ids, $storeId)
    {
        $select = $this->connection->select()->from(
            $this->postIndexerHelper->getTable('omnyfy_post_post_entity')
        )->where(
            'entity_id IN(?)',
            $ids
        );
        $result = $this->connection->query($select);

        $existentPosts = [];
        foreach ($result->fetchAll() as $post) {
            $existentPosts[] = $post['entity_id'];
        }

        $postsToDelete = array_diff($ids, $existentPosts);
        $ids = $existentPosts;

        $this->deletePostsFromStore($postsToDelete, $storeId);
    }

    public function deletePostsFromStore($postId, $storeId = null)
    {
        if (!is_array($postId)) {
            $postId = [$postId];
        }
        if (null === $storeId) {
            foreach ($this->storeManager->getStores() as $store) {
                $this->connection->delete(
                    $this->postIndexerHelper->getFlatTableName($store->getId()),
                    ['entity_id IN(?)' => $postId]
                );
            }
        } else {
            $this->connection->delete(
                $this->postIndexerHelper->getFlatTableName((int)$storeId),
                ['entity_id IN(?)' => $postId]
            );
        }
    }

}
