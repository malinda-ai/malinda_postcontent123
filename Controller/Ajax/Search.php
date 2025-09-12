<?php

namespace Omnyfy\ContentPosts\Controller\Ajax;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Omnyfy\ContentPosts\Helper\Search as SearchHelper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

class Search extends Action implements CsrfAwareActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var SearchHelper
     */
    protected $searchHelper;

    /**
     * Search constructor.
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param SearchHelper $searchHelper
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        SearchHelper $searchHelper
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->searchHelper = $searchHelper;
    }

    /**
     * Execute search action
     *
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        
        try {
            if (!$this->getRequest()->isAjax()) {
                throw new LocalizedException(new Phrase('Invalid request type'));
            }

            $searchParams = $this->getSearchParams();
            $this->validateSearchParams($searchParams);

            $searchResults = $this->searchHelper->search($searchParams);
            
            $response = [
                'success' => true,
                'data' => $searchResults,
                'message' => $this->getSearchMessage($searchResults)
            ];

        } catch (LocalizedException $e) {
            $response = [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => [
                    'items' => [],
                    'total_count' => 0,
                    'page' => 1,
                    'page_size' => 10,
                    'total_pages' => 0
                ]
            ];
        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'message' => __('An error occurred while searching. Please try again.'),
                'data' => [
                    'items' => [],
                    'total_count' => 0,
                    'page' => 1,
                    'page_size' => 10,
                    'total_pages' => 0
                ]
            ];
            
            // Log the error for debugging
            $this->_logger->error('ContentPosts Search Error: ' . $e->getMessage(), [
                'exception' => $e,
                'search_params' => $searchParams ?? []
            ]);
        }

        return $result->setData($response);
    }

    /**
     * Create CSRF validation exception
     *
     * @param RequestInterface $request
     * @return InvalidRequestException|null
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null; // Disable CSRF validation for AJAX search
    }

    /**
     * Validate for CSRF
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true; // Allow AJAX requests without CSRF token
    }

    /**
     * Get search parameters from request
     *
     * @return array
     */
    protected function getSearchParams()
    {
        $request = $this->getRequest();
        
        return [
            'q' => trim((string)$request->getParam('q', '')),
            'page' => max(1, (int)$request->getParam('page', 1)),
            'page_size' => min(50, max(1, (int)$request->getParam('page_size', 10))),
            'category_id' => $request->getParam('category_id'),
            'post_type_id' => $request->getParam('post_type_id'),
            'sort_by' => $request->getParam('sort_by', 'relevance'),
            'vendor_id' => $request->getParam('vendor_id')
        ];
    }

    /**
     * Validate search parameters
     *
     * @param array $params
     * @throws LocalizedException
     */
    protected function validateSearchParams($params)
    {
        // Validate query length
        if (!empty($params['q']) && strlen($params['q']) < 2) {
            throw new LocalizedException(new Phrase('Search query must be at least 2 characters long'));
        }

        if (!empty($params['q']) && strlen($params['q']) > 255) {
            throw new LocalizedException(new Phrase('Search query is too long'));
        }

        // Validate page parameters
        if ($params['page'] < 1) {
            throw new LocalizedException(new Phrase('Invalid page number'));
        }

        if ($params['page_size'] < 1 || $params['page_size'] > 50) {
            throw new LocalizedException(new Phrase('Invalid page size'));
        }

        // Validate sort parameter
        $validSortOptions = ['relevance', 'date_desc', 'date_asc', 'title_asc', 'title_desc'];
        if (!in_array($params['sort_by'], $validSortOptions)) {
            throw new LocalizedException(new Phrase('Invalid sort option'));
        }

        // Validate numeric IDs
        if ($params['category_id'] && !is_numeric($params['category_id'])) {
            throw new LocalizedException(new Phrase('Invalid category ID'));
        }

        if ($params['post_type_id'] && !is_numeric($params['post_type_id'])) {
            throw new LocalizedException(new Phrase('Invalid post type ID'));
        }

        if ($params['vendor_id'] && !is_numeric($params['vendor_id'])) {
            throw new LocalizedException(new Phrase('Invalid vendor ID'));
        }
    }

    /**
     * Get search result message
     *
     * @param array $searchResults
     * @return Phrase
     */
    protected function getSearchMessage($searchResults)
    {
        $totalCount = $searchResults['total_count'];
        
        if ($totalCount === 0) {
            return __('No posts found matching your search criteria.');
        } elseif ($totalCount === 1) {
            return __('1 post found.');
        } else {
            return __('%1 posts found.', $totalCount);
        }
    }
}