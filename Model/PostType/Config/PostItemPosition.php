<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class PostItemPosition implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Before Post Content')],
            ['value' => 2, 'label' => __('After Post Content')]
        ];
    }
}
