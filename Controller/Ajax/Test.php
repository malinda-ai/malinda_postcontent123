<?php

namespace Omnyfy\ContentPosts\Controller\Ajax;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;

class Test extends Action implements CsrfAwareActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * Test constructor.
     * @param Context $context
     * @param JsonFactory $jsonFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
    }

    /**
     * Execute test action
     *
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        
        $response = [
            'success' => true,
            'message' => 'AJAX endpoint is working correctly!',
            'timestamp' => date('Y-m-d H:i:s'),
            'request_method' => $this->getRequest()->getMethod(),
            'request_params' => $this->getRequest()->getParams()
        ];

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