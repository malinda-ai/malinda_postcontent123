<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Action;

/**
 * Class Full reindex action
 *
 */
class Full extends \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\AbstractAction
{
    public function execute($ids = null)
    {
        try {
            foreach ($this->_storeManager->getStores() as $store) {
                $this->_reindex($store->getId());
            }
        } catch (\Exception $e) {
            throw new \Magento\Framework\Exception\LocalizedException(__($e->getMessage()), $e);
        }
        return $this;
    }
}
