<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class Status implements \Magento\Framework\Option\ArrayInterface
{
    const INACTIVE = 0;
    const ACTIVE = 1;
    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => self::INACTIVE, 'label' => __('Inactive')],
            ['value' => self::ACTIVE, 'label' => __('Active')]
        ];
    }
}
