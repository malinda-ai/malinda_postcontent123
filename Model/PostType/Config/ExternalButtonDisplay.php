<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class ExternalButtonDisplay implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => '1','label' => 'At top of Post'],
            ['value' => '2','label' => 'At bottom of Post'],
        ];
    }
}
