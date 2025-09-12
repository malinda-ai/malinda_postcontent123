<?php

namespace Omnyfy\ContentPosts\Model\Resource\PostType;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    protected $_idFieldName = 'type_id';

    protected function _construct()
    {
        $this->_init('Omnyfy\ContentPosts\Model\PostType', 'Omnyfy\ContentPosts\Model\Resource\PostType');
    }
}
