<?php

namespace Omnyfy\ContentPosts\Controller;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\App\RouterInterface;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Model\UrlRewriteFactory;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use Omnyfy\ContentPosts\Model\CategoryFactory;
use Omnyfy\ContentPosts\Model\PostTypeFactory;
use Omnyfy\VendorSearch\Helper\Data;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Router implements RouterInterface
{
    /**
     * @var ActionFactory
     */
    protected $actionFactory;

    /**
     * Response
     *
     * @var ResponseInterface
     */
    protected $_response;
    /**
     * @var Data
     */
    protected $_data;
    /**
     * @var CategoryFactory
     */
    private $categoryFactory;
    /**
     * @var Magento\UrlRewrite\Model\UrlRewriteFactory
     */
    private $urlRewriteFactory;
    /**
     * @var UrlFinderInterface
     */
    private $urlFinder;
    /**
     * @var PostTypeFactory
     */
    private $postTypeFactory;

    /**
     * @param ActionFactory $actionFactory
     * @param ResponseInterface $response
     */
    public function __construct(
        ActionFactory $actionFactory,
        ResponseInterface $response,
        CategoryFactory $categoryFactory,
        UrlRewriteFactory $urlRewriteFactory,
        UrlFinderInterface $urlFinder,
        PostTypeFactory $postTypeFactory
    ) {
        $this->actionFactory = $actionFactory;
        $this->_response = $response;
        $this->categoryFactory = $categoryFactory;
        $this->urlRewriteFactory = $urlRewriteFactory;
        $this->urlFinder = $urlFinder;
        $this->postTypeFactory = $postTypeFactory;
    }

    /**
     * Validate and Match VendorSearch Page and modify request
     *
     * @param RequestInterface $request
     * @return ActionInterface
     */
    public function match(RequestInterface $request)
    {
        $pathInfo = explode('/', rtrim(ltrim($request->getPathInfo(), '/'),'/'));

        $identifier = $pathInfo[0] ?? false;
        if($request->getModuleName()){
            return null;
        }
        if ($identifier) {
            $rewritePostType = $this->urlFinder->findOneByData(
                [
                    UrlRewrite::REQUEST_PATH => $identifier
                ]
            );
            $rewritePost = $this->urlFinder->findOneByData(
                [
                    UrlRewrite::REQUEST_PATH => ltrim($request->getPathInfo(), '/')
                ]
            );
            if ($rewritePostType && !$rewritePost) {
                unset($pathInfo[0]);
                $identifierSeo = implode('/', $pathInfo);
                $typeId = $this->getTypeId($rewritePostType);
                $postType = $this->postTypeFactory->create()->load($typeId);
                $rootCategoryId = $postType->getRootCategory();
                $rootCategory = $this->categoryFactory->create()->load($rootCategoryId);
                $identifierSeoRoot = $rootCategory->getData('identifier_seo');
                if($identifierSeoRoot){
                    $identifierSeo = $identifierSeoRoot.'/'.implode('/', $pathInfo);
                }
                $category = $this->categoryFactory->create()->load($identifierSeo,'identifier_seo');
                if($category->getId()){
                    $params = $request->getParams();
                    $params['cat'] = $category->getId();
                    $params['type_id'] = $typeId;
                    $request->setModuleName('contentposts')
                        ->setControllerName('post_type')
                        ->setActionName('index')
                        ->setParams($params);
                    $request->setAlias(\Magento\Framework\Url::REWRITE_REQUEST_PATH_ALIAS, $identifier);

                    return $this->actionFactory->create(\Magento\Framework\App\Action\Forward::class);
                }
            }
        }
    }

    private function getTypeId($rewritePostType){
        $targetPath = $rewritePostType->getTargetPath();
        $pathInfo = explode('/', ltrim($targetPath, '/'));
        return end($pathInfo);
    }
}
