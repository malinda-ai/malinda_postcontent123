<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class CategoryPosition implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Above Post')]
        ];
    }
}
