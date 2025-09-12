<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class FilterPosition implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('Left of Post')]
        ];
    }
}
