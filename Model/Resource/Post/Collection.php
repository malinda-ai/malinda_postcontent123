<?php

namespace Omnyfy\ContentPosts\Model\Resource\Post;

use Omnyfy\ContentPosts\Model\Config\Source\PostStatus;
use Omnyfy\ContentPosts\Model\Resource\Collection\AbstractCollection;
use Magento\Backend\Model\Session as BackendSession;
use Magento\Framework\App\State as AppState;
use Magento\Store\Model\Store;
use Magento\Backend\Model\Auth\Session as AdminSession;

class Collection extends AbstractCollection
{
    const MAIN_TABLE_ALIAS = 'e';

    protected $_idFieldName = 'entity_id';

    protected $_flatEnabled = [];

    protected $appState;

    protected $helper;

    protected $backendSession;

    protected $useHaversine = false;

    /**
     * @var \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\State
     */
    protected $postFlatState = null;

    protected $_userHelper;

    protected $_adminSession;

    protected $request;

    protected $categoryFactory;

    protected $timezoneInterface;

    public function __construct(
        \Magento\Framework\Data\Collection\EntityFactory $entityFactory,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Data\Collection\Db\FetchStrategyInterface $fetchStrategy,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Magento\Eav\Model\Config $eavConfig,
        \Magento\Framework\App\ResourceConnection $resource,
        \Magento\Eav\Model\EntityFactory $eavEntityFactory,
        \Magento\Eav\Model\ResourceModel\Helper $resourceHelper,
        \Magento\Framework\Validator\UniversalFactory $universalFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        AppState $appState,
        AdminSession $adminSession,
        \Omnyfy\ContentPosts\Model\Indexer\Post\Flat\State $postFlatState,
        \Magento\Framework\App\Request\Http $request,
        \Omnyfy\ContentPosts\Model\CategoryFactory $categoryFactory,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezoneInterface,
        $connection = null
    )
    {
        $this->appState = $appState;
        $this->postFlatState = $postFlatState;
        $this->_adminSession = $adminSession;
        $this->request = $request;
        $this->categoryFactory = $categoryFactory;
        $this->timezoneInterface = $timezoneInterface;
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $eavConfig,
            $resource,
            $eavEntityFactory,
            $resourceHelper,
            $universalFactory,
            $storeManager,
            $connection
        );
    }

    protected function _construct()
    {
        if ($this->isEnabledFlat()) {
            $this->_init('Omnyfy\ContentPosts\Model\Post', 'Omnyfy\ContentPosts\Model\Resource\Post\Flat');
        }
        else {
            $this->_init('Omnyfy\ContentPosts\Model\Post', 'Omnyfy\ContentPosts\Model\Resource\Post');
        }
    }

    protected function _init($model, $entityModel)
    {
        if ($this->isEnabledFlat()) {
            $entityModel = 'Omnyfy\ContentPosts\Model\Resource\Post\Flat';
        }
        return parent::_init($model, $entityModel);
    }

    protected function _prepareStaticFields()
    {
        if ($this->isEnabledFlat()) {
            return $this;
        }
        return parent::_prepareStaticFields();
    }

    protected function _initSelect()
    {
        if ($this->isEnabledFlat()) {
            $this->getSelect()->from(
                [self::MAIN_TABLE_ALIAS => $this->getEntity()->getFlatTableName()],
                null
            );

            $this->addAttributeToSelect($this->getResource()->getDefaultAttributes());
            if ($this->postFlatState->getFlatIndexerHelper()->isAddChildData()) {
                $this->getSelect()->where('e.is_child=?', 0);
                $this->addAttributeToSelect(['child_id', 'is_child']);
            }

        } else {
            if ($this->request->getParam('category_id')) {
                $this->getSelect()->from([self::MAIN_TABLE_ALIAS => $this->getEntity()->getEntityTable()])
                    ->join(
                        ['sc' => $this->getResource()->getTable('omnyfy_post_post_category')],
                        'sc.post_id = ' . self::MAIN_TABLE_ALIAS . '.entity_id'
                    )->where(
                        'sc.category_id NOT IN (?)',
                        $this->otherCateId()
                    )->group(self::MAIN_TABLE_ALIAS .'.entity_id');

            } else {
                $this->getSelect()->from([self::MAIN_TABLE_ALIAS => $this->getEntity()->getEntityTable()]);
            }
        }

        return $this;
    }

    public function currentCateRootId()
    {
        $cate = $this->categoryFactory->create()->load($this->request->getParam('category_id'));
        if ($cate->getData('path') == '') {
            $parentCateId = $cate->getData('category_id');
        } else {
            $parentCateId = explode('/', $cate->getData('path'))[0];
        }
        return $parentCateId;
    }

    public function otherRootCateId()
    {
        $currentRootCate = $this->currentCateRootId();
        $otherCateId = $this->categoryFactory->create()->getCollection()->addFieldToFilter('path', "")->addFieldToFilter('category_id', ['neq' => $currentRootCate])->addFieldToSelect('category_id');
        return $otherCateId->getData();
    }

    public function otherCateId()
    {
        $otherCateRoot = $this->otherRootCateId();
        $result = [];
        foreach ($otherCateRoot as $cate) {
            $result[] = $cate['category_id'];

            $collectionLike = $this->categoryFactory->create()->getCollection();
            $collectionLike->addFieldToFilter('path', ['like' => $cate['category_id'] . '/%'])->addFieldToSelect('category_id');

            foreach ($collectionLike->getData() as $col) {
                $result[] = $col['category_id'];
            }

            $collectionEq = $this->categoryFactory->create()->getCollection();
            $collectionEq->addFieldToFilter('path', $cate['category_id'])->addFieldToSelect('category_id');
            foreach ($collectionEq->getData() as $col) {
                $result[] = $col['category_id'];
            }
        }

        return $result;
    }

    /**
     * @return \Omnyfy\Vendor\Model\Indexer\Vendor\Flat\State
     */
    public function getFlatState()
    {
        return $this->postFlatState;
    }

    public function isEnabledFlat()
    {
        if (!isset($this->_flatEnabled[$this->getStoreId()])) {
            $this->_flatEnabled[$this->getStoreId()] = $this->getFlatState()->isAvailable();
        }
        return $this->_flatEnabled[$this->getStoreId()];
    }

    public function setEntity($entity)
    {
        if ($this->isEnabledFlat() && $entity instanceof \Magento\Framework\Model\ResourceModel\Db\AbstractDb) {
            $this->_entity = $entity;
            return $this;
        }
        return parent::setEntity($entity);
    }

    public function setStore($store)
    {
        parent::setStore($store);
        if ($this->isEnabledFlat()) {
            $this->getEntity()->setStoreId($this->getStoreId());
        }
        return $this;
    }

    public function _loadAttributes($printQuery = false, $logQuery = false)
    {
        if ($this->isEnabledFlat()) {
            return $this;
        }
        return parent::_loadAttributes($printQuery, $logQuery);
    }

    public function addAttributeToSelect($attribute, $joinType = false)
    {
        if ($this->isEnabledFlat()) {
            if (!is_array($attribute)) {
                $attribute = [$attribute];
            }
            foreach ($attribute as $attributeCode) {
                if ($attributeCode == '*') {
                    foreach ($this->getEntity()->getAllTableColumns() as $column) {
                        $this->getSelect()->columns('e.' . $column);
                        $this->_selectAttributes[$column] = $column;
                        $this->_staticFields[$column] = $column;
                    }
                } else {
                    $columns = $this->getEntity()->getAttributeForSelect($attributeCode);
                    if ($columns) {
                        foreach ($columns as $alias => $column) {
                            $this->getSelect()->columns([$alias => 'e.' . $column]);
                            $this->_selectAttributes[$column] = $column;
                            $this->_staticFields[$column] = $column;
                        }
                    }
                }
            }
            return $this;
        }
        return parent::addAttributeToSelect($attribute, $joinType);
    }

    public function addAttributeToSort($attribute, $dir = self::SORT_ORDER_ASC)
    {
        if ($this->isEnabledFlat()) {
            $column = $this->getEntity()->getAttributeSortColumn($attribute);

            if ($column) {
                $this->getSelect()->order("e.{$column} {$dir}");
            } elseif (isset($this->_joinFields[$attribute])) {
                $this->getSelect()->order($this->_getAttributeFieldName($attribute) . ' ' . $dir);
            }

            return $this;
        } else {
            $attrInstance = $this->getEntity()->getAttribute($attribute);
            if ($attrInstance && $attrInstance->usesSource() && !in_array($attribute, $this->getResource()->getDefaultAttributes())) {
                $attrInstance->getSource()->addValueSortToCollection($this, $dir);
                return $this;
            }
        }

        return parent::addAttributeToSort($attribute, $dir);
    }

    public function addIdFilter($postId, $exclude = false)
    {
        if (empty($postId)) {
            $this->_setIsLoaded(true);
            return $this;
        }
        if (is_array($postId)) {
            if (!empty($postId)) {
                if ($exclude) {
                    $condition = ['nin' => $postId];
                } else {
                    $condition = ['in' => $postId];
                }
            } else {
                $condition = '';
            }
        } else {
            if ($exclude) {
                $condition = ['neq' => $postId];
            } else {
                $condition = $postId;
            }
        }
        $this->addFieldToFilter('entity_id', $condition);
        return $this;
    }

    public function addStoreFilter($store = null)
    {
        if ($store === null) {
            $store = $this->getStoreId();
        }
        $store = $this->_storeManager->getStore($store);

        if ($store->getId() != Store::DEFAULT_STORE_ID) {
            $this->setStoreId($store);
        }

        return $this;
    }

    public function addFilterActivePost($status = true, $postStatus = [PostStatus::PUBLISHED])
    {
        $this->addFieldToFilter('is_enable',$status);
        $this->addFieldToFilter('post_status',['in' => $postStatus]);


        // Add filter closing_date
        $this->addAttributeToFilter([
            ['attribute' => 'closing_date', 'null' => true],
            ['attribute' => 'closing_date', 'gteq' => $this->timezoneInterface->date()->format('Y-m-d')]
        ]);

        $this->getSelect()->reset(\Zend_Db_Select::COLUMNS)
            ->columns('title')
            ->columns('feature_image')
            ->columns('author')
            ->columns('post_type_excerpt')
            ->columns('attribute_set_id')
            ->columns('identifier')
            ->columns('publish_date');
        return $this;
    }

}
