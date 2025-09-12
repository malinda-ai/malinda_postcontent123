<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post\Form\Modifier;

use Magento\Framework\UrlInterface;

class System extends AbstractModifier
{
    const KEY_SUBMIT_URL = 'submit_url';

    protected $locator;

    protected $urlBuilder;

    protected $postUrls = [
        self::KEY_SUBMIT_URL => 'omnyfy_contentposts/post/save',
    ];

    public function __construct(
        UrlInterface $urlBuilder,
        array $postUrls = []
    ) {
        $this->urlBuilder = $urlBuilder;
        $this->postUrls = array_replace_recursive($this->postUrls, $postUrls);
    }

    public function modifyMeta(array $meta)
    {
        return $meta;
    }

    public function modifyData(array $data)
    {
        $parameters = [
            'store' => 1,
        ];

        $submitUrl = $this->urlBuilder->getUrl($this->postUrls[self::KEY_SUBMIT_URL], $parameters);

        return array_replace_recursive(
            $data,
            [
                'config' => [
                    self::KEY_SUBMIT_URL => $submitUrl,
                ]
            ]
        );
    }


}
