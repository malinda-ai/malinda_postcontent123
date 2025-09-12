<?php

namespace Omnyfy\ContentPosts\Model\Config\Source;
use Omnyfy\ContentPosts\Model\CategoryFactory;
/**
 * Used in edit post form
 *
 */
class CategoryTree implements \Magento\Framework\Option\ArrayInterface
{

    /**
     * @var \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory
     */
    protected $_categoryCollectionFactory;

    /**
     * @var array
     */
    protected $_options;

    /**
     * @var array
     */
    protected $_childs;

    /**
     * @var array
     */
    protected $_childsSort;

    /**
     * @var CategoryFactory
     */
    protected CategoryFactory $categoryFactory;

    /**
     * Initialize dependencies.
     *
     * @param \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory $categoryCollectionFactory
     * @param \Magento\Backend\Model\UrlInterface $urlBuilder
     * @param \Magento\Framework\App\Request\Http $request
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        \Omnyfy\ContentPosts\Model\Resource\Category\CollectionFactory $categoryCollectionFactory,
        \Magento\Backend\Model\UrlInterface $urlBuilder,
        \Magento\Framework\App\Request\Http $request,
        CategoryFactory $categoryFactory
    ) {
        $this->_categoryCollectionFactory = $categoryCollectionFactory;
        $this->urlBuilder = $urlBuilder;
        $this->request = $request;
        $this->categoryFactory = $categoryFactory;
    }

    /**
     * Options getter
     *
     * @return array
     */
    public function toOptionArray()
    {
        if ($this->_options === null) {
            $this->_options = $this->_getOptions();
        }
        return $this->_options;
    }

    /**
     * Options getter
     *
     * @param $cateId
     * @return array
     */
    public function toOptionArrayPostForm($cateId)
    {
        if ($this->_options === null) {
            $this->_options = $this->_getOptionsPostForm($cateId);
        }
        return $this->_options;
    }

    protected function _getOptions($itemId = 0)
    {
        $childs = $this->_getChilds();
        $options = [];

        if (isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $item) {
                $data = [
                    'label' => $item->getTitle() .
                        ($item->getIsActive() ? '' : ' (' . __('Disabled') . ')'),
                    'value' => $item->getId(),
                ];
                if (isset($childs[$item->getId()])) {
                    $data['optgroup'] = $this->_getOptions($item->getId());
                }

                $options[] = $data;
            }
        }

        return $options;
    }

    protected function _getOptionsPostForm($cateId)
    {
        $childs =  $this->_getChilds();
        $options = [];
        $itemId = 0;

        if (isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $item) {
                $data = [];
                if ($item->getCategoryId() == $cateId) {
                    $data = [
                        'label' => $item->getTitle() .
                            ($item->getIsActive() ? '' : ' (' . __('Disabled') . ')'),
                        'value' => ($item->getParentIds() ? $item->getPath() . '/' : '') . $item->getId(),
                    ];
                    if (isset($childs[$item->getId()])) {
                        $data['optgroup'] = $this->_getOptions($item->getId());
                    }
                }

                $options[] = $data;
            }
        }

        return $options;
    }
    public function _getChilds()
    {
        if ($this->_childs === null) {
            $this->_childs = $this->_categoryCollectionFactory->create()
                ->getGroupedChilds();
        }
        return $this->_childs;
    }

    public function _getChildsAndSort()
    {
        if ($this->_childsSort === null) {
            $this->_childsSort = $this->_categoryCollectionFactory->create()
                ->setOrder('position', 'asc')
                ->setOrder('title', 'asc')
                ->getGroupedChilds();
        }
        return $this->_childsSort;
    }

    public function getTree($itemId = 0)
    {
        $childs = $this->_getChilds();
        $options = [];
        $html = '';
        $id = $this->request->getParam('id');
        $dataJstree = "";
        if (isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $item) {
                $html .= '<li id="node_' . $item->getId() . '"><a href="' . $this->urlBuilder->getUrl('*/*/edit/', ['id' => $item->getId()]) . '" onclick="document.location=this.href">' . $item->getTitle() . ($item->getIsActive() ? '' : ' (' . __('Disabled') . ')') . '</a>';
                if (isset($childs[$item->getId()])) {
                    $html .= "<ul>" . $this->getTree($item->getId()) . '</ul>';
                }
                $html .= '</li>';
            }
        }
        return $html;
    }

    public function getTreeFilter($itemId = 0)
    {
        $childs = $this->_getChilds();
        if (empty($childs)) {
            return '';
        }
        if ($itemId == 0) {
            $html = '<ul class="items am-filter-items-attr_category_ids am-labels-folding">';
        } else {
            $html = '';
        }
        if (isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $item) {
                $html .= '<li class="item -is-collapsible -filter-parent" data-label="">';
                if (isset($childs[$item->getId()])) {
                    $html .= '<span class="op-collapse-icon _active"></span>';
                }
                $html .= '<input class="am-input" name="" value="" type="checkbox">
								<a class=" amshopby-filter-parent am_shopby_link_selected" data-am-js="filter-item-category-amShopbyFilterCategoryLabelsFolding" href="">
									<span class="label">' . $item->getTitle() . '</span><span class="count">1</span>
								</a>';
                if (isset($childs[$item->getId()])) {
                    $html .= '<ul class="items items-children level-1 -folding" style="display: block;">' . $this->getTreeFilter($item->getId()) . '</ul>';
                }
                $html .= '</li>';
            }
        }
        if ($itemId == 0) {
            $html .= '</ul>';
        }
        return $html;
    }

    /**
     * @param $itemId
     * @return array
     */
    public function getRootCategory($itemId) {
        $childs = $this->_getChildsAndSort();
        $arr = [];
        if (isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $item) {
                if($item->getIsActive()){
                    $arr[$item->getCategoryId()]['title'] = $item->getTitle();
                    $arr[$item->getCategoryId()]['category_icon'] = $item->getCategoryIcon();
                    $arr[$item->getCategoryId()]['identifier_seo'] = $item->getData('identifier_without_root');
                }

            }
        }
        return $arr;
    }

    public function getChildCategory($itemId) {
        $childs = $this->_getChildsAndSort();
        $arr = [];
        if(isset($childs[$itemId])) {
            foreach ($childs[$itemId] as $items) {
                if($items->getIsActive()){
                    $parentCate = $items->getCategoryId();
                    if (isset($childs[$parentCate])) {
                        foreach ($childs[$parentCate] as $item) {
                            if($item->getIsActive()) {
                                $arr[$parentCate][$item->getId()]['title'] = $item->getTitle();
                                $arr[$parentCate][$item->getId()]['category_icon'] = $item->getCategoryIcon();
                                $arr[$parentCate][$item->getId()]['identifier_seo'] = $item->getData('identifier_without_root');
                            }
                        }
                    }
                }
            }
        }
        return $arr;
    }

    /**
     * @param int $cateId
     * @return array
     */
    public function getCategoriesByRootCategoryId(int $cateId)
    {
        $childs = $this->_getChildsAndSort();
        $arr = [];
        if(isset($childs[$cateId])) {
            foreach ($childs[$cateId] as $item) {
                if($item->getIsActive()){
                    $arr[$item->getId()]['id'] = $item->getCategoryId();
                    $arr[$item->getId()]['title'] = $item->getTitle();
                    $arr[$item->getId()]['category_icon'] = $item->getCategoryIcon();
                    $arr[$item->getId()]['identifier_seo'] = $item->getData('identifier_without_root');
                }
            }
        }
        return $arr;
    }

    public function filterTopLevelCategories(string $categories)
    {
        $arr = [];
        $categories = explode(',', $categories);
        foreach ($categories as $category) {
            // If level is two, than the category is top level category
            $cate = explode('/', $category);
            if (count($cate) == 2) {
                $item = $this->categoryFactory->create()->load($cate[1]);
                if ($item->getIsActive()) {
                    $arr[$item->getId()]['id'] = $item->getCategoryId();
                    $arr[$item->getId()]['title'] = $item->getTitle();
                    $arr[$item->getId()]['category_icon'] = $item->getCategoryIcon();
                    $arr[$item->getId()]['identifier_seo'] = $item->getData('identifier_without_root');
                }
            }
        }

        return $arr;


    }
}
