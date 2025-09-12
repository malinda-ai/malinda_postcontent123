<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action;

use Omnyfy\ContentPosts\Model\Indexer\Post\Flat\FlatTableBuilder;
use Omnyfy\ContentPosts\Model\Indexer\Post\Flat\TableBuilder;

/**
 * Class Rows reindex action for mass actions
 *
 */
class Rows extends \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\AbstractAction
{
    /**
     * @var Eraser
     */
    protected $flatItemEraser;

    public function __construct(
        \Magento\Framework\App\ResourceConnection $resource,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Omnyfy\ContentPosts\Helper\Post\Flat\Indexer $postHelper,
        TableBuilder $tableBuilder,
        FlatTableBuilder $flatTableBuilder,
        Eraser $flatItemEraser
    ) {
        parent::__construct(
            $resource,
            $storeManager,
            $postHelper,
            $tableBuilder,
            $flatTableBuilder
        );
        $this->flatItemEraser = $flatItemEraser;
    }

    public function execute($ids)
    {
        if (empty($ids)) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Bad value was supplied.'));
        }
        foreach ($this->_storeManager->getStores() as $store) {
            $tableExists = $this->_isFlatTableExists($store->getId());
            $idsBatches = array_chunk($ids, 3);
            foreach ($idsBatches as $changedIds) {
                if ($tableExists) {
                    $this->flatItemEraser->removeDeletedPosts($changedIds, $store->getId());
                }
                if (!empty($changedIds)) {
                    $this->_reindex($store->getId(), $changedIds);
                }
            }
        }
        return $this;
    }
}
