<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class PostStylingWidth implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('800px')],
            ['value' => 2, 'label' => __('1280px')],
            ['value' => 3, 'label' => __('100%')]
        ];
    }
}
