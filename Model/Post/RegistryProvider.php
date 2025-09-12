<?php

namespace Omnyfy\ContentPosts\Model\Post;

use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Registry;

class RegistryProvider implements PostInterface
{
    private $registry;

    private $post;

    private $store;

    public function __construct(Registry $registry)
    {
        $this->registry = $registry;
    }

    /**
     * @return \Omnyfy\ContentPosts\Model\Post
     * @throws NotFoundException
     */
    public function getPost()
    {
        if (null !== $this->post) {
            return $this->post;
        }

        if ($post = $this->registry->registry('current_omnyfy_contentposts_post')) {
            return $this->post = $post;
        }

        throw new NotFoundException(__('Post was not registered'));
    }

    public function getStore()
    {
        if (null !== $this->store) {
            return $this->store;
        }

        if ($store = $this->registry->registry('current_store')) {
            return $this->store = $store;
        }

        throw new NotFoundException(__('Store was not registered'));
    }

    public function getWebsiteIds()
    {
        return $this->getPost()->getWebsiteIds();
    }

    public function getBaseCurrencyCode()
    {
        return $this->getStore()->getBaseCurrencyCode();
    }
}
