<?php

namespace Omnyfy\ContentPosts\Api\Data;

interface PostAttributeInterface extends \Omnyfy\ContentPosts\Api\Data\EavAttributeInterface
{
    const ENTITY_TYPE_CODE = 'omnyfy_post_post';
    const IS_ENABLE = 'is_enable';
}
