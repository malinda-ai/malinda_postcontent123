<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class PostCollectionStyle implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 'grid', 'label' => __('Grid View')],
            ['value' => 'list', 'label' => __('List View')],
            ['value' => 'table', 'label' => __('Table View')]
        ];
    }
}
