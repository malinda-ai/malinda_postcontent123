<?php

namespace Omnyfy\ContentPosts\Plugin\Acl\AclResource;

use Magento\Framework\Acl\AclResource\TreeBuilder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Serialize\Serializer\Json;

class Provider
{

    /**
     * @var \Omnyfy\ContentPosts\Helper\Data
     */
    private $data;

    /**
     * @param \Omnyfy\ContentPosts\Helper\Data $data
     */
    public function __construct(
       \Omnyfy\ContentPosts\Helper\Data $data
    ) {
        $this->data = $data;
    }
    public function afterGetAclResources(\Magento\Framework\Acl\AclResource\Provider $provider, $result){
        if(!empty($this->data->getAclResource())) {
            foreach ($result as $k => $resource) {
                if (!empty($resource['children'])) {
                    foreach ($resource['children'] as $key => $rs) {
                        if ($rs['id'] == 'Omnyfy_ContentPosts::contentposts') {
                            $result[$k]['children'][$key]['children'][0]['children'] = $this->data->getAclResource();
                        }
                    }
                }
            }
        }
        return $result;

    }
}
