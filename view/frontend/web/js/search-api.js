/**
 * Real-time Search API JavaScript Module
 * Handles AJAX search functionality with caching and performance optimization
 */

class SearchAPI {
    constructor(options = {}) {
        this.baseUrl = options.baseUrl || '/contentposts/ajax/search';
        this.debounceDelay = options.debounceDelay || 300;
        this.cacheEnabled = options.cacheEnabled !== false;
        this.cacheTimeout = options.cacheTimeout || 300000; // 5 minutes
        this.maxSuggestions = options.maxSuggestions || 8;
        this.minQueryLength = options.minQueryLength || 2;
        
        // Initialize cache and state
        this.cache = new Map();
        this.abortController = null;
        this.sessionId = this.generateSessionId();
        
        // Bind methods
        this.search = this.search.bind(this);
        this.getSuggestions = this.debounce(this.getSuggestions.bind(this), this.debounceDelay);
        
        this.init();
    }

    /**
     * Initialize the search API
     */
    init() {
        // Set up performance monitoring
        this.setupPerformanceMonitoring();
        
        // Preload popular terms
        this.preloadPopularTerms();
        
        // Set up error handling
        this.setupErrorHandling();
    }

    /**
     * Perform full search
     * @param {string} query - Search query
     * @param {Object} options - Search options
     * @returns {Promise<Object>} Search results
     */
    async search(query, options = {}) {
        try {
            // Validate query
            if (!query || typeof query !== 'string') {
                throw new Error('Invalid search query');
            }

            query = query.trim();
            if (query.length === 0) {
                return this.createEmptyResult(query);
            }

            // Check cache first
            const cacheKey = `search:${query}:${JSON.stringify(options)}`;
            if (this.cacheEnabled && this.cache.has(cacheKey)) {
                const cached = this.cache.get(cacheKey);
                if (Date.now() - cached.timestamp < this.cacheTimeout) {
                    return { ...cached.data, cached: true };
                }
                this.cache.delete(cacheKey);
            }

            // Cancel previous request
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            // Prepare request parameters
            const params = new URLSearchParams({
                q: query,
                type: 'full',
                limit: options.limit || 10,
                ...options
            });

            // Make API request
            const startTime = performance.now();
            const response = await fetch(`${this.baseUrl}?${params}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: this.abortController.signal
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            const endTime = performance.now();

            // Validate response
            if (!result.success) {
                throw new Error(result.message || 'Search failed');
            }

            // Add performance metrics
            result.data.client_time = Math.round(endTime - startTime);
            result.data.total_time = result.data.client_time + (result.data.search_time * 1000);

            // Cache successful results
            if (this.cacheEnabled && result.success) {
                this.cache.set(cacheKey, {
                    data: result.data,
                    timestamp: Date.now()
                });
            }

            // Track analytics
            this.trackSearchEvent('search', query, result.data.total_count);

            return result.data;

        } catch (error) {
            if (error.name === 'AbortError') {
                return { cancelled: true };
            }
            
            this.handleError(error, 'search', { query, options });
            throw error;
        }
    }

    /**
     * Get search suggestions
     * @param {string} query - Search query
     * @param {Object} options - Options
     * @returns {Promise<Array>} Suggestions array
     */
    async getSuggestions(query, options = {}) {
        try {
            if (!query || query.length < this.minQueryLength) {
                return [];
            }

            // Check cache
            const cacheKey = `suggestions:${query}`;
            if (this.cacheEnabled && this.cache.has(cacheKey)) {
                const cached = this.cache.get(cacheKey);
                if (Date.now() - cached.timestamp < this.cacheTimeout) {
                    return cached.data;
                }
            }

            // Cancel previous request
            if (this.abortController) {
                this.abortController.abort();
            }
            this.abortController = new AbortController();

            const params = new URLSearchParams({
                q: query,
                type: 'suggestions',
                limit: options.limit || this.maxSuggestions
            });

            const response = await fetch(`${this.baseUrl}?${params}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: this.abortController.signal
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to get suggestions');
            }

            const suggestions = result.data.suggestions || [];

            // Cache suggestions
            if (this.cacheEnabled) {
                this.cache.set(cacheKey, {
                    data: suggestions,
                    timestamp: Date.now()
                });
            }

            return suggestions;

        } catch (error) {
            if (error.name === 'AbortError') {
                return [];
            }
            
            this.handleError(error, 'suggestions', { query, options });
            return [];
        }
    }

    /**
     * Get popular search terms
     * @param {number} limit - Number of terms to return
     * @returns {Promise<Array>} Popular terms
     */
    async getPopularTerms(limit = 10) {
        try {
            const cacheKey = `popular:${limit}`;
            if (this.cacheEnabled && this.cache.has(cacheKey)) {
                const cached = this.cache.get(cacheKey);
                if (Date.now() - cached.timestamp < this.cacheTimeout) {
                    return cached.data;
                }
            }

            const params = new URLSearchParams({
                type: 'popular',
                limit: limit
            });

            const response = await fetch(`${this.baseUrl}?${params}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to get popular terms');
            }

            const terms = result.data.terms || [];

            // Cache with longer timeout for popular terms
            if (this.cacheEnabled) {
                this.cache.set(cacheKey, {
                    data: terms,
                    timestamp: Date.now()
                });
            }

            return terms;

        } catch (error) {
            this.handleError(error, 'popular_terms', { limit });
            return [];
        }
    }

    /**
     * Get recent searches for current session
     * @param {number} limit - Number of searches to return
     * @returns {Promise<Array>} Recent searches
     */
    async getRecentSearches(limit = 5) {
        try {
            const params = new URLSearchParams({
                type: 'recent',
                limit: limit,
                session_id: this.sessionId
            });

            const response = await fetch(`${this.baseUrl}?${params}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to get recent searches');
            }

            return result.data.searches || [];

        } catch (error) {
            this.handleError(error, 'recent_searches', { limit });
            return [];
        }
    }

    /**
     * Clear search cache
     * @param {string} pattern - Optional pattern to match cache keys
     */
    clearCache(pattern = null) {
        if (pattern) {
            for (const [key] of this.cache) {
                if (key.includes(pattern)) {
                    this.cache.delete(key);
                }
            }
        } else {
            this.cache.clear();
        }
    }

    /**
     * Get cache statistics
     * @returns {Object} Cache stats
     */
    getCacheStats() {
        const now = Date.now();
        let valid = 0;
        let expired = 0;
        
        for (const [, value] of this.cache) {
            if (now - value.timestamp < this.cacheTimeout) {
                valid++;
            } else {
                expired++;
            }
        }

        return {
            total: this.cache.size,
            valid,
            expired,
            hitRate: this.cacheHits / (this.cacheHits + this.cacheMisses) || 0
        };
    }

    /**
     * Preload popular search terms
     * @private
     */
    async preloadPopularTerms() {
        try {
            await this.getPopularTerms(5);
        } catch (error) {
            // Silently fail for preloading
        }
    }

    /**
     * Create empty search result
     * @private
     */
    createEmptyResult(query) {
        return {
            query,
            total_count: 0,
            search_time: 0,
            client_time: 0,
            total_time: 0,
            posts: [],
            categories: [],
            suggestions: [],
            filters: [],
            has_more: false
        };
    }

    /**
     * Generate session ID for tracking
     * @private
     */
    generateSessionId() {
        return 'search_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    }

    /**
     * Debounce function
     * @private
     */
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func.apply(this, args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    /**
     * Setup performance monitoring
     * @private
     */
    setupPerformanceMonitoring() {
        this.metrics = {
            searches: 0,
            totalTime: 0,
            errors: 0,
            cacheHits: 0,
            cacheMisses: 0
        };

        // Clean up expired cache entries periodically
        setInterval(() => {
            this.cleanupCache();
        }, 60000); // Every minute
    }

    /**
     * Clean up expired cache entries
     * @private
     */
    cleanupCache() {
        const now = Date.now();
        for (const [key, value] of this.cache) {
            if (now - value.timestamp > this.cacheTimeout) {
                this.cache.delete(key);
            }
        }
    }

    /**
     * Setup error handling
     * @private
     */
    setupErrorHandling() {
        window.addEventListener('online', () => {
            this.clearCache(); // Clear cache when coming back online
        });
    }

    /**
     * Handle errors
     * @private
     */
    handleError(error, operation, context = {}) {
        this.metrics.errors++;
        
        console.error(`Search API Error [${operation}]:`, error, context);
        
        // Track error for analytics
        this.trackSearchEvent('error', operation, 0, { error: error.message });
    }

    /**
     * Track search events for analytics
     * @private
     */
    trackSearchEvent(type, query, count, metadata = {}) {
        // Send to analytics service if available
        if (window.gtag) {
            window.gtag('event', 'search', {
                search_term: query,
                search_type: type,
                results_count: count,
                ...metadata
            });
        }
        
        // Custom analytics tracking
        if (window.searchAnalytics) {
            window.searchAnalytics.track(type, {
                query,
                count,
                timestamp: Date.now(),
                session_id: this.sessionId,
                ...metadata
            });
        }
    }
}

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = SearchAPI;
} else {
    window.SearchAPI = SearchAPI;
}