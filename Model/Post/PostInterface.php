<?php

namespace Omnyfy\ContentPosts\Model\Post;

interface PostInterface
{
    public function getPost();

    public function getStore();

    public function getWebsiteIds();

    public function getBaseCurrencyCode();
}
