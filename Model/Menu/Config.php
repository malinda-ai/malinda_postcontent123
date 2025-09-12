<?php

namespace Omnyfy\ContentPosts\Model\Menu;

class Config extends \Magento\Backend\Model\Menu\Config
{
    /**
     * @var \Magento\Backend\Model\Session
     */
    private $session;

    public function __construct(
        \Magento\Backend\Model\Menu\Builder $menuBuilder,
        \Magento\Backend\Model\Menu\AbstractDirector $menuDirector,
        \Magento\Backend\Model\MenuFactory $menuFactory,
        \Magento\Backend\Model\Menu\Config\Reader $configReader,
        \Magento\Framework\App\Cache\Type\Config $configCacheType,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\App\State $appState,
        \Magento\Backend\Model\Session $session
    ) {
        parent::__construct(
            $menuBuilder,
            $menuDirector,
            $menuFactory,
            $configReader,
            $configCacheType,
            $eventManager,
            $logger,
            $scopeConfig,
            $appState
        );
        $this->session = $session;
    }

    protected function _initMenu()
    {
        $vendorInfo = $this->session->getVendorInfo();
        $cacheKey = !empty($vendorInfo) ? self::CACHE_MENU_OBJECT.'_0' : self::CACHE_MENU_OBJECT.'_1';
        if (!$this->_menu) {
            $this->_menu = $this->_menuFactory->create();

            $cache = $this->_configCacheType->load($cacheKey);
            if ($cache) {
                $this->_menu->unserialize($cache);
                return;
            }

            $this->_director->direct(
                $this->_configReader->read($this->_appState->getAreaCode()),
                $this->_menuBuilder,
                $this->_logger
            );
            $this->_menu = $this->_menuBuilder->getResult($this->_menu);

            $this->_configCacheType->save($this->_menu->serialize(), $cacheKey);
        }
    }
}
