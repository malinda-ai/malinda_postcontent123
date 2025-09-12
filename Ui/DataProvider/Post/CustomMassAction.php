<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Ui\Component\MassAction;
use Omnyfy\ContentPosts\Helper\Post;

class CustomMassAction extends MassAction
{

    /**
     * @var Post
     */
    private $postHlp;

    /**
     * @param ContextInterface $context
     * @param Post $postHlp
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        Post $postHlp,
        array $components = [],
        array $data = []
    )
    {
        parent::__construct($context, $components, $data);
        $this->postHlp = $postHlp;
    }

    public function prepare()
    {
        parent::prepare();
        $typeId = $this->getContext()->getRequestParam('type_id');
        if(!$this->postHlp->getShowPostStatus($typeId)){
            $config = $this->getConfiguration();
            if(isset($config['actions']) && count($config['actions']) > 0) {
                foreach ($config['actions'] as $key => $value) {
                    if(isset($value['type']) && $value['type'] == 'status') {
                        unset($config['actions'][$key]);
                    }
                }
            }
            $this->setData('config', $config);
        }


    }


}
