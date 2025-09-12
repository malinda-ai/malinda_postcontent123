<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat;

use Magento\Store\Model\ScopeInterface;

class State
{
    const INDEXER_ID = 'omnyfy_post_post_flat';

    const INDEXER_ENABLED_XML_PATH = 'contentposts/post/index';

    protected $scopeConfig;

    protected $isAvailable;

    protected $indexerRegistry;

    protected $_postFlatIndexerHelper;

    public function __construct(
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\Indexer\IndexerRegistry $indexerRegistry,
        \Omnyfy\ContentPosts\Helper\Post\Flat\Indexer $flatIndexerHelper,
        $isAvailable = false
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->indexerRegistry = $indexerRegistry;
        $this->_postFlatIndexerHelper = $flatIndexerHelper;
        $this->isAvailable = $isAvailable;
    }

    /**
     * Check if Flat Index is enabled
     *
     * @return bool
     */
    public function isFlatEnabled()
    {
        return $this->scopeConfig->isSetFlag(static::INDEXER_ENABLED_XML_PATH, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Check if Flat Index is available for use
     *
     * @return bool
     */
    public function isAvailable()
    {
        return $this->isAvailable && $this->isFlatEnabled()
            && $this->indexerRegistry->get(static::INDEXER_ID)->isValid();
    }

    public function getFlatIndexerHelper()
    {
        return $this->_postFlatIndexerHelper;
    }
}
