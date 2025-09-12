<?php
/**
 * Search Analytics Service
 * Tracks search queries and provides analytics data
 */
namespace Omnyfy\ContentPosts\Model\Search;

use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Class SearchAnalytics
 */
class SearchAnalytics
{
    const SEARCH_ANALYTICS_TABLE = 'omnyfy_contentposts_search_analytics';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     */
    public function __construct(
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * Save search query for analytics
     *
     * @param string $query
     * @param int $resultsCount
     * @param string $sessionId
     * @param int|null $storeId
     * @return bool
     */
    public function saveSearchQuery($query, $resultsCount, $sessionId, $storeId = null)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $tableName = $this->resourceConnection->getTableName(self::SEARCH_ANALYTICS_TABLE);

            // Check if table exists, create if not
            if (!$connection->isTableExists($tableName)) {
                $this->createSearchAnalyticsTable();
            }

            $data = [
                'query' => $query,
                'results_count' => $resultsCount,
                'session_id' => $sessionId,
                'store_id' => $storeId,
                'search_date' => date('Y-m-d H:i:s'),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                'ip_address' => $this->getClientIp()
            ];

            $connection->insert($tableName, $data);
            return true;

        } catch (\Exception $e) {
            $this->logger->error('Failed to save search analytics: ' . $e->getMessage(), [
                'query' => $query,
                'session_id' => $sessionId,
                'store_id' => $storeId
            ]);
            return false;
        }
    }

    /**
     * Get popular search terms
     *
     * @param int $limit
     * @param int|null $storeId
     * @param int $days
     * @return string[]
     */
    public function getPopularTerms($limit = 10, $storeId = null, $days = 30)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $tableName = $this->resourceConnection->getTableName(self::SEARCH_ANALYTICS_TABLE);

            if (!$connection->isTableExists($tableName)) {
                return [];
            }

            $select = $connection->select()
                ->from($tableName, ['query', 'search_count' => 'COUNT(*)'])
                ->where('store_id = ?', $storeId)
                ->where('search_date >= ?', date('Y-m-d H:i:s', strtotime("-{$days} days")))
                ->where('query != ""')
                ->where('LENGTH(query) >= ?', 2)
                ->group('query')
                ->order('search_count DESC')
                ->limit($limit);

            $results = $connection->fetchAll($select);
            
            return array_column($results, 'query');

        } catch (\Exception $e) {
            $this->logger->error('Failed to get popular search terms: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get recent searches for session
     *
     * @param string $sessionId
     * @param int $limit
     * @return string[]
     */
    public function getRecentSearches($sessionId, $limit = 5)
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $tableName = $this->resourceConnection->getTableName(self::SEARCH_ANALYTICS_TABLE);

            if (!$connection->isTableExists($tableName)) {
                return [];
            }

            $select = $connection->select()
                ->from($tableName, ['query'])
                ->where('session_id = ?', $sessionId)
                ->where('query != ""')
                ->order('search_date DESC')
                ->limit($limit);

            $results = $connection->fetchCol($select);
            
            // Remove duplicates while preserving order
            return array_values(array_unique($results));

        } catch (\Exception $e) {
            $this->logger->error('Failed to get recent searches: ' . $e->getMessage(), [
                'session_id' => $sessionId
            ]);
            return [];
        }
    }

    /**
     * Get search analytics data
     *
     * @param int|null $storeId
     * @param int $days
     * @return array
     */
    public function getSearchAnalytics($storeId = null, $days = 30)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $tableName = $this->resourceConnection->getTableName(self::SEARCH_ANALYTICS_TABLE);

            if (!$connection->isTableExists($tableName)) {
                return [
                    'total_searches' => 0,
                    'unique_queries' => 0,
                    'avg_results' => 0,
                    'top_queries' => [],
                    'daily_stats' => []
                ];
            }

            $dateFilter = date('Y-m-d H:i:s', strtotime("-{$days} days"));

            // Total searches
            $totalSearches = $connection->fetchOne(
                $connection->select()
                    ->from($tableName, ['COUNT(*)'])
                    ->where('store_id = ?', $storeId)
                    ->where('search_date >= ?', $dateFilter)
            );

            // Unique queries
            $uniqueQueries = $connection->fetchOne(
                $connection->select()
                    ->from($tableName, ['COUNT(DISTINCT query)'])
                    ->where('store_id = ?', $storeId)
                    ->where('search_date >= ?', $dateFilter)
                    ->where('query != ""')
            );

            // Average results
            $avgResults = $connection->fetchOne(
                $connection->select()
                    ->from($tableName, ['AVG(results_count)'])
                    ->where('store_id = ?', $storeId)
                    ->where('search_date >= ?', $dateFilter)
            );

            // Top queries
            $topQueries = $connection->fetchAll(
                $connection->select()
                    ->from($tableName, [
                        'query',
                        'search_count' => 'COUNT(*)',
                        'avg_results' => 'AVG(results_count)'
                    ])
                    ->where('store_id = ?', $storeId)
                    ->where('search_date >= ?', $dateFilter)
                    ->where('query != ""')
                    ->group('query')
                    ->order('search_count DESC')
                    ->limit(10)
            );

            // Daily stats
            $dailyStats = $connection->fetchAll(
                $connection->select()
                    ->from($tableName, [
                        'date' => 'DATE(search_date)',
                        'searches' => 'COUNT(*)',
                        'unique_queries' => 'COUNT(DISTINCT query)'
                    ])
                    ->where('store_id = ?', $storeId)
                    ->where('search_date >= ?', $dateFilter)
                    ->group('DATE(search_date)')
                    ->order('DATE(search_date) DESC')
            );

            return [
                'total_searches' => (int)$totalSearches,
                'unique_queries' => (int)$uniqueQueries,
                'avg_results' => round((float)$avgResults, 2),
                'top_queries' => $topQueries,
                'daily_stats' => $dailyStats
            ];

        } catch (\Exception $e) {
            $this->logger->error('Failed to get search analytics: ' . $e->getMessage());
            return [
                'total_searches' => 0,
                'unique_queries' => 0,
                'avg_results' => 0,
                'top_queries' => [],
                'daily_stats' => []
            ];
        }
    }

    /**
     * Create search analytics table
     *
     * @throws \Exception
     */
    private function createSearchAnalyticsTable()
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName(self::SEARCH_ANALYTICS_TABLE);

        $table = $connection->newTable($tableName)
            ->addColumn(
                'id',
                \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
                null,
                ['identity' => true, 'unsigned' => true, 'nullable' => false, 'primary' => true],
                'Analytics ID'
            )
            ->addColumn(
                'query',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                500,
                ['nullable' => false],
                'Search Query'
            )
            ->addColumn(
                'results_count',
                \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
                null,
                ['unsigned' => true, 'nullable' => false, 'default' => 0],
                'Results Count'
            )
            ->addColumn(
                'session_id',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                128,
                ['nullable' => false],
                'Session ID'
            )
            ->addColumn(
                'store_id',
                \Magento\Framework\DB\Ddl\Table::TYPE_SMALLINT,
                null,
                ['unsigned' => true, 'nullable' => false],
                'Store ID'
            )
            ->addColumn(
                'search_date',
                \Magento\Framework\DB\Ddl\Table::TYPE_TIMESTAMP,
                null,
                ['nullable' => false, 'default' => \Magento\Framework\DB\Ddl\Table::TIMESTAMP_INIT],
                'Search Date'
            )
            ->addColumn(
                'user_agent',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                1000,
                ['nullable' => true],
                'User Agent'
            )
            ->addColumn(
                'ip_address',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                45,
                ['nullable' => true],
                'IP Address'
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['query']),
                ['query']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['session_id']),
                ['session_id']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['store_id']),
                ['store_id']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['search_date']),
                ['search_date']
            )
            ->setComment('Content Posts Search Analytics');

        $connection->createTable($table);
    }

    /**
     * Get client IP address
     *
     * @return string
     */
    private function getClientIp()
    {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                // Handle comma-separated IPs
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                // Validate IP
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}