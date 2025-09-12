<?php

namespace Omnyfy\ContentPosts\Block\Post;

use Magento\Framework\View\Element\Template;

class Filter extends \Magento\Framework\View\Element\Template
{
    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory
     */
    private $collectionFactory;
    /**
     * @var \Omnyfy\ContentPosts\Model\Config\Source\CategoryTree
     */
    private $categoryTree;

    /**
     * @var \Omnyfy\ContentPosts\Helper\ContentPostAttribute
     */
    private $helperContentPostAttribute;

    /**
     * @var \Omnyfy\ContentPosts\Model\PostType\Config\Sort
     */
    private $sortConfig;
    /**
     * @var \Omnyfy\ContentPosts\Model\PostTypeFactory
     */
    private $postTypeFactory;
    /**
     * @var \Omnyfy\ContentPosts\Helper\Post
     */
    private $postHelper;

    public function __construct(
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Model\PostType\Config\Sort $sortConfig,
        \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory $collectionFactory,
        \Omnyfy\ContentPosts\Model\Config\Source\CategoryTree $categoryTree,
        \Omnyfy\ContentPosts\Helper\ContentPostAttribute $helperContentPostAttribute,
        Template\Context $context,
        \Omnyfy\ContentPosts\Helper\Post $postHelper,
        array $data = []
    )
    {
        parent::__construct($context, $data);
        $this->collectionFactory = $collectionFactory;
        $this->categoryTree = $categoryTree;
        $this->helperContentPostAttribute = $helperContentPostAttribute;
        $this->postTypeFactory = $postTypeFactory;
        $this->sortConfig = $sortConfig;
        $this->postHelper = $postHelper;
    }

    public function getTreeArray() {
        $tree = $this->categoryTree->getTreeFilter();
        return $tree;
    }

    public function getRootCategory() {
        $categoryId = $this->helperContentPostAttribute->getRootCategoryPostType();
        $tree = $this->categoryTree->getRootCategory($categoryId);
        return $tree;
    }

    public function getChildCategory() {
        $categoryId = $this->helperContentPostAttribute->getRootCategoryPostType();
        $tree = $this->categoryTree->getChildCategory($categoryId);
        return $tree;
    }

    /**
     * @return array[]
     */
    public function getArraySortOrder(){
        return $this->postTypeFactory->create()->getArraySortOrder();
    }

    /**
     * @return array|int|mixed|null
     */
    public function getCurrentSortBy(){
        $typeId = $this->_request->getParam('type_id');
        $postType = $this->postTypeFactory->create()->load($typeId);
        return $postType->getCurrentSortBy($postType);
    }

    public function getContentPostAttribute()
    {
        return $this->helperContentPostAttribute->getContentPostAttribute();
    }

    public function getOriginalPathInfo()
    {
        $originPath = ltrim($this->getRequest()->getOriginalPathInfo(), '/');
        $originPath = explode('/', $originPath);

        return $this->getUrl($originPath[0]);
    }

    /**
     * @return \Omnyfy\ContentPosts\Model\PostType
     */
    public function getPostType(){
        $typeId = $this->getTypeId();
        return $this->postHelper->getPostTypeByTypeId($typeId);
    }

    /**
     * @param $attributeCode
     * @return \Magento\Framework\Data\Collection\AbstractDb|\Omnyfy\ContentPosts\Model\Resource\Post\Collection
     */
    public function getPostCollectionWithAttributeCodeByTypeId($attributeCode)
    {
        $typeId = $this->getTypeId();
        return $this->postHelper->getPostCollectionWithAttributeCodeByTypeId($typeId, $attributeCode);
    }

    /**
     * @param $attributeCode
     * @return array
     */
    public function getPostAttributeArrayByAttributeCode($attributeCode)
    {
        $postCollection = $this->getPostCollectionWithAttributeCodeByTypeId($attributeCode);
        $attrArray = [];
        foreach ($postCollection as $post) {
            $attrData = $post->getData($attributeCode);
            if ($attrData) {
                array_push($attrArray, $attrData);
            }
        }

        return $attrArray;
    }

    /**
     * @param $array
     * @return mixed|void
     */
    public function getMaxValueInArray($array) {
        if (!empty($array)) {
            return max($array);
        }
    }

    /**
     * @param $array
     * @return mixed|void
     */
    public function getMinValueInArray($array) {
        if (!empty($array)) {
            return min($array);
        }
    }

    public function getTypeId(){
        return $this->getRequest()->getParam('type_id');
    }

    public function getEnableFilter()
    {
        $params = $this->getRequest()->getParams();
        $result = [];
        foreach ($params as $code => $value) {
            switch ($code) {
                case 'type_id':
                    break;
                case 'sortby':
                    $valueSort = $this->getArraySortOrder();
                    foreach ($valueSort as $sort) {
                        if ($sort['code'] == $value) {
                            $result[] = [
                                'label' => 'Sort',
                                'label_value' => $sort['label']->getText(),
                                'type' => 'sortby',
                                'code' => $code,
                                'value' => $value,
                            ];
                            break;
                        }
                    }
                    break;
                case 'cat':
                    $result[] = [
                        'label' => 'Category',
                        'label_value' => $this->collectionFactory->create()->addFieldToFilter('category_id', $value)->getFirstItem()->getData('title'),
                        'type' => 'cate',
                        'code' => $code,
                        'value' => $this->collectionFactory->create()->addFieldToFilter('category_id', $value)->getFirstItem()->getData('identifier_without_root'),
                    ];
                    break;
                default:
                    if(strpos($code, 'price')) {
                        $type = 'price';
                        $symbol = $this->postHelper->getSymbol();
                        $arrValue = explode("-",$value);
                        if(!isset($arrValue[1])) break;
                        $valueFilter = $symbol . $arrValue[0] . ' - ' .  $symbol . $arrValue[1];
                        $result[] = [
                            'label' => $this->helperContentPostAttribute->getSelectedContentPostAttribute($code)->getFrontendLabel(),
                            'label_value' => $valueFilter,
                            'type' => $type,
                            'code' => $code,
                            'value' => $value,
                        ];
                        break;

                    }

                    $atrribute = $this->helperContentPostAttribute->getSelectedContentPostAttribute($code)->getSource()->getAllOptions();
                    $value = explode('_', $value);

                    //check case mutilselect has more two selected value
                    if (count($value) > 1) {
                        $type = 'multiselect';
                    } else {
                        $type = 'select';
                    }
                    foreach ($value as $val) {
                        $valueFilter = '';
                        foreach ($atrribute as $atr) {
                            if ($atr['value'] == $val) {
                                $valueFilter = $atr['label'];
                            }
                        }
                        if ($valueFilter) {
                            $result[] = [
                                'label' => $this->helperContentPostAttribute->getSelectedContentPostAttribute($code)->getFrontendLabel(),
                                'label_value' => $valueFilter,
                                'type' => $type,
                                'code' => $code,
                                'value' => $val,
                            ];
                        }

                    }
            }
        }

        return $result;
    }
}
