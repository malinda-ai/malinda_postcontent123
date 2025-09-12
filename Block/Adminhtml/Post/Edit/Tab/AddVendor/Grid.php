<?php


namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab\AddVendor;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended as GridExtended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Framework\Registry;
use Omnyfy\Vendor\Model\VendorFactory;
use Omnyfy\ContentPosts\Model\Resource\Vendor\CollectionFactory as VendorCollectionFactory;

class Grid extends GridExtended
{
    protected $_defaultLimit = 20;
    protected $_coreRegistry = null;
    protected $_vendorFactory;
    protected $vendorCollectionFactory;

    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        Registry $coreRegistry,
        VendorFactory $vendorFactory,
        VendorCollectionFactory $vendorCollectionFactory,
        array $data = []
    ) {
        $this->_vendorFactory = $vendorFactory;
        $this->_coreRegistry = $coreRegistry;
        $this->vendorCollectionFactory = $vendorCollectionFactory;
        parent::__construct($context, $backendHelper, $data);
    }

    public function getCategory()
    {
        $location = $this->_coreRegistry->registry('post');

        return $location;
    }

    public function getGridUrl()
    {
        return $this->getUrl('omnyfy_contentposts/post/gridVendor', array('_current' => true));
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setId('postVendorGrid');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('asc');
        $this->setUseAjax(true);
    }

    protected function _addColumnFilterToCollection($column)
    {
        $this->setDefaultFilter(['category' => 20]);
        // Set custom filter for in category flag
        if ($column->getId() == 'in_location') {
            $vendorIds = $this->_getSelectedVendors();
            if (empty($vendorIds)) {
                $vendorIds = 0;
            }

            if ($column->getFilter()->getValue()) {
                $this->getCollection()->addFieldToFilter('entity_id', ['in' => $vendorIds]);
            } elseif (!empty($productIds)) {
                $this->getCollection()->addFieldToFilter('entity_id', ['nin' => $vendorIds]);
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }

        return $this;
    }

    private function _getSelectedVendors()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedVendorId();
        $vendorIds = $postModel->getData('related_vendor_id');
        if ($vendorIds) {
            return $vendorIds;
        }
        return [];
    }

    protected function _prepareCollection()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if($postModel){
            $postId = (int)$postModel->getId();
        } else {
            $postId = 0;
        }
        $collection = $this->vendorCollectionFactory->create()
        ->addFieldToSelect(
            'entity_id'
        )->addFieldToSelect(
            'name'
        )->addFieldToSelect(
            'status'
        )->addFieldToSelect(
            'email'
        );
        $connection = $collection->getConnection();
        $collection->getSelect()->joinLeft(
            ['cq' => $connection->getTableName('omnyfy_post_vendor')],
            "e.entity_id = cq.vendor_id AND cq.post_id = {$postId}",
            'vendor_id'
        )->order('vendor_id DESC');

        $this->setCollection($collection);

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
                    'index' => 'entity_id',
                    'values' => $this->_getSelectedVendors(),
                   'header_css_class' => 'col-select col-massaction',
                    'column_css_class' => 'col-select col-massaction',
                    'filter' => false,
            )
          )
            ->addColumn(
                'entity_id',
                [
                    'header' => __('ID'),
                    'index' => 'entity_id',
                ]
            )
            ->addColumn(
                'name',
                [
                    'header' => __('Name'),
                    'index' => 'name',
                ]
            )
            ->addColumn(
                'status',
                [
                    'header' => __('Status'),
                    'type' => 'options',
                    'options' => [
                        "1" =>  "Active",
                        "0" =>  "Inactive"
                    ],
                    'filter_index' => 'status',
                    'index' => 'status'
                ]
            )->addColumn(
                'email',
                [
                    'header' => __('Email'),
                    'index' => 'email',
                ]
            );

        // todo: render status bar on grid

        return parent::_prepareColumns();
    }


}
