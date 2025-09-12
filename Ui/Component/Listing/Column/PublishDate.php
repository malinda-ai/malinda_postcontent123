<?php
namespace Omnyfy\ContentPosts\Ui\Component\Listing\Column;


class PublishDate extends \Magento\Ui\Component\Listing\Columns\Column
{
    protected $urlBuilder;

    /**
     * @var Omnyfy\ContentPosts\Helper\Data
     */
    protected $dataHelper;

    public function __construct(
        \Magento\Framework\View\Element\UiComponent\ContextInterface $context,
        \Magento\Framework\View\Element\UiComponentFactory $uiComponentFactory,
        \Magento\Framework\UrlInterface $urlBuilder,
        \Omnyfy\ContentPosts\Helper\Data $dataHelper,
        array $components = [],
        array $data = [])
    {
        $this->urlBuilder = $urlBuilder;
        $this->dataHelper = $dataHelper;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        foreach($dataSource['data']['items'] as &$item) {
            $item['publish_date'] = $this->dataHelper->formatDateTime($item['publish_date'], 'j F Y g:ia');
        }

        return $dataSource;
    }
}