<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class PostHeaderTopDisplay implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Default')],
            ['value' => 2, 'label' => __('50% Width')],
        ];
    }
}
