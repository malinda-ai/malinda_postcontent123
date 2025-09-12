<?php

namespace Omnyfy\ContentPosts\Model\Post;

class AttributeRepository implements \Omnyfy\ContentPosts\Api\PostAttributeRepositoryInterface
{
    protected $eavAttributeRepository;

    protected $searchCriteriaBuilder;

    public function __construct(
        \Magento\Eav\Api\AttributeRepositoryInterface $eavAttributeRepository,
        \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder
    )
    {
        $this->eavAttributeRepository = $eavAttributeRepository;

        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        return $this->eavAttributeRepository->getList(
            \Omnyfy\ContentPosts\Api\Data\PostAttributeInterface::ENTITY_TYPE_CODE,
            $searchCriteria
        );
    }

    public function get($attributeCode)
    {
        return $this->eavAttributeRepository->get(
            \Omnyfy\ContentPosts\Api\Data\PostAttributeInterface::ENTITY_TYPE_CODE,
            $attributeCode
        );
    }

    public function getCustomAttributesMetadata($dataObjectClassName = null)
    {
        return $this->getList($this->searchCriteriaBuilder->create())->getItems();
    }
}
