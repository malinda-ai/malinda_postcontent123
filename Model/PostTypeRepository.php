<?php

namespace Omnyfy\ContentPosts\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Omnyfy\ContentPosts\Api\Data\PostTypeInterface;

class PostTypeRepository implements \Omnyfy\ContentPosts\Api\PostTypeRepositoryInterface
{
    protected $postTypeFactory;

    protected $postTypeCollectionFactory;

    protected $searchResultFactory;

    protected $searchCriteriaBuilder;

    protected $instances = [];

    public function __construct(
        \Omnyfy\ContentPosts\Model\PostTypeFactory $postTypeFactory,
        \Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory $postTypeCollectionFactory,
        \Omnyfy\ContentPosts\Api\Data\PostTypeSearchResultInterfaceFactory $searchResultFactory,
        \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
        $this->postTypeFactory = $postTypeFactory;
        $this->postTypeCollectionFactory = $postTypeCollectionFactory;
        $this->searchResultFactory = $searchResultFactory;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
    }

    public function save(PostTypeInterface $postType)
    {
        return true;
    }

    public function delete(PostTypeInterface $postType)
    {
        return true;
    }

    public function deleteById($postTypeId)
    {
        return true;
    }

    public function getById($postTypeId, $forceReload = false)
    {
        if (!isset($this->instances[$postTypeId]) || $forceReload) {
            $postType = $this->postTypeFactory->create();
            $postType->load($postTypeId);
            if (!$postType->getId()) {
                throw new NoSuchEntityException(__('Request Post Type doesn\'t exist'));
            }
            $this->instances[$postTypeId] = $postType;
        }
        return $this->instances[$postTypeId];
    }

    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        $collection = $this->postTypeCollectionFactory->create();

        //Add filters from root filter group to the collection
        foreach ($searchCriteria->getFilterGroups() as $group) {
            $fields = [];
            foreach ($group->getFilters() as $filter) {
                $conditionType = $filter->getConditionType() ? $filter->getConditionType() : 'eq';

                $fields[] = ['attribute' => $filter->getField(), $conditionType => $filter->getValue()];
            }

            if ($fields) {
                $collection->addFieldToFilter($fields);
            }
        }

        /** @var SortOrder $sortOrder */
        foreach ((array)$searchCriteria->getSortOrders() as $sortOrder) {
            $field = $sortOrder->getField();
            $collection->addOrder(
                $field,
                ($sortOrder->getDirection() == SortOrder::SORT_ASC) ? 'ASC' : 'DESC'
            );
        }
        $collection->setCurPage($searchCriteria->getCurrentPage());
        $collection->setPageSize($searchCriteria->getPageSize());
        $collection->load();

        $searchResult = $this->searchResultFactory->create();
        $searchResult->setSearchCriteria($searchCriteria);
        $searchResult->setItems($collection->getItems());
        $searchResult->setTotalCount($collection->getSize());
        return $searchResult;
    }
}
