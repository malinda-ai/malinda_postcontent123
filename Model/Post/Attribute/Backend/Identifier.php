<?php

namespace Omnyfy\ContentPosts\Model\Post\Attribute\Backend;

use Omnyfy\ContentPosts\Model\Post;

/**
 * Post Identifier backend attribute model.
 */
class Identifier extends \Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend
{
    /**
     * Maximum Identifier string length
     *
     * @var string
     */
    const IDENTIFIER_MAX_LENGTH = 200;

    /**
     * Magento string lib
     *
     * @var \Magento\Framework\Stdlib\StringUtils
     */
    protected $string;

    /**
     * @param \Magento\Framework\Stdlib\StringUtils $string
     */
    public function __construct(\Magento\Framework\Stdlib\StringUtils $string)
    {
        $this->string = $string;
    }

    /**
     * Validate SKU
     *
     * @param Post $object
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function validate($object)
    {
        $attrCode = $this->getAttribute()->getAttributeCode();
        $value = $object->getData($attrCode);
        if ($this->getAttribute()->getIsRequired() && strlen($value) === 0) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('The "%1" attribute value is empty. Set the attribute and try again.', $attrCode)
            );
        }

        if ($this->string->strlen($object->getIdentifier()) > self::IDENTIFIER_MAX_LENGTH) {
            throw new \Magento\Framework\Exception\LocalizedException(
                __('Post Identifier length should be %1 characters maximum.', self::IDENTIFIER_MAX_LENGTH)
            );
        }
        return true;
    }

    /**
     * Generate and set unique Identifier to product
     *
     * @param Post $object
     * @return void
     */
    protected function _generateUniqueIdentifier($object)
    {
        $attribute = $this->getAttribute();
        $entity = $attribute->getEntity();
        $attributeValue = $object->getData($attribute->getAttributeCode());
        $increment = null;
        while (!$entity->checkAttributeUniqueValue($attribute, $object)) {
            if ($increment === null) {
                $increment = $this->_getLastSimilarAttributeValueIncrement($attribute, $object);
            }
            $identifier = trim($attributeValue);
            if (strlen($identifier . '-' . ++$increment) > self::IDENTIFIER_MAX_LENGTH) {
                $identifier = substr($identifier, 0, -strlen($increment) - 1);
            }
            $identifier = $identifier . '-' . $increment;
            $object->setData($attribute->getAttributeCode(), $identifier);
        }
    }

    /**
     * Make Identifier unique before save
     *
     * @param Post $object
     * @return $this
     */
    public function beforeSave($object)
    {
        $this->_generateUniqueIdentifier($object);
        $this->trimValue($object);
        return parent::beforeSave($object);
    }

    /**
     * Return increment needed for Identifier uniqueness
     *
     * @param \Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute
     * @param Post $object
     * @return int
     */
    protected function _getLastSimilarAttributeValueIncrement($attribute, $object)
    {
        $connection = $this->getAttribute()->getEntity()->getConnection();
        $select = $connection->select();
        $value = $object->getData($attribute->getAttributeCode());
        $bind = ['attribute_code' => trim($value) . '-%'];

        $select->from(
            $this->getTable(),
            $attribute->getAttributeCode()
        )->where(
            $attribute->getAttributeCode() . ' LIKE :attribute_code'
        )->order(
            ['entity_id DESC', $attribute->getAttributeCode() . ' ASC']
        )->limit(
            1
        );
        $data = $connection->fetchOne($select, $bind);
        return abs((int)str_replace($value, '', $data));
    }

    /**
     * Remove extra spaces from attribute value before save.
     *
     * @param Post $object
     * @return void
     */
    private function trimValue($object)
    {
        $attrCode = $this->getAttribute()->getAttributeCode();
        $value = $object->getData($attrCode);
        if ($value) {
            $object->setData($attrCode, trim($value));
        }
    }
}
