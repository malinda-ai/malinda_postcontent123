<?php

namespace Omnyfy\ContentPosts\Api\Data;

interface PostsInterface extends \Magento\Framework\Api\CustomAttributesDataInterface
{
    const IS_ENABLE = 'is_enable';
    const BASE_PHOTO_PATH = 'omnyfy/post/photo';
    const BASE_MEDIA_PATH = 'omnyfy/post/media';
    /**
     * @return int|null
     */
    public function getId();

    /**
     * @param int $id
     * @return $this
     */
    public function setId($id);

}
