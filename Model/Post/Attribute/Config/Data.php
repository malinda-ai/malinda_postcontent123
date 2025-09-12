<?php

namespace Omnyfy\ContentPosts\Model\Post\Attribute\Config;

use Magento\Framework\Config\CacheInterface;
use Magento\Framework\Config\ReaderInterface;

class Data extends \Magento\Framework\Config\Data
{
    /**
     * Data constructor.
     *
     * @param \Omnyfy\ContentPosts\Model\Post\Attribute\Config\Reader $reader
     * @param \Magento\Framework\Config\CacheInterface $cache
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\Post\Attribute\Config\Reader $reader,
        \Magento\Framework\Config\CacheInterface $cache)
    {
        parent::__construct($reader, $cache, 'post_attributes');
    }
}
