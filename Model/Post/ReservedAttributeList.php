<?php

namespace Omnyfy\ContentPosts\Model\Post;


class ReservedAttributeList extends \Magento\Catalog\Model\Product\ReservedAttributeList
{
    /**
     * @var string[]
     */
    protected $_reservedAttributes;

    public function __construct($postModel, array $reservedAttributes = [], array $allowedAttributes = [])
    {
        parent::__construct($postModel, $reservedAttributes, $allowedAttributes);
        $methods = get_class_methods($postModel);
        foreach ($methods as $method) {
            if (preg_match('/^get([A-Z]{1}.+)/', $method, $matches)) {
                $method = $matches[1];
                $tmp = strtolower(preg_replace('/(.)([A-Z])/', "$1_$2", $method));
                $reservedAttributes[] = $tmp;
            }
        }
        $this->_reservedAttributes = array_diff($reservedAttributes, $allowedAttributes);
    }

    /**
     * Check whether attribute reserved or not
     *
     * @param \Omnyfy\ContentPosts\Model\Entity\Post\Attribute $attribute
     * @return boolean
     */
    public function isReservedAttribute($attribute)
    {
        return $attribute->getIsUserDefined() && in_array($attribute->getAttributeCode(), $this->_reservedAttributes);
    }
}
