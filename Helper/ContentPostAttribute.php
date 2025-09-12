<?php

namespace Omnyfy\ContentPosts\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

class ContentPostAttribute extends AbstractHelper
{
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Post\Eav\Attribute
     */
    private $omAtrribute;

    /**
     * @var \Magento\Framework\App\Request\Http
     */
    protected $request;
    protected $postTypeFactory;
    protected $resource;

    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
        \Omnyfy\ContentPosts\Model\Resource\Post\Eav\Attribute $omAtrribute,
        \Magento\Framework\App\Request\Http $request,
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Magento\Framework\App\ResourceConnection $resource
    ) {
        $this->omAtrribute = $omAtrribute;
        $this->request = $request;
        $this->postTypeFactory = $postTypeFactory;
        $this->resource = $resource;

        parent::__construct($context);
    }

    public function getContentPostAttribute()
    {
        $attributesetId = $this->getAttributeSetId();
        $connection = $this->resource->getConnection();
        // $table is table name
        $table = $connection->getTableName('eav_entity_attribute');
        $query = $connection->select()->from($table,'attribute_id')->where('attribute_set_id = ?', $attributesetId);
        $eavArr = $connection->fetchCol($query);
        return $this->omAtrribute->getCollection()->addFieldToFilter('is_filterable', ['neq' => 0])
            ->addFieldToFilter('main_table.attribute_id', ['in' => $eavArr])->setOrder('position', 'ASC');
    }

    public function getPostType() {
        $postId = $this->request->getParam('type_id');
        $postType = $this->postTypeFactory->create()->load($postId);
        return $postType;
    }

    public function getAttributeSetId(){
        return $this->getPostType()->getPostAttributeSetId();
    }

    public function getRootCategoryPostType(){
        return $this->getPostType()->getRootCategory();
    }

    public function getSelectedContentPostAttribute($attributeCode)
    {
        return $this->omAtrribute->getCollection()
            ->addFieldToFilter('attribute_code', $attributeCode)
            ->addFieldToFilter('is_filterable', ['neq' => 0])
            ->getFirstItem();
    }
}
