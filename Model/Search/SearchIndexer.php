<?php
/**
 * Search Indexer for Content Posts
 * Optimizes search performance with pre-built indexes
 */
namespace Omnyfy\ContentPosts\Model\Search;

use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;
use Omnyfy\ContentPosts\Model\ResourceModel\Post\CollectionFactory as PostCollectionFactory;
use Psr\Log\LoggerInterface;

/**
 * Class SearchIndexer
 */
class SearchIndexer
{
    const SEARCH_INDEX_TABLE = 'omnyfy_contentposts_search_index';

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var PostCollectionFactory
     */
    private $postCollectionFactory;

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
        PostCollectionFactory $postCollectionFactory,
        LoggerInterface $logger
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->postCollectionFactory = $postCollectionFactory;
        $this->logger = $logger;
    }

    /**
     * Reindex all posts for search
     *
     * @param int|null $storeId
     * @return bool
     */
    public function reindexAll($storeId = null)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $indexTable = $this->resourceConnection->getTableName(self::SEARCH_INDEX_TABLE);

            // Create index table if it doesn't exist
            if (!$connection->isTableExists($indexTable)) {
                $this->createSearchIndexTable();
            }

            // Clear existing index for store
            $connection->delete($indexTable, ['store_id = ?' => $storeId]);

            // Get all posts for indexing
            $postCollection = $this->postCollectionFactory->create();
            $postCollection->addStoreFilter($storeId);
            $postCollection->addFieldToSelect(['entity_id', 'title', 'post_type_excerpt', 'content', 'meta_keywords', 'author']);

            $indexData = [];
            foreach ($postCollection as $post) {
                // Create searchable content
                $searchableContent = $this->createSearchableContent($post);
                
                // Generate search terms
                $searchTerms = $this->extractSearchTerms($searchableContent);

                foreach ($searchTerms as $term => $weight) {
                    $indexData[] = [
                        'post_id' => $post->getId(),
                        'store_id' => $storeId,
                        'search_term' => $term,
                        'weight' => $weight,
                        'content_type' => 'post'
                    ];
                }
            }

            // Batch insert index data
            if (!empty($indexData)) {
                $connection->insertMultiple($indexTable, $indexData);
            }

            return true;

        } catch (\Exception $e) {
            $this->logger->error('Search reindex failed: ' . $e->getMessage(), [
                'store_id' => $storeId
            ]);
            return false;
        }
    }

    /**
     * Reindex single post
     *
     * @param int $postId
     * @param int|null $storeId
     * @return bool
     */
    public function reindexPost($postId, $storeId = null)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $indexTable = $this->resourceConnection->getTableName(self::SEARCH_INDEX_TABLE);

            // Remove existing index entries for this post
            $connection->delete($indexTable, [
                'post_id = ?' => $postId,
                'store_id = ?' => $storeId
            ]);

            // Get post data
            $postCollection = $this->postCollectionFactory->create();
            $post = $postCollection->addFieldToFilter('entity_id', $postId)->getFirstItem();

            if (!$post->getId()) {
                return true; // Post doesn't exist, nothing to index
            }

            // Create searchable content
            $searchableContent = $this->createSearchableContent($post);
            
            // Generate search terms
            $searchTerms = $this->extractSearchTerms($searchableContent);

            $indexData = [];
            foreach ($searchTerms as $term => $weight) {
                $indexData[] = [
                    'post_id' => $post->getId(),
                    'store_id' => $storeId,
                    'search_term' => $term,
                    'weight' => $weight,
                    'content_type' => 'post'
                ];
            }

            // Insert new index data
            if (!empty($indexData)) {
                $connection->insertMultiple($indexTable, $indexData);
            }

            return true;

        } catch (\Exception $e) {
            $this->logger->error('Post reindex failed: ' . $e->getMessage(), [
                'post_id' => $postId,
                'store_id' => $storeId
            ]);
            return false;
        }
    }

    /**
     * Search using index
     *
     * @param string $query
     * @param int $limit
     * @param int|null $storeId
     * @return array
     */
    public function searchIndex($query, $limit = 10, $storeId = null)
    {
        try {
            if ($storeId === null) {
                $storeId = $this->storeManager->getStore()->getId();
            }

            $connection = $this->resourceConnection->getConnection();
            $indexTable = $this->resourceConnection->getTableName(self::SEARCH_INDEX_TABLE);

            if (!$connection->isTableExists($indexTable)) {
                return [];
            }

            $terms = $this->parseSearchQuery($query);
            $termConditions = [];

            foreach ($terms as $term) {
                $termConditions[] = "search_term LIKE '%" . $connection->quote($term) . "%'";
            }

            if (empty($termConditions)) {
                return [];
            }

            $select = $connection->select()
                ->from($indexTable, [
                    'post_id',
                    'total_weight' => 'SUM(weight)',
                    'term_matches' => 'COUNT(*)'
                ])
                ->where('store_id = ?', $storeId)
                ->where('(' . implode(' OR ', $termConditions) . ')')
                ->group('post_id')
                ->order(['total_weight DESC', 'term_matches DESC'])
                ->limit($limit);

            return $connection->fetchAll($select);

        } catch (\Exception $e) {
            $this->logger->error('Index search failed: ' . $e->getMessage(), [
                'query' => $query,
                'store_id' => $storeId
            ]);
            return [];
        }
    }

    /**
     * Create searchable content from post
     *
     * @param \Omnyfy\ContentPosts\Model\Post $post
     * @return string
     */
    private function createSearchableContent($post)
    {
        $content = [];
        
        // Title (highest weight)
        if ($post->getTitle()) {
            $content[] = $post->getTitle();
        }

        // Excerpt
        if ($post->getPostTypeExcerpt()) {
            $content[] = $post->getPostTypeExcerpt();
        }

        // Content
        if ($post->getContent()) {
            // Strip HTML tags from content
            $cleanContent = strip_tags($post->getContent());
            $content[] = $cleanContent;
        }

        // Meta keywords
        if ($post->getMetaKeywords()) {
            $content[] = $post->getMetaKeywords();
        }

        // Author
        if ($post->getAuthor()) {
            $content[] = $post->getAuthor();
        }

        return implode(' ', $content);
    }

    /**
     * Extract search terms with weights
     *
     * @param string $content
     * @return array
     */
    private function extractSearchTerms($content)
    {
        $terms = [];
        
        // Convert to lowercase and remove special characters
        $content = strtolower($content);
        $content = preg_replace('/[^\w\s]/', ' ', $content);
        
        // Split into words
        $words = preg_split('/\s+/', $content, -1, PREG_SPLIT_NO_EMPTY);
        
        foreach ($words as $word) {
            $word = trim($word);
            
            // Skip short words and common stop words
            if (strlen($word) < 3 || $this->isStopWord($word)) {
                continue;
            }

            // Calculate weight based on word characteristics
            $weight = 1;
            
            // Longer words get higher weight
            if (strlen($word) > 6) {
                $weight += 2;
            } elseif (strlen($word) > 4) {
                $weight += 1;
            }

            // Add to terms with cumulative weight
            if (isset($terms[$word])) {
                $terms[$word] += $weight;
            } else {
                $terms[$word] = $weight;
            }
        }

        // Generate n-grams for phrase matching
        $ngrams = $this->generateNgrams($words, 2, 3);
        foreach ($ngrams as $ngram) {
            $phrase = implode(' ', $ngram);
            if (strlen($phrase) >= 6 && !$this->containsStopWords($ngram)) {
                $terms[$phrase] = count($ngram) * 2; // Higher weight for phrases
            }
        }

        return $terms;
    }

    /**
     * Generate n-grams from word array
     *
     * @param array $words
     * @param int $minN
     * @param int $maxN
     * @return array
     */
    private function generateNgrams($words, $minN = 2, $maxN = 3)
    {
        $ngrams = [];
        $wordCount = count($words);

        for ($n = $minN; $n <= $maxN; $n++) {
            for ($i = 0; $i <= $wordCount - $n; $i++) {
                $ngrams[] = array_slice($words, $i, $n);
            }
        }

        return $ngrams;
    }

    /**
     * Check if word is a stop word
     *
     * @param string $word
     * @return bool
     */
    private function isStopWord($word)
    {
        $stopWords = [
            'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by',
            'from', 'up', 'about', 'into', 'through', 'during', 'before', 'after', 'above',
            'below', 'between', 'among', 'this', 'that', 'these', 'those', 'a', 'an', 'is',
            'are', 'was', 'were', 'be', 'been', 'being', 'have', 'has', 'had', 'do', 'does',
            'did', 'will', 'would', 'could', 'should', 'may', 'might', 'must', 'can', 'shall'
        ];

        return in_array($word, $stopWords);
    }

    /**
     * Check if n-gram contains stop words
     *
     * @param array $words
     * @return bool
     */
    private function containsStopWords($words)
    {
        foreach ($words as $word) {
            if ($this->isStopWord($word)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Parse search query into terms
     *
     * @param string $query
     * @return array
     */
    private function parseSearchQuery($query)
    {
        // Handle quoted phrases
        $terms = [];
        
        // Extract quoted phrases first
        if (preg_match_all('/"([^"]+)"/', $query, $matches)) {
            $terms = array_merge($terms, $matches[1]);
            $query = preg_replace('/"[^"]+"/', '', $query);
        }

        // Extract individual words
        $words = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY);
        $terms = array_merge($terms, $words);

        return array_filter($terms, function($term) {
            return strlen(trim($term)) >= 2;
        });
    }

    /**
     * Create search index table
     *
     * @throws \Exception
     */
    private function createSearchIndexTable()
    {
        $connection = $this->resourceConnection->getConnection();
        $tableName = $this->resourceConnection->getTableName(self::SEARCH_INDEX_TABLE);

        $table = $connection->newTable($tableName)
            ->addColumn(
                'id',
                \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
                null,
                ['identity' => true, 'unsigned' => true, 'nullable' => false, 'primary' => true],
                'Index ID'
            )
            ->addColumn(
                'post_id',
                \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
                null,
                ['unsigned' => true, 'nullable' => false],
                'Post ID'
            )
            ->addColumn(
                'store_id',
                \Magento\Framework\DB\Ddl\Table::TYPE_SMALLINT,
                null,
                ['unsigned' => true, 'nullable' => false],
                'Store ID'
            )
            ->addColumn(
                'search_term',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                255,
                ['nullable' => false],
                'Search Term'
            )
            ->addColumn(
                'weight',
                \Magento\Framework\DB\Ddl\Table::TYPE_INTEGER,
                null,
                ['unsigned' => true, 'nullable' => false, 'default' => 1],
                'Search Weight'
            )
            ->addColumn(
                'content_type',
                \Magento\Framework\DB\Ddl\Table::TYPE_TEXT,
                50,
                ['nullable' => false, 'default' => 'post'],
                'Content Type'
            )
            ->addColumn(
                'indexed_at',
                \Magento\Framework\DB\Ddl\Table::TYPE_TIMESTAMP,
                null,
                ['nullable' => false, 'default' => \Magento\Framework\DB\Ddl\Table::TIMESTAMP_INIT],
                'Indexed At'
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['post_id', 'store_id']),
                ['post_id', 'store_id']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['search_term']),
                ['search_term'],
                ['type' => 'fulltext']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['weight']),
                ['weight']
            )
            ->addIndex(
                $connection->getIndexName($tableName, ['content_type']),
                ['content_type']
            )
            ->setComment('Content Posts Search Index');

        $connection->createTable($table);
    }
}