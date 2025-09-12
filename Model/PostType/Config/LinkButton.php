<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class LinkButton implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => 1, 'label' => __('At top of Post')],
            ['value' => 2, 'label' => __('At bottom of Post')],
            ['value' => 3, 'label' => __('At top and bottom of Post')],
            ['value' => 4, 'label' => __('In summary of Post')],
            ['value' => 5, 'label' => __('At top, bottom and summary of Post')]
        ];
    }
}
