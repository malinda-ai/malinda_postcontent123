<?php

namespace Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Plugin;

class IndexerConfigData
{

    protected $_state;


    public function __construct(\Omnyfy\ContentPosts\Model\Indexer\Post\Flat\State $state)
    {
        $this->_state = $state;
    }

    public function aroundGet(
        \Magento\Indexer\Model\Config\Data $subject,
        \Closure $proceed,
        $path = null,
        $default = null
    ) {
        $data = $proceed($path, $default);

        if (!$this->_state->isFlatEnabled()) {
            $indexerId = \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\Processor::INDEXER_ID;
            if (!$path && isset($data[$indexerId])) {
                unset($data[$indexerId]);
            } elseif ($path) {
                list($firstKey,) = explode('/', $path);
                if ($firstKey == $indexerId) {
                    $data = $default;
                }
            }
        }

        return $data;
    }
}
