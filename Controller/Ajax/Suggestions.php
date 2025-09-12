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

/**
 * Controller for getting search suggestions
 */
class Suggestions extends Action implements CsrfAwareActionInterface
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
     * Suggestions constructor.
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
     * Execute suggestions action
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

            $query = trim($this->getRequest()->getParam('q', ''));
            
            if (strlen($query) < 2) {
                return $result->setData([
                    'success' => true,
                    'suggestions' => []
                ]);
            }

            $suggestions = $this->searchHelper->getSearchSuggestions($query);
            
            $response = [
                'success' => true,
                'suggestions' => $suggestions
            ];

        } catch (\Exception $e) {
            $response = [
                'success' => false,
                'suggestions' => [],
                'message' => __('Unable to load suggestions')
            ];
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
        return null;
    }

    /**
     * Validate for CSRF
     *
     * @param RequestInterface $request
     * @return bool|null
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}