<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post\Form\Modifier;

use Omnyfy\ContentPosts\Api\Data\PostAttributeInterface;
use Omnyfy\ContentPosts\Api\PostAttributeGroupRepositoryInterface;
use Omnyfy\ContentPosts\Api\PostAttributeRepositoryInterface;
use Omnyfy\ContentPosts\Model\Post\PostInterface;
use Omnyfy\ContentPosts\Model\PostTypeRepository;
use Omnyfy\ContentPosts\Model\Resource\Eav\Attribute as EavAttribute;
use Omnyfy\ContentPosts\Model\Resource\Eav\AttributeFactory as EavAttributeFactory;
use Magento\Eav\Api\Data\AttributeGroupInterface;
use Magento\Eav\Api\Data\AttributeInterface;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrderBuilder;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Filter\Translit;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Form\Field;
use Magento\Ui\Component\Form\Fieldset;
use Omnyfy\ContentPosts\Ui\DataProvider\Post\EavValidationRules;
use Magento\Ui\DataProvider\Mapper\FormElement as FormElementMapper;
use Magento\Ui\DataProvider\Mapper\MetaProperties as MetaPropertiesMapper;
use Magento\Ui\Component\Form\Element\Wysiwyg as WysiwygElement;
use Omnyfy\ContentPosts\Model\Attribute\ScopeOverriddenValue;
use Magento\Framework\Locale\CurrencyInterface;
use Magento\Backend\Model\Session as BackendSession;
use Omnyfy\ContentPosts\Model\Config\Source\Vendors as VendorsSource;

class Eav extends AbstractModifier
{
    const SORT_ORDER_MULTIPLIER = 10;

    /**
     * @var PostInterface
     */
    protected $post;

    /**
     * @var Config
     */
    protected $eavConfig;

    /**
     * @var EavValidationRules
     */
    protected $postEavValidationRules;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var GroupCollectionFactory
     */
    protected $groupCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var FormElementMapper
     */
    protected $formElementMapper;

    /**
     * @var MetaPropertiesMapper
     */
    protected $metaPropertiesMapper;

    /**
     * @var PostAttributeGroupRepositoryInterface
     */
    protected $attributeGroupRepository;

    /**
     * @var SearchCriteriaBuilder
     */
    protected $searchCriteriaBuilder;

    /**
     * @var PostAttributeRepositoryInterface
     */
    protected $attributeRepository;

    /**
     * @var SortOrderBuilder
     */
    protected $sortOrderBuilder;

    /**
     * @var EavAttributeFactory
     */
    protected $eavAttributeFactory;

    /**
     * @var Translit
     */
    protected $translitFilter;

    /**
     * @var ArrayManager
     */
    protected $arrayManager;

    /**
     * @var ScopeOverriddenValue
     */
    private $scopeOverriddenValue;

    /**
     * @var array
     */
    private $attributesToDisable;

    /**
     * @var array
     */
    protected $attributesToEliminate;

    /**
     * @var DataPersistorInterface
     */
    protected $dataPersistor;

    /**
     * @var BackendSession
     */
    protected $_session;

    protected $registry;

    /**
     * @var EavAttribute[]
     */
    private $attributes = [];

    /**
     * @var AttributeGroupInterface[]
     */
    private $attributeGroups = [];

    /**
     * @var array
     */
    private $canDisplayUseDefault = [];

    /**
     * @var array
     */
    private $bannedInputTypes = ['media_image'];

    /**
     * @var array
     */
    private $prevSetAttributes;

    /**
     * @var CurrencyInterface
     */
    private $localeCurrency;

    private $defaultAttributeSetId = null;
    /**
     * @var PostTypeRepository
     */
    private $postTypeRepository;
    /**
     * @var \Omnyfy\ContentPosts\Model\Config\Source\CategoryPath
     */
    private $categoryPath;
    /**
     * @var mixed|string[]
     */
    private $attributesToHidden;
    /**
     * @var VendorsSource
     */
    private $vendorsSource;
    private $status;
    /**
     * @var \Omnyfy\ContentPosts\Helper\Post
     */
    private $postHlp;

    public function __construct(
        VendorsSource $vendorsSource,
        PostTypeRepository $postTypeRepository,
        PostInterface $post,
        EavValidationRules $postEavValidationRules,
        Config $eavConfig,
        RequestInterface $request,
        GroupCollectionFactory $groupCollectionFactory,
        StoreManagerInterface $storeManager,
        FormElementMapper $formElementMapper,
        MetaPropertiesMapper $metaPropertiesMapper,
        PostAttributeGroupRepositoryInterface $attributeGroupRepository,
        PostAttributeRepositoryInterface $attributeRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        SortOrderBuilder $sortOrderBuilder,
        EavAttribute $eavAttribute,
        EavAttributeFactory $eavAttributeFactory,
        Translit $translitFilter,
        ArrayManager $arrayManager,
        ScopeOverriddenValue $scopeOverriddenValue,
        DataPersistorInterface $dataPersistor,
        BackendSession $session,
        CurrencyInterface $localeCurrency,
        \Omnyfy\ContentPosts\Model\Config\Source\CategoryPath $categoryPath,
        \Omnyfy\ContentPosts\Model\Config\Source\PostStatus $status,
        \Omnyfy\ContentPosts\Helper\Post $postHlp,
        $attributesToDisable = [],
        $attributesToHidden = ['related_vendor_ids','related_post_ids','related_product_ids'],
        $attributesToEliminate = ['attribute_set_id', 'type_id','post_status']
    ){
        $this->vendorsSource = $vendorsSource;
        $this->postTypeRepository = $postTypeRepository;
        $this->post = $post;
        $this->postEavValidationRules = $postEavValidationRules;
        $this->eavConfig = $eavConfig;
        $this->request = $request;
        $this->groupCollectionFactory = $groupCollectionFactory;
        $this->storeManager = $storeManager;
        $this->formElementMapper = $formElementMapper;
        $this->metaPropertiesMapper = $metaPropertiesMapper;
        $this->attributeGroupRepository = $attributeGroupRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->attributeRepository = $attributeRepository;
        $this->sortOrderBuilder = $sortOrderBuilder;
        $this->eavAttribute = $eavAttribute;
        $this->eavAttributeFactory = $eavAttributeFactory;
        $this->translitFilter = $translitFilter;
        $this->arrayManager = $arrayManager;
        $this->scopeOverriddenValue = $scopeOverriddenValue;
        $this->dataPersistor = $dataPersistor;
        $this->attributesToDisable = $attributesToDisable;
        $this->attributesToHidden = $attributesToHidden;
        $this->attributesToEliminate = $attributesToEliminate;
        $this->_session = $session;
        $this->localeCurrency = $localeCurrency;
        $this->categoryPath = $categoryPath;
        $this->status = $status;
        $this->postHlp = $postHlp;
    }

    public function modifyMeta(array $meta)
    {
        $post = $this->post->getPost();
        if(!empty($post->getTypeId())) {
            $typeId = $post->getTypeId();
        } else {
            $typeId = $this->request->getParam('type_id');
        }
        $postType = $this->postTypeRepository->getById($typeId);
        if (empty($post->getId())) {
            $this->defaultAttributeSetId = $this->getAttributeSetId();
        }

        $sortOrder = 0;

        $groups = $this->preloadRelatedFields($this->getGroups());

        foreach ($groups as $groupCode => $group) {
            $attributes = !empty($this->getAttributes()[$groupCode]) ? $this->getAttributes()[$groupCode] : [];

            if ($attributes) {
                $meta[$groupCode]['children'] = $this->getAttributesMeta($attributes, $groupCode);
                $meta[$groupCode]['arguments']['data']['config']['componentType'] = Fieldset::NAME;
                $meta[$groupCode]['arguments']['data']['config']['label'] = __($group->getAttributeGroupName());
                $meta[$groupCode]['arguments']['data']['config']['collapsible'] = false;
                $meta[$groupCode]['arguments']['data']['config']['dataScope'] = self::DATA_SCOPE_PRODUCT;
                $meta[$groupCode]['arguments']['data']['config']['sortOrder'] =
                    $sortOrder * self::SORT_ORDER_MULTIPLIER;
                $meta[$groupCode]['arguments']['data']['config']['opened'] = true;

                if(isset($meta[$groupCode]['children']['category_ids'])) {
                    $meta[$groupCode]['children']['category_ids']['arguments']['data']['options'] = $this->categoryPath->toOptionArrayPostForm($postType->getRootCategory());

                    $meta[$groupCode]['children']['category_ids']['arguments']['data']['config'] = [
                        'label' => 'Category',
                        'componentType' => 'field',
                        'formElement' => 'select',
                        'component' => 'Omnyfy_ContentPosts/js/components/new-category-post',
                        'elementTmpl' => 'ui/grid/filters/elements/ui-select',
                        'filterOptions' => true,
                        'chipsEnabled' => true,
                        'showCheckbox' => true,
                        'disableLabel' => true,
                        'multiple' => true,
                        'levelsVisibility' => true,
                        'sortOrder' => 30,
                        'required' => true,

                    ];
                }

                if(isset($meta[$groupCode]['children']['vendor_id'])) {
                    $vendorInfo = $this->_session->getVendorInfo();
                    $isAssignmentVendor = $postType->getData('is_vendor_assignment_enabled');
                    if($isAssignmentVendor && empty($vendorInfo)){
                        $meta[$groupCode]['children']['vendor_id']['arguments']['data']['config']  = [
                            'label' => 'Assign To Vendor',
                            'componentType' => 'field',
                            'disableLabel' => true,
                            'filterOptions' => true,
                            'formElement' => 'select',
                            'options' => $this->vendorsSource->toOptionArray(),
                            'visible' => 1,
                            'required' => 1,
                            'multiple' => false,
                            'validation' => ['required-entry' => false]
                        ];
                    } else {
                        $meta[$groupCode]['children']['vendor_id']['arguments']['data']['config']['dataType'] = 'hidden';
                        $meta[$groupCode]['children']['vendor_id']['arguments']['data']['config']['formElement'] = 'hidden';
                    }
                }

                if(isset($meta[$groupCode]['children']['publish_date'])) {
                    $meta[$groupCode]['children']['publish_date']['arguments']['data']['config']['disabled'] = 'true';
                }
            }

            $sortOrder++;
        }
        $meta['general']['children']['is_featured_post']['arguments']['data']['config']  = [
            'label' => 'Is Featured Post',
            'componentType' => 'field',
            'formElement' => 'select',
            'options' => [
                ['value' => 1, 'label' => __('Yes')],
                ['value' => 0, 'label' => __('No')],
            ],
            'visible' => 1,
            'required' => 1,
            'sortOrder' => 30,
        ];

        if($this->postHlp->getShowPostStatus($postType->getId())){
            $meta['general']['children']['post_status']['arguments']['data']['config']  = [
                'label' => 'Post Status',
                'componentType' => 'field',
                'formElement' => 'select',
                'options' => $this->status->toOptionArray(),
                'visible' => 1,
                'required' => 1,
                'sortOrder' => 30,
            ];
        }

        return $meta;
    }

    public function modifyData(array $data)
    {
        if (!$this->post->getPost()->getId() && $this->dataPersistor->get('omnyfy_post_post')) {
            return $this->resolvePersistentData($data);
        }

        $postId = $this->post->getPost()->getId();
        $this->defaultAttributeSetId = $this->getAttributeSetId();

        /** @var string $groupCode */
        foreach (array_keys($this->getGroups()) as $groupCode) {
            /** @var PostAttributeInterface[] $attributes */
            $attributes = !empty($this->getAttributes()[$groupCode]) ? $this->getAttributes()[$groupCode] : [];

            foreach ($attributes as $attribute) {
                $attribute= $this->eavAttribute->loadByCode($attribute->getEntityTypeId(), $attribute->getAttributeCode());
                if (null !== ($attributeValue = $this->setupAttributeData($attribute))) {
                    if ($attribute->getFrontendInput() === 'price' && is_scalar($attributeValue)) {
                        $attributeValue = $this->formatPrice($attributeValue);
                    }
                    if (('image' === $attribute->getFrontendInput() || 'media_image' === $attribute->getFrontendInput())
                        && is_scalar($attributeValue)) {
                        $attributeValue = $this->prepareImageValue($attributeValue, $attribute->getAttributeCode());
                    }
                    $data[$postId][self::DATA_SOURCE_DEFAULT][$attribute->getAttributeCode()] = $attributeValue;
                }
            }
        }

        $data['id'] = $postId;
        $data[$postId][self::DATA_SOURCE_DEFAULT]['id'] = $postId;
        if(isset($data[$postId][self::DATA_SOURCE_DEFAULT]['category_ids'])) {
            $data[$postId][self::DATA_SOURCE_DEFAULT]['category_ids'] = explode(
                ',',
                $data[$postId][self::DATA_SOURCE_DEFAULT]['category_ids']
            );
        }
        if(empty($data[$postId][self::DATA_SOURCE_DEFAULT]['type_id'])) {
            $data[$postId][self::DATA_SOURCE_DEFAULT]['type_id'] = $this->request->getParam('type_id');
        }
        $data[$postId][self::DATA_SOURCE_DEFAULT]['post_status'] = $this->post->getPost()->getData('post_status');
        $data[$postId][self::DATA_SOURCE_DEFAULT]['is_featured_post'] = $this->post->getPost()->getData('is_featured_post');
        return $data;
    }

    /**
     * Get attributes meta
     *
     * @param PostAttributeInterface[] $attributes
     * @param string $groupCode
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getAttributesMeta(array $attributes, $groupCode)
    {
        $meta = [];

        foreach ($attributes as $sortOrder => $attribute) {
            if (in_array($attribute->getAttributeCode(), $this->attributesToEliminate)) {
                continue;
            }

            $attribute= $this->eavAttribute->loadByCode($attribute->getEntityTypeId(), $attribute->getAttributeCode());
            $meta[$attribute->getAttributeCode()] = $this->setupAttributeMeta($attribute, $groupCode, $sortOrder);
            if ($attribute->getData('frontend_input') == 'datetime') {
                $dateFormat = $this->postHlp->getDateFormatByLocale();
                $meta[$attribute->getAttributeCode()]['arguments']['data']['config']['options'] = [
                    'dateFormat' => $dateFormat,
                    'timeFormat' => 'HH:mm:ss',
                    'showsTime' => true,
                ];
            }
            if ($attribute->getData('frontend_input') == 'date') {
                $dateFormat = $this->postHlp->getDateFormatByLocale();
                $meta[$attribute->getAttributeCode()]['arguments']['data']['config']['options'] = [
                    'dateFormat' => $dateFormat
                ];
            }

        }

        return $meta;
    }

    /**
     * Add container children
     *
     * @param array $attributeContainer
     * @param $attribute
     * @param string $groupCode
     * @param int $sortOrder
     * @return array
     * @api
     */
    public function addContainerChildren(
        array $attributeContainer,
              $attribute,
              $groupCode,
              $sortOrder
    ) {
        foreach ($this->getContainerChildren($attribute, $groupCode, $sortOrder) as $childCode => $child) {
            $attributeContainer['children'][$childCode] = $child;
        }

        $attributeContainer = $this->arrayManager->merge(
            ltrim(static::META_CONFIG_PATH, ArrayManager::DEFAULT_PATH_DELIMITER),
            $attributeContainer,
            [
                'sortOrder' => $sortOrder * self::SORT_ORDER_MULTIPLIER,
                // TODO: Eliminate this in scope of MAGETWO-51364
                'scopeLabel' => $this->getScopeLabel($attribute),
            ]
        );

        return $attributeContainer;
    }

    /**
     * Retrieve container child fields
     *
     * @param $attribute
     * @param string $groupCode
     * @param int $sortOrder
     * @return array
     * @api
     */
    public function getContainerChildren($attribute, $groupCode, $sortOrder)
    {
        if (!($child = $this->setupAttributeMeta($attribute, $groupCode, $sortOrder))) {
            return [];
        }

        return [$attribute->getAttributeCode() => $child];
    }

    /**
     * Resolve data persistence
     *
     * @param array $data
     * @return array
     */
    private function resolvePersistentData(array $data)
    {
        $persistentData = (array)$this->dataPersistor->get('omnyfy_post_post');
        $this->dataPersistor->clear('omnyfy_post_post');
        $postId = $this->post->getPost()->getId();

        if (empty($data[$postId][self::DATA_SOURCE_DEFAULT])) {
            $data[$postId][self::DATA_SOURCE_DEFAULT] = [];
        }

        $data[$postId] = array_replace_recursive(
            $data[$postId][self::DATA_SOURCE_DEFAULT],
            $persistentData
        );

        return $data;
    }


    /**
     * Return prev set id
     *
     * @return int
     */
    private function getPreviousSetId()
    {
        return (int)$this->request->getParam('prev_set_id', 0);
    }

    /**
     * Retrieve groups
     *
     * @return AttributeGroupInterface[]
     */
    private function getGroups()
    {
        if (!$this->attributeGroups) {
            $searchCriteria = $this->prepareGroupSearchCriteria()->create();
            $attributeGroupSearchResult = $this->attributeGroupRepository->getList($searchCriteria);
            $generalGroup = [];
            foreach ($attributeGroupSearchResult->getItems() as $group) {
                if($group->getData('attribute_group_code') == 'general'){
                    $generalGroup = [$this->calculateGroupCode($group) => $group];
                    continue;
                }
                $this->attributeGroups[$this->calculateGroupCode($group)] = $group;

            }
            if(!empty($generalGroup)) {
                $this->attributeGroups = array_merge($generalGroup, $this->attributeGroups);
            }
        }

        return $this->attributeGroups;
    }

    /**
     * Initialize attribute group search criteria with filters.
     *
     * @return SearchCriteriaBuilder
     */
    private function prepareGroupSearchCriteria()
    {
        return $this->searchCriteriaBuilder->addFilter(
            AttributeGroupInterface::ATTRIBUTE_SET_ID,
            $this->getAttributeSetId()
        );
    }

    /**
     * Return current attribute set id
     *
     * @return int|null
     */
    private function getAttributeSetId()
    {
        $attributeSetId = $this->post->getPost()->getAttributeSetId();
        if(!$attributeSetId){
            $typeId = $this->request->getParam('type_id');
            $attributeSetId = $this->postTypeRepository->getById($typeId)->getPostAttributeSetId();
        }
        return $attributeSetId;
    }

    /**
     * Retrieve attributes
     *
     * @return PostAttributeInterface[]
     */
    private function getAttributes()
    {
        if (!$this->attributes) {
            foreach ($this->getGroups() as $group) {
                $this->attributes[$this->calculateGroupCode($group)] = $this->loadAttributes($group);
            }
        }

        return $this->attributes;
    }

    /**
     * Loading post attributes from group
     *
     * @param AttributeGroupInterface $group
     * @return PostAttributeInterface[]
     */
    private function loadAttributes(AttributeGroupInterface $group)
    {
        $attributes = [];
        $sortOrder = $this->sortOrderBuilder
            ->setField('sort_order')
            ->setAscendingDirection()
            ->create();
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(AttributeGroupInterface::GROUP_ID, $group->getAttributeGroupId())
            ->addFilter(PostAttributeInterface::IS_VISIBLE, 1)
            ->addSortOrder($sortOrder)
            ->create();
        $groupAttributes = $this->attributeRepository->getList($searchCriteria)->getItems();
        foreach ($groupAttributes as $attribute) {
            $attributes[] = $attribute;
        }

        return $attributes;
    }

    /**
     * Get attribute codes of prev set
     *
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    private function getPreviousSetAttributes()
    {
        if ($this->prevSetAttributes === null) {
            $searchCriteria = $this->searchCriteriaBuilder
                ->addFilter('attribute_set_id', $this->getPreviousSetId())
                ->create();
            $attributes = $this->attributeRepository->getList($searchCriteria)->getItems();
            $this->prevSetAttributes = [];
            foreach ($attributes as $attribute) {
                $this->prevSetAttributes[] = $attribute->getAttributeCode();
            }
        }

        return $this->prevSetAttributes;
    }

    /**
     * Check is post already new or we trying to create one.
     *
     * @return bool
     */
    private function isPostExists()
    {
        return (bool) $this->post->getPost()->getId();
    }

    /**
     * Initial meta setup
     *
     * @param  $attribute
     * @param string $groupCode
     * @param int $sortOrder
     * @return array
     * @throws \Magento\Framework\Exception\LocalizedException
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @api
     */
    public function setupAttributeMeta($attribute, $groupCode, $sortOrder)
    {
        $configPath = ltrim(static::META_CONFIG_PATH, ArrayManager::DEFAULT_PATH_DELIMITER);

        $meta = $this->arrayManager->set($configPath, [], [
            'dataType' => $attribute->getFrontendInput(),
            'formElement' => $this->getFormElementsMapValue($attribute->getFrontendInput()),
            'visible' => $attribute->getIsVisible(),
            'required' => $attribute->getIsRequired(),
            'notice' => $attribute->getNote(),
            'default' => (!$this->isPostExists()) ? $attribute->getDefaultValue() : null,
            'label' => __($attribute->getDefaultFrontendLabel()),
            'code' => $attribute->getAttributeCode(),
            'source' => $groupCode,
            'scopeLabel' => $this->getScopeLabel($attribute),
            'globalScope' => $this->isScopeGlobal($attribute),
            'sortOrder' => $sortOrder * self::SORT_ORDER_MULTIPLIER,
            'tooltip' => $attribute->getToolTip() ? [
                'description' => $attribute->getToolTip()
            ] : false,
        ]);

        // TODO: Refactor to $attribute->getOptions() when MAGETWO-48289 is done
        $attributeModel = $this->getAttributeModel($attribute);
        if ($attributeModel->usesSource()) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'options' => $attributeModel->getSource()->getAllOptions(),
            ]);
        }

        if ($this->canDisplayUseDefault($attribute)) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'service' => [
                    'template' => 'ui/form/element/helper/service',
                ]
            ]);
        }

        if (!$this->arrayManager->exists($configPath . '/componentType', $meta)) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'componentType' => Field::NAME,
            ]);
        }

        $staticAttributes = [
            'location_name',
            'address_full',
            'address',
            'suburd',
            'region_id',
            'region',
            'country',
            'custom_address',
            'custom_suburd',
            'custom_region_id',
            'custom_region',
            'custom_country',
            'address_is_valid',
            'latitude',
            'longitude',
            'postcode',
            'post_status',
            'is_external_link_enable',
            'external_link_button_url',
            'external_link_button_label',
            'external_link_button_display',
            'is_featured_post',
            'external_target'
        ];

        $this->attributesToHidden = array_merge($this->attributesToHidden, $staticAttributes);

        $this->attributesToDisable = array_merge($this->attributesToDisable, $staticAttributes);

        if (in_array($attribute->getAttributeCode(), $this->attributesToDisable)) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'disabled' => true,
            ]);
        }

        if (in_array($attribute->getAttributeCode(), $this->attributesToHidden)) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'dataType' => 'hidden',
                'formElement' => 'hidden',
                'required' => 'false'
            ]);
        }
        // TODO: getAttributeModel() should not be used when MAGETWO-48284 is complete
        $childData = $this->arrayManager->get($configPath, $meta, []);
        if (($rules = $this->postEavValidationRules->build($this->getAttributeModel($attribute), $childData))) {
            $meta = $this->arrayManager->merge($configPath, $meta, [
                'validation' => $rules,
            ]);
        }

        $meta = $this->addUseDefaultValueCheckbox($attribute, $meta);

        switch ($attribute->getFrontendInput()) {
            case 'boolean':
                $meta = $this->customizeCheckbox($attribute, $meta);
                break;
            case 'textarea':
                $meta = $this->customizeWysiwyg($attribute, $meta);
                break;
            case 'price':
                $meta = $this->customizePriceAttribute($attribute, $meta);
                break;
            case 'media_image':
            case 'image':
                $meta = $this->customiseImageAttribute($attribute, $meta);
                break;
            case 'gallery':
                // Gallery attribute is being handled by "Images And Videos" section
                $meta = [];
                break;
        }

        return $meta;
    }

    /**
     * @param $attribute
     * @param array $meta
     * @return array
     */
    private function addUseDefaultValueCheckbox($attribute, array $meta)
    {
        $canDisplayService = $this->canDisplayUseDefault($attribute);
        if ($canDisplayService) {
            $meta['arguments']['data']['config']['service'] = [
                'template' => 'ui/form/element/helper/service',
            ];

            $meta['arguments']['data']['config']['disabled'] = !$this->scopeOverriddenValue->containsValue(
                \Omnyfy\ContentPosts\Api\Data\PostsInterface::class,
                $this->post->getPost(),
                $attribute->getAttributeCode(),
                $this->post->getStore()->getId()
            );
        }
        return $meta;
    }

    /**
     * Setup attribute container meta
     *
     * @param $attribute
     * @return array
     * @api
     */
    public function setupAttributeContainerMeta($attribute)
    {
        $containerMeta = $this->arrayManager->set(
            'arguments/data/config',
            [],
            [
                'formElement' => 'container',
                'componentType' => 'container',
                'breakLine' => false,
                'label' => __($attribute->getDefaultFrontendLabel()),
                'required' => $attribute->getIsRequired(),
            ]
        );

        if ($attribute->getIsWysiwygEnabled()) {
            $containerMeta = $this->arrayManager->merge(
                'arguments/data/config',
                $containerMeta,
                [
                    'component' => 'Magento_Ui/js/form/components/group'
                ]
            );
        }

        return $containerMeta;
    }

    /**
     * Setup attribute data
     *
     * @param $attribute
     * @return mixed|null
     * @api
     */
    public function setupAttributeData( $attribute)
    {
        $post = $this->post->getPost();
        $postId = $post->getId();
        $prevSetId = $this->getPreviousSetId();
        $notUsed = !$prevSetId
            || ($prevSetId && !in_array($attribute->getAttributeCode(), $this->getPreviousSetAttributes()));

        if ($postId && $notUsed) {
            return $this->getValue($attribute);
        }

        return null;
    }

    private function customiseImageAttribute($attribute, array $meta)
    {
        if ('image' == $attribute->getFrontendInput() || 'media_image' == $attribute->getFrontendInput()) {
            $meta['arguments']['data']['config']['dataType'] = 'string';
            $meta['arguments']['data']['config']['formElement'] = 'fileUploader';
            $meta['arguments']['data']['config']['elementTmpl'] = 'Omnyfy_ContentPosts/uploader';
            $meta['arguments']['data']['config']['previewTmpl'] = 'Magento_Catalog/image-preview';
            if ('photo' == $attribute->getAttributeCode()) {
                $meta['arguments']['data']['config']['uploaderConfig'] = ['url' => 'omnyfy_contentposts/post_upload/photo'];
            }
            else {
                $meta['arguments']['data']['config']['previewTmpl'] = 'Omnyfy_ContentPosts/media-preview';
                $meta['arguments']['data']['config']['uploaderConfig'] = ['url' => 'omnyfy_contentposts/post_upload/media'];
            }

        }

        return $meta;
    }

    /**
     * Customize checkboxes
     *
     * @param $attribute
     * @param array $meta
     * @return array
     */
    private function customizeCheckbox($attribute, array $meta)
    {
        if ($attribute->getFrontendInput() === 'boolean') {
            $meta['arguments']['data']['config']['prefer'] = 'toggle';
            $meta['arguments']['data']['config']['valueMap'] = [
                'true' => '1',
                'false' => '0',
            ];
        }

        return $meta;
    }

    /**
     * Customize attribute that has price type
     *
     * @param $attribute
     * @param array $meta
     * @return array
     */
    private function customizePriceAttribute($attribute, array $meta)
    {
        if ($attribute->getFrontendInput() === 'price') {
            $store = $this->storeManager->getStore();

            $meta['arguments']['data']['config']['addbefore']
                = $this->localeCurrency->getCurrency($store->getBaseCurrencyCode())->getSymbol();
        }

        return $meta;
    }

    /**
     * Add wysiwyg properties
     *
     * @param $attribute
     * @param array $meta
     * @return array
     */
    private function customizeWysiwyg($attribute, array $meta)
    {
        if (!$attribute->getIsWysiwygEnabled()) {
            return $meta;
        }

        $meta['arguments']['data']['config']['formElement'] = WysiwygElement::NAME;
        $meta['arguments']['data']['config']['wysiwyg'] = true;
        $meta['arguments']['data']['config']['wysiwygConfigData'] = [
            'add_variables' => false,
            'add_widgets' => false,
            'add_directives' => true,
            'use_container' => true,
            'container_class' => 'hor-scroll',
        ];

        return $meta;
    }

    /**
     * Retrieve form element
     *
     * @param string $value
     * @return mixed
     */
    private function getFormElementsMapValue($value)
    {
        $valueMap = $this->formElementMapper->getMappings();

        return isset($valueMap[$value]) ? $valueMap[$value] : $value;
    }

    /**
     * Retrieve attribute value
     *
     * @param $attribute
     * @return mixed
     */
    private function getValue($attribute)
    {
        $post = $this->post->getPost();

        return $post->getData($attribute->getAttributeCode());
    }

    /**
     * Retrieve scope label
     *
     * @param $attribute
     * @return \Magento\Framework\Phrase|string
     */
    private function getScopeLabel($attribute)
    {
        if (
            $this->storeManager->isSingleStoreMode()
            || $attribute->getFrontendInput() === AttributeInterface::FRONTEND_INPUT
        ) {
            return '';
        }

        switch ($attribute->getScope()) {
            case PostAttributeInterface::SCOPE_GLOBAL_TEXT:
                return __('[GLOBAL]');
            case PostAttributeInterface::SCOPE_WEBSITE_TEXT:
                return __('[WEBSITE]');
            case PostAttributeInterface::SCOPE_STORE_TEXT:
                return __('[STORE VIEW]');
        }

        return '';
    }

    /**
     * Whether attribute can have default value
     *
     * @param $attribute
     * @return bool
     */
    private function canDisplayUseDefault($attribute)
    {
        $attributeCode = $attribute->getAttributeCode();

        $post = $this->post->getPost();

        if (isset($this->canDisplayUseDefault[$attributeCode])) {
            return $this->canDisplayUseDefault[$attributeCode];
        }

        return $this->canDisplayUseDefault[$attributeCode] = (
            ($attribute->getScope() != PostAttributeInterface::SCOPE_GLOBAL_TEXT)
            && $post
            && $post->getId()
            && $post->getStoreId()
        );
    }

    /**
     * Check if attribute scope is global.
     *
     * @param $attribute
     * @return bool
     */
    private function isScopeGlobal($attribute)
    {
        return $attribute->getScope() === PostAttributeInterface::SCOPE_GLOBAL_TEXT;
    }

    /**
     * Load attribute model by attribute data object.
     *
     * TODO: This method should be eliminated when all missing service methods are implemented
     *
     * @param $attribute
     * @return EavAttribute
     */
    private function getAttributeModel($attribute)
    {
        return $this->eavAttributeFactory->create()->load($attribute->getAttributeId());
    }

    /**
     * Calculate group code based on group name.
     *
     * TODO: This logic is copy-pasted from \Magento\Eav\Model\Entity\Attribute\Group::beforeSave
     * TODO: and should be moved to a separate service, which will allow two-way conversion groupName <=> groupCode
     * TODO: Remove after MAGETWO-48290 is complete
     *
     * @param AttributeGroupInterface $group
     * @return string
     */
    private function calculateGroupCode(AttributeGroupInterface $group)
    {
        $attributeGroupCode = $group->getAttributeGroupCode();

        return $attributeGroupCode;
    }

    /**
     * Format price according to the locale of the currency
     *
     * @param mixed $value
     * @return string
     */
    protected function formatPrice($value)
    {
        if (!is_numeric($value)) {
            return null;
        }

        $store = $this->storeManager->getStore();
        $currency = $this->localeCurrency->getCurrency($store->getBaseCurrencyCode());
        $value = $currency->toCurrency($value, ['display' => \Magento\Framework\Currency::NO_SYMBOL]);

        return $value;
    }

    protected function prepareImageValue($value, $code = '')
    {
        $baseUrl = $this->storeManager->getStore()->getBaseUrl(
            \Magento\Framework\UrlInterface::URL_TYPE_MEDIA
        );

        $path = 'media';
        switch(strtolower($code)) {
            case 'photo':
                $path = strtolower($code);
                break;
        }

        $value = str_replace(\Omnyfy\ContentPosts\Api\Data\PostsInterface::BASE_PHOTO_PATH, '', $value);
        $value = str_replace(\Omnyfy\ContentPosts\Api\Data\PostsInterface::BASE_MEDIA_PATH, '', $value);

        return [0=>[
            'name' => $value,
            'url' => $baseUrl . 'omnyfy/post/' . $path . '/' . $value
        ]];
    }

    /**
     * We try to load the group having related fields as top priority
     * @param $groups
     * @return array
     */
    protected function preloadRelatedFields($groups)
    {
        $stopFlag = false;
        foreach ($groups as $groupCode => $group) {
            $attributes = !empty($this->getAttributes()[$groupCode]) ? $this->getAttributes()[$groupCode] : [];

            foreach ($attributes as $attribute) {
                if ($attribute->getAttributeCode() == 'related_post_ids' ||
                    $attribute->getAttributeCode() == 'related_vendor_ids' ||
                    $attribute->getAttributeCode() == 'related_product_ids')
                {
                    $stopFlag = true;
                    break;
                }
            }

            if ($stopFlag){
                $removeGroupCode = $groupCode;
                $removeGroup = $group;
                break;
            }

        }

        unset($groups[$groupCode]);

        $groups = array_merge([$removeGroupCode => $removeGroup], $groups, );

        return $groups;
    }
}
