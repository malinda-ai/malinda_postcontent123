<?php
namespace Omnyfy\ContentPosts\Plugin\Model\Acl;


use Magento\Framework\Acl\Builder;

class BuilderPlugin
{

    protected $postTypeCollectionFactory;

    public function __construct(
        \Magento\Backend\Model\Session $session,
        \Magento\Framework\Acl\AclResourceFactory $aclResource,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $postTypeCollectionFactory
    ) {
        $this->_session = $session;
        $this->_aclResource = $aclResource;
        $this->postTypeCollectionFactory = $postTypeCollectionFactory;
    }


    public function afterGetAcl(Builder $subject, $result)
    {
        $postTypeCollection = $this->postTypeCollectionFactory->create();
        if(count($postTypeCollection)) {
            foreach ($postTypeCollection as $postType) {
                $flag = 0;
                $resourceID = 'Omnyfy_ContentPosts::post_type_'.$postType->getTypeId();
                $parentResource = $this->_aclResource->createResource(['resourceId' => "Omnyfy_ContentPosts::post_type"]);
                $resource = $this->_aclResource->createResource(['resourceId' => $resourceID]);
                foreach ($result as $key => $value) {
                    if($value == $resourceID) {
                        $flag = 1;
                        break;
                    }
                }
//                if($flag == 0) {
//                    $result->getResources()[$resourceID] = array(
//                        'instance' => $resource,
//                        'parent'   => $parentResource,
//                        'children' => array()
//                    );
//                    $result->getResources()['Omnyfy_ContentPosts::post_type']['children'][] = $resource;
//                }
            }


        }

        return $result;
    }

}
