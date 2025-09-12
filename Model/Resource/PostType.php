<?php

namespace Omnyfy\ContentPosts\Model\Resource;

class PostType extends \Omnyfy\Core\Model\ResourceModel\AbstractDbModel
{
    protected function _construct()
    {
        $this->_init('omnyfy_post_post_type', 'type_id');
    }

    protected function getUpdateFields()
    {
        return [
            'attribute_set_id'
        ];
    }

    public function updateAttributeSetId($typeId, $postAttributeSetId)
    {
        if (empty($typeId) || empty($postAttributeSetId)) {
            return;
        }

        $conn = $this->getConnection();

        $postTable = $this->getTable('omnyfy_post_post_entity');
        $conn->update(
            $postTable,
            ['attribute_set_id' => $postAttributeSetId],
            ['type_id=?' => $typeId]
        );
    }

    public function isAllowPostTypeBySourceId($roleId, $reSourceId)
    {
        $authorization_rule = $this->getTable('authorization_rule');
        $conn = $this->getConnection();
        $permission = $conn->select()->from($authorization_rule, 'permission')
            ->where('resource_id = ?', $reSourceId)
            ->where('role_id = ?', $roleId);
        $permission = $conn->fetchOne($permission);
        if($permission == 'allow') {
            return true;
        }

        return false;
    }


}
