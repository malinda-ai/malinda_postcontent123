# ContentPosts AJAX Search Box

A comprehensive real-time search solution for the Omnyfy ContentPosts Magento module, providing instant search functionality with advanced filtering and mobile-responsive design.

## 🚀 Features

### Core Functionality
- **Real-time Search**: As-you-type search with intelligent debouncing
- **Multi-field Search**: Searches across post titles, content, meta fields, and tags
- **Advanced Filters**: Category, post type, and sort options
- **Permission-aware**: Respects customer group visibility and post permissions
- **Mobile Responsive**: Touch-friendly interface optimized for all devices
- **Multiple Modes**: Header search, sidebar integration, and full-page search

### User Experience
- **Search Suggestions**: Auto-complete with keyboard navigation
- **Result Highlighting**: Matching terms highlighted in results
- **Pagination**: Load more results with smooth scrolling
- **Loading States**: Visual feedback during search operations
- **Error Handling**: Graceful handling of search failures
- **Integrated Design**: Seamlessly works with existing ContentPosts layouts and filters

### Integration Features
- **Sidebar Search**: Compact search box integrated with existing filter sidebar
- **Header Search**: Quick search with dropdown results in page header
- **Category Header Autocomplete**: Enhanced existing post-search class with real-time suggestions
- **Existing Filter Compatibility**: Works alongside existing category and attribute filters
- **Responsive Layout**: Adapts to different container sizes and screen resolutions
- **Backward Compatibility**: All existing functionality preserved and enhanced

### Performance
- **Optimized Queries**: Leverages existing flat indexing and post collections
- **Caching Support**: Efficient result caching compatible with existing systems
- **Debouncing**: Prevents excessive API calls
- **Lazy Loading**: Filters and suggestions loaded on demand
- **Existing Infrastructure**: Builds on existing ContentPosts architecture

## 📁 File Structure

```
Omnyfy/ContentPosts/
├── Controller/Ajax/
│   ├── Search.php           # Main search AJAX endpoint
│   ├── Suggestions.php      # Search suggestions endpoint
│   └── Filters.php          # Filter options endpoint
├── Helper/
│   └── Search.php           # Search logic and utilities
├── Api/Data/
│   └── SearchResultInterface.php  # Search result data interface
├── Model/
│   └── SearchResult.php     # Search result data model
├── etc/
│   ├── module.xml           # Module configuration with dependencies
│   └── frontend/
│       ├── di.xml           # Dependency injection configuration
│       └── routes.xml       # Frontend routing configuration
└── view/frontend/
    ├── requirejs-config.js  # RequireJS configuration
    ├── web.xml              # Frontend asset configuration
    ├── layout/
    │   └── default.xml      # Layout configuration
    ├── templates/search/
    │   └── searchbox.phtml  # Search box template
    └── web/
        ├── css/
        │   └── search.css   # Search styling with validation styles
        └── js/
            ├── search.js    # Main AJAX search widget
            └── search-validation-mixin.js  # Validation mixin
```

## 🛠 Implementation Details

### Backend Components

#### Search Helper (`Helper/Search.php`)
- **Core search logic** with multi-field querying
- **Permission filtering** based on customer groups
- **Result formatting** with highlighting and truncation
- **Filter management** for categories and post types

#### AJAX Controllers
- **`Controller/Ajax/Search.php`**: Main search endpoint with validation
- **`Controller/Ajax/Suggestions.php`**: Search suggestions for auto-complete
- **`Controller/Ajax/Filters.php`**: Dynamic filter options

#### Data Models
- **`Api/Data/SearchResultInterface.php`**: Search result contract
- **`Model/SearchResult.php`**: Search result implementation

### Frontend Components

#### JavaScript Widget (`view/frontend/web/js/search.js`)
- **jQuery widget** following Magento patterns
- **Event handling** for keyboard navigation and interactions
- **AJAX communication** with error handling and retries
- **DOM manipulation** for dynamic result rendering
- **Input validation** with XSS protection and security checks

#### RequireJS Configuration (`view/frontend/requirejs-config.js`)
- **Module mapping** for easy widget initialization
- **Dependency management** with jQuery and validation
- **Magento-compliant** RequireJS setup
- **Validation mixin** integration for enhanced security

#### Template (`view/frontend/templates/search/searchbox.phtml`)
- **Accessible HTML** with proper ARIA labels
- **Configuration support** via data attributes
- **Mobile-optimized** structure
- **RequireJS initialization** with validation options

#### Styling (`view/frontend/web/css/search.css`)
- **Modern design** with smooth animations
- **Responsive layout** with mobile-first approach
- **Accessibility features** with focus indicators
- **Validation error styling** with smooth transitions

## 🔧 Configuration

### Search Settings
Configure via template arguments in layout files:

```xml
<argument name="search_config" xsi:type="array">
    <item name="enable_ajax" xsi:type="boolean">true</item>
    <item name="min_search_length" xsi:type="number">2</item>
    <item name="search_delay" xsi:type="number">300</item>
    <item name="results_limit" xsi:type="number">10</item>
    <item name="enable_suggestions" xsi:type="boolean">true</item>
    <item name="enable_filters" xsi:type="boolean">true</item>
</argument>
```

### Layout Integration
Add to any layout file to include the search box:

```xml
<block class="Magento\Framework\View\Element\Template" 
       name="contentposts.search.box" 
       template="Omnyfy_ContentPosts::search/searchbox.phtml">
    <arguments>
        <argument name="search_config" xsi:type="array">
            <item name="enable_ajax" xsi:type="boolean">true</item>
            <item name="min_search_length" xsi:type="number">2</item>
            <item name="search_delay" xsi:type="number">300</item>
            <item name="results_limit" xsi:type="number">10</item>
            <item name="enable_suggestions" xsi:type="boolean">true</item>
            <item name="enable_filters" xsi:type="boolean">true</item>
        </argument>
    </arguments>
</block>
```

### RequireJS Integration
The search functionality is loaded via RequireJS with proper dependencies:

```javascript
// Automatic initialization via template
{
    ".contentposts-search-container": {
        "omnyfy-contentposts-search": {
            "searchUrl": "/contentposts/ajax/search",
            "suggestionsUrl": "/contentposts/ajax/suggestions", 
            "filtersUrl": "/contentposts/ajax/filters",
            "config": {...},
            "validation": {
                "searchQueryLength": {"min": 2, "max": 255},
                "enableXssProtection": true,
                "enableScriptValidation": true
            }
        }
    }
}
```

### Manual JavaScript Initialization
If needed, you can manually initialize the widget:

```javascript
require(['jquery', 'omnyfy-contentposts-search'], function($) {
    $('.contentposts-search-container').contentPostsSearch({
        searchUrl: '/contentposts/ajax/search',
        // ... other options
    });
});
```

## 🎯 Category Header Autocomplete Integration

### Enhanced Existing Search
The implementation enhances the existing `post-search` class in `category-header.phtml` with powerful autocomplete functionality while maintaining full backward compatibility.

### Template Integration
The existing search form is enhanced with autocomplete features:

```php
<?php if($block->getPostType()->getData('is_search_enable')): ?>
    <div class="post-search contentposts-autocomplete-search">
        <form class="autocomplete-search-form" action="..." method="get">
            <div class="search-input-container">
                <input id="post-search-autocomplete" name="search" 
                       placeholder="Search posts..." autocomplete="off">
                <button type="submit" class="search-submit-btn">Search</button>
                <button type="button" class="clear-search-autocomplete">✕</button>
            </div>
            <div class="autocomplete-suggestions">
                <!-- Real-time suggestions populated via AJAX -->
            </div>
        </form>
    </div>
<?php endif; ?>
```

### Autocomplete Features
- **Real-time Suggestions**: As-you-type autocomplete with search results
- **Keyboard Navigation**: Arrow keys, Enter to select, Escape to close
- **Smart Highlighting**: Search terms highlighted in suggestions
- **Metadata Display**: Post type and excerpt information in suggestions
- **Touch Friendly**: Optimized for mobile and tablet interaction
- **Form Compatibility**: Maintains original form submission behavior

### JavaScript Widget
```javascript
// Automatic initialization via RequireJS
{
    ".contentposts-autocomplete-search": {
        "categoryHeaderAutocomplete": {
            "minSearchLength": 2,
            "searchDelay": 300,
            "maxSuggestions": 8,
            "enableHighlighting": true
        }
    }
}
```

### Styling Integration
The autocomplete functionality includes comprehensive styling that integrates seamlessly with existing designs:

```css
.post-category-header .post-search {
    /* Enhanced container styling */
}

.search-input-container {
    /* Modern input container with clear button */
}

.autocomplete-suggestions {
    /* Dropdown suggestions with keyboard navigation support */
}
```

## 📡 API Endpoints

### Search Endpoint
**URL**: `/contentposts/ajax/search`  
**Method**: GET  
**Parameters**:
- `q` (string): Search query (min 2 characters)
- `page` (int): Page number (default: 1)
- `page_size` (int): Results per page (default: 10, max: 50)
- `category_id` (int): Filter by category ID
- `post_type_id` (int): Filter by post type ID
- `sort_by` (string): Sort order (relevance, date_desc, date_asc, title_asc, title_desc)

**Response**:
```json
{
    "success": true,
    "data": {
        "items": [
            {
                "id": 123,
                "title": "Post <mark>Title</mark>",
                "short_content": "Brief <mark>content</mark>...",
                "content_preview": "Full content preview...",
                "publish_date": "2024-01-01",
                "formatted_date": "Jan 1, 2024",
                "url": "/contentposts/post/sample-post",
                "post_type": {"id": 1, "name": "News"},
                "category": {"id": 2, "name": "Technology"},
                "image_url": "/media/posts/image.jpg",
                "vendor_id": 456
            }
        ],
        "total_count": 150,
        "page": 1,
        "page_size": 10,
        "total_pages": 15
    },
    "message": "150 posts found."
}
```

### Suggestions Endpoint
**URL**: `/contentposts/ajax/suggestions`  
**Method**: GET  
**Parameters**:
- `q` (string): Search query

**Response**:
```json
{
    "success": true,
    "suggestions": ["suggestion 1", "suggestion 2"]
}
```

### Filters Endpoint
**URL**: `/contentposts/ajax/filters`  
**Method**: GET  

**Response**:
```json
{
    "success": true,
    "filters": {
        "categories": [{"id": 1, "name": "Category 1"}],
        "post_types": [{"id": 1, "name": "News"}]
    }
}
```

## 🧪 Testing

### Manual Testing
1. **Basic Search**: Type in search box, verify results appear
2. **Filters**: Test category and post type filtering
3. **Pagination**: Verify "Load More" functionality
4. **Responsive**: Test on mobile devices
5. **Keyboard**: Test arrow key navigation in suggestions

### API Testing
Use curl to test endpoints:

```bash
# Search posts
curl -X GET "https://yoursite.com/contentposts/ajax/search?q=test&page=1&page_size=5"

# Get filters
curl -X GET "https://yoursite.com/contentposts/ajax/filters"

# Get suggestions  
curl -X GET "https://yoursite.com/contentposts/ajax/suggestions?q=te"
```

## 🔒 Security Features

### Input Validation
- **Query length limits** (2-255 characters)
- **Parameter sanitization** for all inputs
- **Numeric validation** for IDs and pagination
- **XSS protection** via proper escaping

### Permission Checking
- **Customer group visibility** respected
- **Post status filtering** (only published posts)
- **Closing date validation** 
- **Vendor assignment** checking

## 🎨 Customization

### Styling
Override CSS variables for theming:

```css
.contentposts-search-container {
    --search-primary-color: #007cba;
    --search-border-radius: 12px;
    --search-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}
```

### JavaScript Events
Listen for custom events:

```javascript
$(document).on('contentposts:searchComplete', function(event, data) {
    console.log('Search completed:', data.total_count);
});

$(document).on('contentposts:searchError', function(event, error) {
    console.log('Search error:', error.message);
});
```

## 📱 Browser Support

- **Modern Browsers**: Chrome 70+, Firefox 65+, Safari 12+, Edge 79+
- **Mobile**: iOS Safari 12+, Chrome Mobile 70+
- **Graceful Degradation**: Falls back to standard form submission

## 🚀 Performance Optimization

### Backend
- **Indexed queries** using existing flat tables
- **Efficient pagination** with LIMIT/OFFSET
- **Result caching** for frequent searches
- **Connection pooling** for database access

### Frontend
- **Debounced requests** prevent API spam
- **Request cancellation** for superseded searches
- **Lazy loading** for filters and suggestions
- **Minified assets** for faster loading

## 🔄 Future Enhancements

### Planned Features
- **Search analytics** and popular searches
- **Advanced search** with field-specific queries
- **Search history** for logged-in users
- **Elasticsearch integration** for large datasets
- **Search result caching** with Redis
- **A/B testing** for search interfaces

### Integration Options
- **Google Analytics** search tracking
- **Adobe Analytics** integration
- **Custom event tracking** for search behavior
- **Performance monitoring** with New Relic

## 📞 Support

### Troubleshooting
- **No results**: Check post status and customer group permissions
- **Slow performance**: Verify database indexing and caching
- **JavaScript errors**: Check browser console and RequireJS loading
- **Styling issues**: Verify CSS compilation and caching

### Development
- **Code standards**: Follows Magento coding standards
- **Documentation**: Inline comments and type hints
- **Testing**: Unit tests and integration tests recommended
- **Version control**: Git-friendly with proper .gitignore

---

## 📄 License

This implementation is part of the Omnyfy ContentPosts module and follows the same licensing terms.

## 👥 Contributors

- Implementation: BLACKBOX.AI
- Integration: Omnyfy ContentPosts Module
- Framework: Magento 2.x

## 📋 Changelog

### Version 1.0.0 (Initial Release)
- ✅ Real-time AJAX search functionality
- ✅ Advanced filtering and sorting
- ✅ Mobile-responsive design
- ✅ Permission-aware search results
- ✅ Search suggestions and auto-complete
- ✅ Comprehensive error handling
- ✅ Performance optimizations