<?php
namespace Omnyfy\ContentPosts\Ui\Component\Listing\Column;


class Category extends \Magento\Ui\Component\Listing\Columns\Column
{
    protected $urlBuilder;

    /**
     * @var Omnyfy\ContentPosts\Helper\Data
     */
    protected $dataHelper;

    /**
     * @var Omnyfy\ContentPosts\Model\CategoryFactory
     */
    protected $cateFactory;

    public function __construct(
        \Magento\Framework\View\Element\UiComponent\ContextInterface $context,
        \Magento\Framework\View\Element\UiComponentFactory $uiComponentFactory,
        \Magento\Framework\UrlInterface $urlBuilder,
        \Omnyfy\ContentPosts\Helper\Data $dataHelper,
        \Omnyfy\ContentPosts\Model\CategoryFactory $cateFactory,
        array $components = [],
        array $data = [])
    {
        $this->urlBuilder = $urlBuilder;
        $this->dataHelper = $dataHelper;
        $this->cateFactory = $cateFactory;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach($dataSource['data']['items'] as &$item) {
            $item['category_ids'] = $this->getCate($item['category_ids']);
        }

        return $dataSource;
    }

    public function getCate($cate)
    {
        $result = [];

        $otherCateId = $this->cateFactory->create()->getCollection()->addFieldToFilter('path', "")->addFieldToSelect('category_id');
        foreach ($otherCateId->getData() as $data)
        {
            $cateRoot[] = $data['category_id'];
        }
        foreach (explode(',',$cate) as $c)
        {
            if(!empty($cateRoot)) {
                if(in_array($c,$cateRoot)) {
                    continue;
                }
            }

            $cateArray = explode('/',$c);
            $cateId = end($cateArray);
            $categoryName = $this->cateFactory->create()->load($cateId)->getTitle();
            array_push($result,$categoryName);
        }

        return implode(', ',$result);
    }


}
