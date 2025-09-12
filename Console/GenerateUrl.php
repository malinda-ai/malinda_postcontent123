<?php

namespace Omnyfy\ContentPosts\Console;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Magento\UrlRewrite\Model\UrlRewriteFactory;
use Omnyfy\ContentPosts\Model\PostTypeFactory;
use Omnyfy\ContentPosts\Model\PostFactory;
use Psr\Log\LoggerInterface;
use Magento\Store\Api\StoreRepositoryInterface;

class GenerateUrl extends Command
{
    const DEFAULT_STORE_ID = 0;
    /**
     * @var UrlRewriteFactory
     */
    protected UrlRewriteFactory $urlRewriteFactory;

    /**
     * @var PostTypeFactory
     */
    protected PostTypeFactory $postTypeFactory;

    /**
     * @var PostFactory
     */
    protected PostFactory $postFactory;

    /**
     * @var LoggerInterface
     */
    protected LoggerInterface $logger;

    /**
     * @var StoreRepositoryInterface
     */
    protected StoreRepositoryInterface $storeRepository;

    /**
     * @param string|null $name
     * @param UrlRewriteFactory $urlRewriteFactory
     * @param PostTypeFactory $postTypeFactory
     * @param PostFactory $postFactory
     * @param LoggerInterface $logger
     * @param StoreRepositoryInterface $storeRepository
     */
    public function __construct(
        UrlRewriteFactory $urlRewriteFactory,
        PostTypeFactory $postTypeFactory,
        PostFactory $postFactory,
        LoggerInterface $logger,
        StoreRepositoryInterface $storeRepository
    )
    {
        $this->urlRewriteFactory = $urlRewriteFactory;
        $this->postTypeFactory = $postTypeFactory;
        $this->postFactory = $postFactory;
        $this->logger = $logger;
        $this->storeRepository = $storeRepository;
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName('contentpost:url:generate');
        $this->setDescription('Generate Urls for Post Types and Posts');

        parent::configure();
    }
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $postTypes = $this->postTypeFactory->create()->getCollection();
        $stores = $this->storeRepository->getList();

        foreach ($stores as $store) {
            if ($store->getId() == self::DEFAULT_STORE_ID) {
                continue;
            }
            foreach ($postTypes as $postType) {
                try {
                    $postTypeUrl = $postType->getData('page_url');
                    $urlRewriteModel = $this->urlRewriteFactory->create();
                    /* set store id is 1 */
                    $urlRewriteModel->setStoreId($store->getId());
                    $urlRewriteModel->setIsSystem(0);
                    $urlRewriteModel->setIdPath(rand(1, 100000));
                    $urlRewriteModel->setTargetPath('contentposts/post_type/index/type_id/'.$postType->getId());
                    $urlRewriteModel->setRequestPath($postTypeUrl);
                    $urlRewriteModel->save();
                } catch (\Exception $e) {
                    $this->logger->error($e->getMessage());
                }

                $posts = $this->postFactory->create()->getCollection()->addFieldToFilter('type_id', ['eq' => $postType->getId()]);
                foreach ($posts as $post) {
                    try {
                        $postUrl =  $postTypeUrl . '/' . $post->getData('identifier');
                        $urlRewriteModel = $this->urlRewriteFactory->create();
                        /* set store id is 1 */
                        $urlRewriteModel->setStoreId($store->getId());
                        $urlRewriteModel->setIsSystem(0);
                        $urlRewriteModel->setIdPath(rand(1, 100000));
                        $urlRewriteModel->setTargetPath('contentposts/post/index/post_id/' . $post->getId());
                        $urlRewriteModel->setRequestPath($postUrl);
                        $urlRewriteModel->save();
                    } catch (\Exception $e) {
                        $this->logger->error($e->getMessage());
                        continue;
                    }
                }
            }
        }
    }
}
