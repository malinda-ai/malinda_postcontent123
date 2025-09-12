<?php

namespace Omnyfy\ContentPosts\Model\PostType;

use Magento\Backend\Model\Session as BackendSession;
use Magento\Ui\DataProvider\Modifier\ModifierInterface;
use Magento\Ui\DataProvider\Modifier\PoolInterface;
use Omnyfy\ContentPosts\Model\Resource\PostType\CollectionFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;

class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    /**
     * @var array
     */
    protected $loadedData;

    /**
     * @var DataPersistorInterface
     */
    private $dataPersistor;

    protected $collection;

    /**
     * @var BackendSession
     */
    protected $session;

    /**
     * @var RequestInterface
     */
    protected RequestInterface $request;

    /**
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param PoolInterface $pool
     * @param DataPersistorInterface $dataPersistor
     * @param BackendSession $session
     * @param RequestInterface $request
     * @param array $meta
     * @param array $data
     */

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        PoolInterface $pool,
        DataPersistorInterface $dataPersistor,
        BackendSession $session,
        RequestInterface $request,
        array $meta = [],
        array $data = []
    )
    {
        $this->pool = $pool;
        $this->dataPersistor = $dataPersistor;
        $this->collection = $collectionFactory->create();
        $this->session = $session;
        $this->request = $request;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);

    }


    public function getData()
    {
        $items = $this->collection->getItems();
        $vendorInfo = $this->session->getVendorInfo();
        foreach ($items as $item) {
            $data = $item->getData();
            if (!empty($vendorInfo)) {
                $data['disabled'] = true;
            }
            $this->data[$item->getId()] = $data;
            if (!empty($data['dashboard_category_ids'])) {
                $dataCategory = explode(',',$data['dashboard_category_ids']);
                $this->data[$item->getId()]['dashboard_category_ids'] = $dataCategory;
//                if (!empty($this->request->getParam('prev_root_category_id'))) {
//                    unset($this->data[$item->getId()]['dashboard_category_ids']);
//                }
            }
        }

        $data = $this->dataPersistor->get('post_type');
        /** @var ModifierInterface $modifier */
        foreach ($this->pool->getModifiersInstances() as $modifier) {
            $this->data = $modifier->modifyData($this->data);
        }

        if (!empty($data)) {
            $this->data = $data;
            $this->dataPersistor->clear('post_type');
        }

        return $this->data;
    }

    /**
     * {@inheritdoc}
     */
    public function getMeta()
    {
        $meta = parent::getMeta();

        /** @var ModifierInterface $modifier */
        foreach ($this->pool->getModifiersInstances() as $modifier) {
            $meta = $modifier->modifyMeta($meta);
        }
        return $meta;
    }
}
