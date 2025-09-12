<?php


namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab\AddProduct;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended as GridExtended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Catalog\Model\ProductFactory;
use Magento\Framework\Registry;

class Grid extends GridExtended
{
    protected $_defaultLimit = 20;
    protected $_coreRegistry = null;
    protected $_productFactory;

    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        Registry $coreRegistry,
        ProductFactory $productFactory,
        array $data = array()
    ) {
        $this->_productFactory = $productFactory;
        $this->_coreRegistry = $coreRegistry;
        parent::__construct($context, $backendHelper, $data);
    }

    public function getGridUrl()
    {
        return $this->getUrl('omnyfy_contentposts/post/grid', array('_current' => true));
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setId('postProductGrid');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('asc');
        $this->setUseAjax(true);
    }

    protected function _addColumnFilterToCollection($column)
    {
        $this->setDefaultFilter(array('category' => 20));
        // Set custom filter for in category flag
        if ($column->getId() == 'in_location') {
            $productIds = $this->_getSelectedProducts();
            if (empty($productIds)) {
                $productIds = 0;
            }

            if ($column->getFilter()->getValue()) {
                $this->getCollection()->addFieldToFilter('entity_id', array('in' => $productIds));
            } elseif (!empty($productIds)) {
                $this->getCollection()->addFieldToFilter('entity_id', array('nin' => $productIds));
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }

        return $this;
    }

    private function _getSelectedProducts()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedProductId();
        $productIds = $postModel->getData('product_id');
        if ($productIds) {
            return $productIds;
        }
        return [];
    }

    protected function _prepareCollection()
    {
        $productCollection = $this->_productFactory->create()->getCollection();
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if($postModel){
            $postId = (int)$postModel->getId();
        } else {
            $postId = 0;
        }
        $productCollection->addAttributeToSelect(
            'name'
        )->addAttributeToSelect(
            'sku'
        )->addAttributeToSelect(
            'price'
        );
        $connection = $productCollection->getConnection();
        $productCollection->getSelect()->joinLeft(
            ['cq' => $connection->getTableName('omnyfy_post_product')],
            "e.entity_id = cq.product_id AND cq.post_id = {$postId}",
            'product_id'
        )->order('product_id DESC');

        $this->setCollection($productCollection);

        return parent::_prepareCollection();
    }

    protected function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    protected function _prepareFilterButtons()
    {
        parent::_prepareFilterButtons();
    }

    protected function _prepareColumns()
    {
        $this
            ->addColumn(
                'in_location',
                array(
                    'type' => 'checkbox',
                    'name' => 'in_map',
                    'values' => $this->_getSelectedProducts(),
                    'index' => 'entity_id',
                    'header_css_class' => 'col-select col-massaction',
                    'column_css_class' => 'col-select col-massaction',
                    'filter' => false,
                )
            )
            ->addColumn(
                'entity_id',
                array(
                    'header' => __('ID'),
                    'index' => 'entity_id',
                )
            )
            ->addColumn(
                'product_name',
                array(
                    'header' => __('Name'),
                    'index' => 'name',
                )
            )
            ->addColumn(
                'product_sku',
                array(
                    'header' => __('Sku'),
                    'index' => 'sku',
                )
            )
            ->addColumn(
                'product_price',
                array(
                    'header' => __('Price'),
                    'index' => 'price',
                )
            );

        // todo: render status bar on grid

        return parent::_prepareColumns();
    }
}
