<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post;

use Magento\Framework\Indexer\CacheContext;

class Flat implements \Magento\Framework\Indexer\ActionInterface, \Magento\Framework\Mview\ActionInterface
{

    protected $_postFlatIndexerRow;

    protected $_postFlatIndexerRows;

    protected $_postFlatIndexerFull;

    /**
     * @var \Magento\Framework\Indexer\CacheContext
     */
    protected $cacheContext;

    /**
     * @param Flat\Action\Row $postFlatIndexerRow
     * @param Flat\Action\Rows $postFlatIndexerRows
     * @param Flat\Action\Full $postFlatIndexerFull
     * @param CacheContext $cacheContext
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action\Row $postFlatIndexerRow,
        \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action\Rows $postFlatIndexerRows,
        \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action\Full $postFlatIndexerFull,
        CacheContext $cacheContext
    ) {
        $this->_postFlatIndexerRow = $postFlatIndexerRow;
        $this->_postFlatIndexerRows = $postFlatIndexerRows;
        $this->_postFlatIndexerFull = $postFlatIndexerFull;
        $this->cacheContext = $cacheContext;
    }

    /**
     * Execute materialization on ids entities
     *
     * @param int[] $ids
     * @return void
     */
    public function execute($ids)
    {
        $this->_postFlatIndexerRows->execute($ids);
        $this->cacheContext->registerEntities(\Omnyfy\ContentPosts\Model\Post::CACHE_TAG, $ids);
    }

    /**
     * Execute full indexation
     *
     * @return void
     */
    public function executeFull()
    {
        $this->_postFlatIndexerFull->execute();
        $this->cacheContext->registerTags([\Omnyfy\ContentPosts\Model\Post::CACHE_TAG]);
    }

    /**
     * Execute partial indexation by ID list
     *
     * @param int[] $ids
     * @return void
     */
    public function executeList(array $ids)
    {
        $this->_postFlatIndexerRows->execute($ids);
    }

    /**
     * Execute partial indexation by ID
     *
     * @param int $id
     * @return void
     */
    public function executeRow($id)
    {
        $this->_postFlatIndexerRow->execute($id);
    }

}
