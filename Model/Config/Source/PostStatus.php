<?php

namespace Omnyfy\ContentPosts\Model\Config\Source;

class PostStatus implements \Magento\Framework\Option\ArrayInterface
{
    const DRAFT = 0;
    const PENDING_APPROVAL = 2;
    const DECLINED = 3;
    const PUBLISHED = 4;
    const UNPUBLISHED = 6;

    public function toOptionArray()
    {
        return [
            ['value' => self::PUBLISHED, 'label' => __('Published')],
            ['value' => self::PENDING_APPROVAL, 'label' => __('Pending Approval')],
            ['value' => self::DECLINED, 'label' => __('Declined To Be Published')],
            ['value' => self::DRAFT, 'label' => __('Draft')],
            ['value' => self::UNPUBLISHED, 'label' => __('Unpublished')]
        ];
    }
}
