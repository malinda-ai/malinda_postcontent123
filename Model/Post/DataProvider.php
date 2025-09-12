<?php

namespace Omnyfy\ContentPosts\Model\Post;

use Magento\Ui\DataProvider\Modifier\ModifierInterface;
use Magento\Ui\DataProvider\Modifier\PoolInterface;
use Omnyfy\ContentPosts\Model\Resource\Post\CollectionFactory;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier;

class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    const CODE_TITLE_FORMAT = '{{title}}';

    const CODE_TITLE = 'title';

    const CODE_IDENTIFIER = 'identifier';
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
     * @var ArrayManager
     */
    private $arrayManager;

    public function __construct(
        ArrayManager $arrayManager,
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        PoolInterface $pool,
        DataPersistorInterface $dataPersistor,
        array $meta = [],
        array $data = []
    )
    {
        $this->pool = $pool;
        $this->dataPersistor = $dataPersistor;
        $this->collection = $collectionFactory->create();
        $this->arrayManager = $arrayManager;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }


    /**
     * {@inheritdoc}
     */
    public function getData()
    {
        /** @var ModifierInterface $modifier */
        foreach ($this->pool->getModifiersInstances() as $modifier) {
            $this->data = $modifier->modifyData($this->data);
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

        $meta = $this->customizeTitle($meta);

        return $meta;
    }

    protected function customizeTitle(array $meta)
    {
        $listeners = [
            self::CODE_IDENTIFIER
        ];

        foreach ($listeners as $listener) {
            $listenerPath = $this->arrayManager->findPath($listener, $meta, null, 'children');
            $importsConfig = [
                'mask' => self::CODE_TITLE_FORMAT,
                'component' => 'Omnyfy_ContentPosts/js/components/import-handler',
                'allowImport' => true
            ];

            $meta = $this->arrayManager->merge($listenerPath . AbstractModifier::META_CONFIG_PATH, $meta, $importsConfig);
        }

        $identifierPath = $this->arrayManager->findPath(self::CODE_IDENTIFIER, $meta, null, 'children');
        $meta = $this->arrayManager->merge(
            $identifierPath . AbstractModifier::META_CONFIG_PATH,
            $meta,
            [
                'autoImportIfEmpty' => true,
                'validation' => ['no-marginal-whitespace' => true]
            ]
        );

        $namePath = $this->arrayManager->findPath(self::CODE_TITLE, $meta, null, 'children');

        return $this->arrayManager->merge(
            $namePath . AbstractModifier::META_CONFIG_PATH,
            $meta,
            [
                'valueUpdate' => 'keyup'
            ]
        );
    }
}
