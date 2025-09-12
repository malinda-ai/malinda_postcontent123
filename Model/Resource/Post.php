<?php

namespace Omnyfy\ContentPosts\Model\Resource;

use Magento\Eav\Model\Entity\AbstractEntity;
use Magento\Eav\Model\Entity\Context;
use Magento\Framework\DataObject;

class Post extends AbstractEntity
{
    protected $defaultAttributes;

    public function __construct(
        Context $context,
        \Omnyfy\ContentPosts\Model\Post\Attribute\DefaultAttributes $defaultAttributes,
        $data = []
    ) {
        $this->defaultAttributes = $defaultAttributes;
        parent::__construct($context, $data);
    }

    public function getEntityType()
    {
        if (empty($this->_type)) {
            $this->setType(\Omnyfy\ContentPosts\Model\Post::ENTITY);
        }
        return parent::getEntityType();
    }

    public function getMainTable()
    {
        return $this->_resource->getTableName('omnyfy_post_post_entity');
    }

    /**
     * Default post attributes
     *
     * @return string[]
     */
    protected function _getDefaultAttributes()
    {
        return $this->defaultAttributes->getDefaultAttributes();
    }

    /**
     * Check if post identifier exist for specific store
     * return post id if post exists
     *
     * @param string $identifier
     * @param int|array $storeId
     * @return int
     */
    public function checkIdentifier($identifier, $storeIds) {
        if (!is_array($storeIds)) {
            $storeIds = [$storeIds];
        }
        $storeIds[] = \Magento\Store\Model\Store::DEFAULT_STORE_ID;
        $select = $this->_getLoadByIdentifierSelect($identifier, $storeIds, 1);
        $select->reset(\Zend_Db_Select::COLUMNS)->columns('cp.entity_id')->order('cps.store_id DESC')->limit(1);

        return $this->getConnection()->fetchOne($select);
    }

    public function loadRelatedProductId($postModel){
        /* @var \Omnyfy\ContentPosts\Model\Post $postModel*/
        $postId = $postModel->getId();
        $select = $this->getConnection()->select()->from(
            $this->getTable('omnyfy_post_product'),
            ['product_id']
        )->where('post_id = ?', $postId);
        $productId = $this->getConnection()->fetchCol($select);
        if($productId){
            $postModel->setData('product_id',$productId);
        }
        return $this;
    }

    public function loadRelatedPostId($postModel){
        /* @var \Omnyfy\ContentPosts\Model\Post $postModel*/
        $postId = $postModel->getId();
        $select = $this->getConnection()->select()->from(
            $this->getTable('omnyfy_post_related_post'),
            ['related_post_id']
        )->where('post_id = ?', $postId);
        $relatePostId = $this->getConnection()->fetchCol($select);
        if($relatePostId){
            $postModel->setData('related_post_id',$relatePostId);
        }
        return $this;
    }

    public function loadRelatedVendorId($postModel){
        /* @var \Omnyfy\ContentPosts\Model\Post $postModel*/
        $postId = $postModel->getId();
        $select = $this->getConnection()->select()->from(
            $this->getTable('omnyfy_post_vendor'),
            ['vendor_id']
        )->where('post_id = ?', $postId);
        $relateVendorId = $this->getConnection()->fetchCol($select);
        if($relateVendorId){
            $postModel->setData('related_vendor_id',$relateVendorId);
        }
        return $this;
    }

    /**
     * @param $identifier
     * @param $storeIds
     * @param null $isActive
     * @return \Magento\Framework\DB\Select
     */
    protected function _getLoadByIdentifierSelect($identifier, $storeIds, $isActive = null) {
        $select = $this->getConnection()->select()->from(
            ['cp' => $this->getMainTable()]
        )->join(
            ['cps' => $this->getTable('omnyfy_post_post_store')], 'cp.entity_id = cps.post_id', []
        )->where(
            'cp.identifier = ?', $identifier
        )->where(
            'cps.store_id IN (?)', $storeIds
        );

        if (!is_null($isActive)) {
            $select->where('cp.is_enable = ?', $isActive);
        }
        return $select;
    }

    protected function _afterSave(DataObject $object) {

        $category_ids = $object->getData('category_ids');
        if(!empty($category_ids)) {
            $category_ids = explode( ',', $category_ids);
            foreach ($category_ids as $category_id) {
                $arrayId = explode('/', $category_id);
                $id = end($arrayId);
                $categoryId[] = $id;
            }
            $tableName = 'omnyfy_post_post_category';

            $oldIds = $this->lookupAssignedPostIds($object->getId());

            $this->_updateCategory(
                $object, $categoryId, $oldIds, $tableName
            );
        }

        return parent::_afterSave($object);
    }

    protected function _updateCategory(
        DataObject $object, Array $newRelatedIds, Array $oldRelatedIds, $tableName
    ) {
        $table = $this->getTable($tableName);

        $insert = $newRelatedIds;
        $delete = $oldRelatedIds;

        if (!empty($delete)) {
            $where = ['post_id = ?' => (int) $object->getId()];

            $this->getConnection()->delete($table, $where);
        }

        if (!empty($insert)) {
            $data = [];

            foreach ($insert as $id) {
                $id = (int) $id;
                $data[] = array_merge(['post_id' => (int) $object->getId()], ['category_id' => $id]);
            }
            $this->getConnection()->insertMultiple($table, $data);
        }
    }

    public function lookupAssignedPostIds($post_id) {
        return $this->_lookupIds($post_id, 'omnyfy_post_post_category', 'category_id');
    }

    protected function _lookupIds($post_id, $tableName, $field) {
        $adapter = $this->getConnection();

        $select = $adapter->select()->from(
            $this->getTable($tableName), $field
        )->where(
            'post_id = ?', (int) $post_id
        );
        return $adapter->fetchCol($select);
    }

    public function getAttributeSetId($postModel){
        /* @var \Omnyfy\ContentPosts\Model\Post $postModel*/
        $typeId = $postModel->getTypeId();
        $select = $this->getConnection()->select()->from(
            $this->getTable('omnyfy_post_post_type'),
            ['attribute_set_id']
        )->where('type_id = ?', $typeId);
        $attributeSetId = $this->getConnection()->fetchOne($select);
        if($attributeSetId){
            $postModel->setData('attribute_set_id',$attributeSetId);
        }
        return $attributeSetId;
    }

}
