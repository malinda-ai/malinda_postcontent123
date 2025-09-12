<?php

namespace Omnyfy\ContentPosts\Block\Post\Type;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\View\Element\Template;
use Omnyfy\ContentPosts\Api\Data\PostAttributeInterface;
use Omnyfy\ContentPosts\Api\PostAttributeRepositoryInterface;

class View extends \Magento\Framework\View\Element\Template
{
    protected $request;

    protected $postHelper;

    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     */
    protected $postDataHelper;

    /**
     * @var \Magento\Framework\App\ResourceConnection
     */
    private $resource;
    /**
     * @var \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private $connection;

    public function __construct(
        \Omnyfy\ContentPosts\Helper\Post $postHelper,
        \Magento\Framework\App\Request\Http $request,
        Template\Context $context,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        PostAttributeRepositoryInterface $attributeRepository,
        \Omnyfy\ContentPosts\Helper\Data $postDataHelper,
        \Magento\Framework\App\ResourceConnection $resource,
        array $data = []
    ){
        $this->postHelper = $postHelper;
        $this->request = $request;
        $this->postDataHelper = $postDataHelper;
        parent::__construct($context, $data);
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->attributeRepository = $attributeRepository;
        $this->resource = $resource;
        $this->connection = $resource->getConnection();
    }

    public function getTypeId(){
        return $this->request->getParam('type_id');
    }

    public function getPostCollectionByTypeId(){
        $typeId = $this->getTypeId();
        return $this->postHelper->getPostCollectionByTypeId($typeId);
    }

    public function getPostCollection()
    {
        $page = ($this->getRequest()->getParam('p'))? $this->getRequest()->getParam('p') : 1;
        $pageSize = ($this->getRequest()->getParam('limit'))? $this->getRequest()->getParam('limit') : 12;
        $catParam = ($this->getRequest()->getParam('cat'));
        $sortBy = $this->getCurrentSortBy();
        $newsCollection = $this->getPostCollectionByTypeId();
        $attribute = $this->getRequest()->getParams();
        $attributeList = $this->getAttributePostType();
        foreach ($attribute as $attributeCode => $value){
            if($attributeCode == 'type_id'){
                continue;
            }
            if(isset($attributeList[$attributeCode])){
                /* @var PostAttributeInterface $attributeModel*/
                $attributeModel = $attributeList[$attributeCode];
                $value = explode('_',$value);
                if(!is_array($value)){
                    $value = [$value];
                }
                if($attributeModel->getFrontendInput() == 'multiselect') {
                    $postIds = $this->getPostIds($attributeModel, $value);
                    $newsCollection->addFieldToFilter('entity_id', ['in' => $postIds]);
                } else if ($attributeModel->getFrontendInput() === 'price') {
                    $priceVal = explode('-', $value[0]);
                    $pricefrom = array_key_exists(0, $priceVal) ? $priceVal[0] : false;
                    $priceto = array_key_exists(1, $priceVal) ? $priceVal[1] : false;
                    if ($pricefrom) {
                        $newsCollection->addAttributeToFilter($attributeCode, array('gteq' => $pricefrom));
                    }
                    if ($priceto) {
                        $newsCollection->addAttributeToFilter($attributeCode, array('lteq' => $priceto));
                    }
                } else {
                    $newsCollection->addAttributeToFilter($attributeCode, ['in' => $value]);
                }
            }
        }
        if($catParam) {
            $arrPost = $this->postHelper->getCollectionPostByCategory($catParam);
            $newsCollection->addFieldToFilter('entity_id',['in' => $arrPost]);
        }
        $search = $this->getRequest()->getParam('search');
        $postType = $this->getPostType();
        if ($search && $postType->getData('is_search_enable')) {
            $newsCollection->addAttributeToFilter(
                [
                    ['attribute' => 'title', 'like' => '%' . $search . '%'],
                    ['attribute' => 'content', 'like' => '%' . $search . '%'],
                    ['attribute' => 'post_type_excerpt','like' => '%' . $search . '%']
                ]
            );
        }

        $newsCollection->setPageSize($pageSize);
        $newsCollection->setCurPage($page);

        // Sort By
        if($sortBy) {
            if($sortBy == 'date_newest') {
                $newsCollection->getSelect()->order('e.publish_date DESC');
            }
            if($sortBy == 'date_oldest') {
                $newsCollection->getSelect()->order('e.publish_date ASC');
            }
            if($sortBy == 'title') {
                $newsCollection->getSelect()->order('title ASC');
            }
            if ($sortBy == 'closing_date'){
                $newsCollection->getSelect()->order('closing_date ASC');
            }
        } 

        return $newsCollection;
    }

    /**
     * @return \Omnyfy\ContentPosts\Model\PostType
     */
    public function getPostType(){
        $typeId = $this->getTypeId();
        return $this->postHelper->getPostTypeByTypeId($typeId);
    }

    public function getImageUrl($imageName)
    {
        return $this->postDataHelper->getImageUrl($imageName);
    }

    public function getMode(){
        $mode = $this->getPostType()->getData('post_collection_style');
        return !empty($mode) ? $mode : 'grid';
    }

    /**
     * @param $post
     * @param $attrCode
     * @return mixed
     */
    public function getAttributeValue($post, $attrCode)
    {
        $postModel = $this->postDataHelper->getPostById($post->getId());
        return $this->postDataHelper->getAttributeValue($postModel, $attrCode);
    }

    /**
     * @return mixed
     */
    public function getAttribute()
    {
        $mode = $this->getMode();
        if ($mode == 'gird') {
            $isShowInPostType = 'display_on_post_grid_tile';
        } elseif ($mode == 'list') {
            $isShowInPostType = 'display_on_post_list_tile';
        } else {
            $isShowInPostType = 'display_on_post_table';
        }

        $post = $this->getFirstPost();
        return $this->postDataHelper->getPostAttribute($post)->addFieldToFilter($isShowInPostType, ['neq' => 0]);
    }

    /**
     * @return \Magento\Framework\DataObject
     */
    public function getFirstPost(){
        $typeId = $this->getPostType()->getId();
        return $this->postHelper->getPostCollectionByTypeId($typeId)->getFirstItem();
    }


    /**
     * @param $post \Omnyfy\ContentPosts\Model\Post
     * @return string
     */
    public function getUrlPost($post){
        $postTypeUrl = $this->getPostType()->getPageUrl();
        $postUrl = $post->getData('identifier');
        $url = $postTypeUrl . '/' . $postUrl;
        return $this->getUrl($url);
    }

    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        $paramCatId = $this->request->getParam('cat');
        if(empty($paramCatId)) {
            $postType = $this->getPostType();
            $this->pageConfig->getTitle()->set(__($postType->getTypeName()));
            $paramCatId = $postType->getRootCategory();
        } else {
            $this->pageConfig->getTitle()->set($this->postDataHelper->getMetaTitle($paramCatId));
        }

        $this->pageConfig->setKeywords($this->postDataHelper->getMetaKeywords($paramCatId));
        $this->pageConfig->setDescription($this->postDataHelper->getMetaDescription($paramCatId));
        $this->pageConfig->addRemotePageAsset(
            $this->postDataHelper->getCategoryUrl($paramCatId),
            'canonical',
            ['attributes' => ['rel' => 'canonical']]
        );

        if ($this->getPostCollection()) {
            $pager = $this->getLayout()->createBlock(
                'Magento\Theme\Block\Html\Pager',
                'post.type.pager'
            )->setAvailableLimit(array(12=>12,24=>24,36=>36))->setShowPerPage(true)->setCollection(
                $this->getPostCollection()
            );
            $this->setChild('pager', $pager);

            $this->getPostCollection()->load();
        }

        return $this;
    }

    public function getPagerHtml()
    {
        return $this->getChildHtml('pager');
    }

    public function getAttributePostType(){
        $searchCriteria = $this->searchCriteriaBuilder
            ->create();
        $attributes = $this->attributeRepository->getList($searchCriteria)->getItems();
        $attributePostType = [];
        foreach ($attributes as $attribute){
            $attributePostType[$attribute->getAttributeCode()] = $attribute;
        }
        return $attributePostType;
    }

    /**
     * @return mixed
     */
    public function getCurrentSortBy() {
        $postType = $this->getPostType();
        return $postType->getCurrentSortBy($postType);
    }

    /**
     * Convert to current store timezone
     * @return datetime
     */
    public function formatDateTime($dateTime, $format) {
        return $this->postDataHelper->formatDateTime($dateTime, $format);
    }

    protected function getPostIds($attribute, $value){
        /* @var PostAttributeInterface $attribute*/
        $postIds = [];
        $select = $this->connection->select()->from(['pev' => 'omnyfy_post_post_entity_varchar'],['entity_id','value'])
            ->join(['ea' => 'eav_attribute'],"pev.attribute_id = ea.attribute_id and attribute_code = '{$attribute->getAttributeCode()}'",'');
        $allValue = $this->connection->fetchAll($select);
        foreach ($allValue as $item){
            $correctValue = explode(',',$item['value']);
            foreach ($value as $v){
                if((in_array($v,$correctValue) && !in_array($item['entity_id'],$postIds))){
                    $postIds[] = $item['entity_id'];
                }
            }
        }
        return $postIds;
    }
}
