<?php

namespace Omnyfy\ContentPosts\Model\Post\Attribute;

class Config
{
    /**
     * @var \Omnyfy\ContentPosts\Model\Post\Attribute\Config\Data
     */
    protected $_dataStorage;

    /**
     * @param \Omnyfy\ContentPosts\Model\Post\Attribute\Config\Data $dataStorage
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\Post\Attribute\Config\Data $dataStorage
    ){
        $this->_dataStorage = $dataStorage;
    }

    /**
     * Retrieve names of attributes belonging to specified group
     *
     * @param string $groupName Name of an attribute group
     * @return array
     */
    public function getAttributeNames($groupName)
    {
        return $this->_dataStorage->get($groupName, []);
    }
}
