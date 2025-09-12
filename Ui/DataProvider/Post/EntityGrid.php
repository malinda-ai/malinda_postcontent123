<?php

namespace Omnyfy\ContentPosts\Ui\DataProvider\Post;

use Magento\Framework\Api\FilterBuilder;
use Magento\Framework\Api\Search\ReportingInterface;
use Magento\Framework\Api\Search\SearchCriteriaBuilder;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;
use Magento\Backend\Model\Session as BackendSession;

class EntityGrid extends DataProvider
{

    protected $_session;

    public function __construct(
        BackendSession $session,
        $name,
        $primaryFieldName,
        $requestFieldName,
        ReportingInterface $reporting,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        RequestInterface $request,
        FilterBuilder $filterBuilder,
        array $meta = [],
        array $data = []
    ){
        $this->_session = $session;
        $data['config']['filter_url_params']['type_id'] = $request->getParam('type_id');
        parent::__construct($name, $primaryFieldName, $requestFieldName, $reporting, $searchCriteriaBuilder, $request, $filterBuilder, $meta, $data);
    }

    protected function searchResultToOutput(\Magento\Framework\Api\Search\SearchResultInterface $searchResult) {
        $arrItems = [];
        $vendorData = $this->_session->getVendorInfo();
        if (!empty($vendorData) && isset($vendorData['vendor_id'])) {
            $arrItems['totalRecords'] = 0;

            $arrItems['items'] = [];
            foreach ($searchResult->addFieldToFilter('vendor_id', $vendorData['vendor_id'])->getItems() as $item) {
                $arrItems['items'][] = $item->getData();
                $arrItems['totalRecords'] += 1;
            }

        } else {
            $arrItems['totalRecords'] = $searchResult->getTotalCount();

            $arrItems['items'] = [];
            foreach ($searchResult->getItems() as $item) {
                $arrItems['items'][] = $item->getData();
            }
        }


        return $arrItems;
    }
}
