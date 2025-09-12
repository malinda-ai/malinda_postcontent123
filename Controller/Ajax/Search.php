<?php
/**
 * AJAX Search Controller for Real-time Search
 */
namespace Omnyfy\ContentPosts\Controller\Ajax;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Omnyfy\ContentPosts\Api\SearchInterface;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Class Search
 * Handles AJAX search requests
 */
class Search implements HttpGetActionInterface, HttpPostActionInterface
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var SearchInterface
     */
    private $searchService;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var Json
     */
    private $json;

    /**
     * Constructor
     */
    public function __construct(
        RequestInterface $request,
        JsonFactory $jsonFactory,
        SearchInterface $searchService,
        LoggerInterface $logger,
        Json $json
    ) {
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->searchService = $searchService;
        $this->logger = $logger;
        $this->json = $json;
    }

    /**
     * Execute search action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            // Validate request
            if (!$this->request->isXmlHttpRequest()) {
                throw new LocalizedException(__('Invalid request type'));
            }

            // Get search parameters
            $query = trim($this->request->getParam('q', ''));
            $limit = (int)$this->request->getParam('limit', 10);
            $type = $this->request->getParam('type', 'full'); // full, suggestions, popular, recent

            // Validate query
            if (empty($query) && $type === 'full') {
                return $resultJson->setData([
                    'success' => false,
                    'message' => __('Search query is required'),
                    'data' => []
                ]);
            }

            // Perform search based on type
            switch ($type) {
                case 'suggestions':
                    $data = $this->getSuggestions($query, $limit);
                    break;
                case 'popular':
                    $data = $this->getPopularTerms($limit);
                    break;
                case 'recent':
                    $sessionId = $this->request->getParam('session_id', '');
                    $data = $this->getRecentSearches($sessionId, $limit);
                    break;
                case 'full':
                default:
                    $data = $this->performFullSearch($query, $limit);
                    break;
            }

            return $resultJson->setData([
                'success' => true,
                'message' => '',
                'data' => $data
            ]);

        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => []
            ]);
        } catch (\Exception $e) {
            $this->logger->error('AJAX Search Error: ' . $e->getMessage(), [
                'query' => $this->request->getParam('q', ''),
                'type' => $this->request->getParam('type', 'full'),
                'exception' => $e
            ]);

            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while performing the search'),
                'data' => []
            ]);
        }
    }

    /**
     * Perform full search
     *
     * @param string $query
     * @param int $limit
     * @return array
     */
    private function performFullSearch($query, $limit)
    {
        $searchResult = $this->searchService->search($query, $limit);

        $posts = [];
        foreach ($searchResult->getPosts() as $post) {
            $posts[] = [
                'id' => $post->getId(),
                'title' => $post->getTitle(),
                'excerpt' => $post->getPostTypeExcerpt(),
                'url' => $post->getUrl(),
                'image' => $post->getFeatureImage(),
                'author' => $post->getAuthor(),
                'publish_date' => $post->getPublishDate(),
                'category' => $post->getCategoryName() ?? '',
                'relevance' => $post->getData('relevance') ?? 0
            ];
        }

        $categories = [];
        foreach ($searchResult->getCategories() as $category) {
            $categories[] = [
                'id' => $category->getId(),
                'title' => $category->getTitle(),
                'url' => $category->getUrl(),
                'description' => $category->getDescription(),
                'post_count' => $category->getPostCount() ?? 0
            ];
        }

        $suggestions = [];
        foreach ($searchResult->getSuggestions() as $suggestion) {
            $suggestions[] = [
                'text' => $suggestion->getText(),
                'type' => $suggestion->getType(),
                'count' => $suggestion->getCount(),
                'url' => $suggestion->getUrl(),
                'highlight' => $suggestion->getHighlight(),
                'category' => $suggestion->getCategory(),
                'metadata' => $suggestion->getMetadata()
            ];
        }

        return [
            'query' => $searchResult->getQuery(),
            'total_count' => $searchResult->getTotalCount(),
            'search_time' => round($searchResult->getSearchTime(), 4),
            'posts' => $posts,
            'categories' => $categories,
            'suggestions' => $suggestions,
            'filters' => $searchResult->getFilters(),
            'has_more' => count($posts) >= $limit
        ];
    }

    /**
     * Get search suggestions
     *
     * @param string $query
     * @param int $limit
     * @return array
     */
    private function getSuggestions($query, $limit)
    {
        $suggestions = $this->searchService->getSuggestions($query, $limit);
        
        $result = [];
        foreach ($suggestions as $suggestion) {
            $result[] = [
                'text' => $suggestion->getText(),
                'type' => $suggestion->getType(),
                'count' => $suggestion->getCount(),
                'url' => $suggestion->getUrl(),
                'highlight' => $suggestion->getHighlight(),
                'category' => $suggestion->getCategory(),
                'metadata' => $suggestion->getMetadata()
            ];
        }

        return [
            'suggestions' => $result,
            'count' => count($result)
        ];
    }

    /**
     * Get popular search terms
     *
     * @param int $limit
     * @return array
     */
    private function getPopularTerms($limit)
    {
        $terms = $this->searchService->getPopularSearchTerms($limit);

        return [
            'terms' => $terms,
            'count' => count($terms)
        ];
    }

    /**
     * Get recent searches for user
     *
     * @param string $sessionId
     * @param int $limit
     * @return array
     */
    private function getRecentSearches($sessionId, $limit)
    {
        if (empty($sessionId)) {
            return [
                'searches' => [],
                'count' => 0
            ];
        }

        $searches = $this->searchService->getRecentSearches($sessionId, $limit);

        return [
            'searches' => $searches,
            'count' => count($searches)
        ];
    }
}