<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post;

use Magento\Ui\Component\Action;

class PostStatus extends Action
{
    /**
     * @var \Magento\Framework\UrlInterface
     */
    private $urlBuilder;

    /**
     * @var \Magento\Framework\Data\OptionSourceInterface
     */
    private $optionSource;

    public function __construct(
        \Magento\Framework\View\Element\UiComponent\ContextInterface $context,
        \Magento\Framework\UrlInterface $urlBuilder,
       \Omnyfy\ContentPosts\Model\Config\Source\PostStatus $optionSource,
        array $components = [],
        array $data = [],
        $actions = null
    ) {
        parent::__construct($context, $components, $data, $actions);
        $this->optionSource = $optionSource;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * Complete Mass actions with external options
     */
    public function prepare()
    {
        $options = $this->optionSource->toOptionArray();
        foreach ($options as $option) {
            $this->actions[] = [
                'type' => strtolower($option['label']),
                'label' => $option['label'],
                'url' => $this->urlBuilder->getUrl(
                    $this->_data['config']['massActionUrl'],
                    $this->getUrlParams($option['value'])
                )
            ];
        }
        parent::prepare();
    }

    public function getUrlParams($optionValue)
    {
        return ['status' => $optionValue,'type_id' => $this->getContext()->getRequestParam('type_id')];
    }
}
