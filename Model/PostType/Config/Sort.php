<?php

namespace Omnyfy\ContentPosts\Model\PostType\Config;

class Sort implements \Magento\Framework\Option\ArrayInterface
{
    const SORT_BY_DATE_NEWEST_FIRST = 1;
    const SORT_BY_DATE_OLDEST_FIRST = 2;
    const SORT_BY_POST_TITLE = 3;
    const SORT_BY_POST_CLOSING_DATE = 4;

    /**
     * @return array[]
     */
    public function toOptionArray()
    {
        return [
            ['value' => self::SORT_BY_DATE_NEWEST_FIRST, 'label' => __('Sort by Date Newest First')],
            ['value' => self::SORT_BY_DATE_OLDEST_FIRST, 'label' => __('Sort by Date Oldest First')],
            ['value' => self::SORT_BY_POST_TITLE, 'label' => __('Sort by Post Title')],
            ['value' => self::SORT_BY_POST_CLOSING_DATE, 'label' => __('Sort by Post Closing Date')]
        ];
    }

    /**
     * @return array[]
     */
    public function getArraySortOrder(){
        return [
            ['value' => self::SORT_BY_DATE_NEWEST_FIRST, 'label' => __('Sort by Date Newest First'), 'code' => 'date_newest'],
            ['value' => self::SORT_BY_DATE_OLDEST_FIRST, 'label' => __('Sort by Date Oldest First'), 'code' => 'date_oldest'],
            ['value' => self::SORT_BY_POST_TITLE, 'label' => __('Sort by Post Title'), 'code' => 'title'],
            ['value' => self::SORT_BY_POST_CLOSING_DATE, 'label' => __('Sort by Post Closing Date'),'code' => 'closing_date']
        ];
    }
}
