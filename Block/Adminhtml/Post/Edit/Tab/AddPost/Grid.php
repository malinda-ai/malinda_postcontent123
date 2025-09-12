<?php


namespace Omnyfy\ContentPosts\Block\Adminhtml\Post\Edit\Tab\AddPost;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended as GridExtended;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Framework\Registry;
use Omnyfy\ContentPosts\Model\PostFactory;
use Magento\Backend\Model\Session as BackendSession;

class Grid extends GridExtended
{
    protected $_defaultLimit = 20;
    protected $_coreRegistry = null;
    protected $_postFactory;
    protected $request;
    private $session;

    public function __construct(
        BackendSession $session,
        Context $context,
        BackendHelper $backendHelper,
        Registry $coreRegistry,
        PostFactory $postFactory,
        \Magento\Framework\App\Request\Http $request,
        array $data = []
    ) {
        $this->session = $session;
        $this->_postFactory = $postFactory;
        $this->_coreRegistry = $coreRegistry;
        $this->request = $request;
        parent::__construct($context, $backendHelper, $data);
    }

    public function getCategory()
    {
        $location = $this->_coreRegistry->registry('post');

        return $location;
    }

    public function getGridUrl()
    {
        return $this->getUrl('omnyfy_contentposts/post/gridPost', array('_current' => true));
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setId('postPostGrid');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('asc');
        $this->setUseAjax(true);
    }

    protected function _addColumnFilterToCollection($column)
    {
        $this->setDefaultFilter(['category' => 20]);
        // Set custom filter for in category flag
        if ($column->getId() == 'in_location') {
            $postIds = $this->_getSelectedPosts();
            if (empty($postIds)) {
                $postIds = 0;
            }

            if ($column->getFilter()->getValue()) {
                $this->getCollection()->addFieldToFilter('entity_id', ['in' => $postIds]);
            } elseif (!empty($productIds)) {
                $this->getCollection()->addFieldToFilter('entity_id', ['nin' => $postIds]);
            }
        } else {
            parent::_addColumnFilterToCollection($column);
        }

        return $this;
    }

    private function _getSelectedPosts()
    {
        $postModel = $this->_coreRegistry->registry('current_omnyfy_contentposts_post');
        if(!$postModel){
            return [];
        }
        $postModel->loadRelatedPostId();
        $postIds = $postModel->getData('related_post_id');
        if ($postIds) {
            return $postIds;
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
        $collection = $this->_postFactory->create()->getCollection()
            ->addFieldToSelect(
                'entity_id'
            )->addFieldToSelect(
                'title'
            )->addFieldToSelect(
                'post_type_excerpt'
            )->addFieldToSelect(
                'publish_date'
            )
            ->addFieldToFilter(
                'entity_id',
                ['neq'=>$this->request->getParam('id')]
            );

        $vendorData = $this->getVendor();
        if (!empty($vendorData) && isset($vendorData['vendor_id'])) {
            $collection->addFieldToFilter('vendor_id', $vendorData['vendor_id']);
        }

        $connection = $collection->getConnection();
        $collection->getSelect()->joinLeft(
            ['cq' => $connection->getTableName('omnyfy_post_related_post')],
            "e.entity_id = cq.related_post_id AND cq.post_id = {$postId}",
            'related_post_id'
        )->order('related_post_id DESC');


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
                [
                    'type' => 'checkbox',
                    'name' => 'in_map',
                    'values' => $this->_getSelectedPosts(),
                    'index' => 'entity_id',
                    'header_css_class' => 'col-select col-massaction',
                    'column_css_class' => 'col-select col-massaction',
                    'filter' => false,
                ]
            )
            ->addColumn(
                'entity_id',
                [
                    'header' => __('ID'),
                    'index' => 'entity_id',
                ]
            )
            ->addColumn(
                'title',
                [
                    'header' => __('Title'),
                    'index' => 'title',
                ]
            )
            ->addColumn(
                'post_type_excerpt',
                [
                    'header' => __('Post type excerpt'),
                    'index' => 'post_type_excerpt',
                ]
            )->addColumn(
                'publish_date',
                [
                    'header' => __('Publish date'),
                    'index' => 'publish_date',
                    'renderer' => 'Omnyfy\ContentPosts\Block\Adminhtml\Post\Renderer\PublishDate'
                ]
            );

        // todo: render status bar on grid

        return parent::_prepareColumns();
    }

    protected function getVendor()
    {
        return $this->session->getVendorInfo();
    }
}
