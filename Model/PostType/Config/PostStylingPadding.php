<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class PostStylingPadding implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Standard')],
            ['value' => 2, 'label' => __('Remove padding left & right')],
            ['value' => 3, 'label' => __('Remove all padding')]
        ];
    }
}
