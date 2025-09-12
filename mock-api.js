/**
 * Mock API server for ContentPosts AJAX Search Demo
 * This simulates the Magento AJAX endpoints for demonstration purposes
 */

const http = require('http');
const url = require('url');

// Mock data for demonstration
const mockPosts = [
    {
        id: 1,
        title: "Getting Started with Content Management",
        short_content: "Learn the basics of content management and organization for your website.",
        content_preview: "This comprehensive guide covers the fundamentals of content management, including best practices for organizing, categorizing, and maintaining your website's content effectively.",
        publish_date: "2024-01-15",
        formatted_date: "Jan 15, 2024",
        url: "/contentposts/post/getting-started-content-management",
        post_type: { id: 1, name: "Tutorial" },
        category: { id: 1, name: "Beginner Guides" },
        vendor_id: 1
    },
    {
        id: 2,
        title: "Advanced Search Techniques for Content Discovery",
        short_content: "Discover powerful search methods to find exactly what you need quickly.",
        content_preview: "Explore advanced search techniques including boolean operators, filters, and optimization strategies that will help you find content more efficiently than ever before.",
        publish_date: "2024-01-20",
        formatted_date: "Jan 20, 2024",
        url: "/contentposts/post/advanced-search-techniques",
        post_type: { id: 2, name: "Guide" },
        category: { id: 2, name: "Advanced Topics" },
        vendor_id: 1,
        image_url: "https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/a2e9b415-7e6c-40f1-87f3-836bb680865e.png"
    },
    {
        id: 3,
        title: "Content Optimization Best Practices",
        short_content: "Optimize your content for better search visibility and user engagement.",
        content_preview: "Learn proven strategies for optimizing your content including SEO techniques, readability improvements, and engagement optimization methods.",
        publish_date: "2024-01-25",
        formatted_date: "Jan 25, 2024",
        url: "/contentposts/post/content-optimization-practices",
        post_type: { id: 1, name: "Tutorial" },
        category: { id: 3, name: "SEO & Marketing" },
        vendor_id: 1
    },
    {
        id: 4,
        title: "Building Responsive Search Interfaces",
        short_content: "Create modern, mobile-friendly search interfaces that users love.",
        content_preview: "Step-by-step guide to building responsive search interfaces with modern design patterns, AJAX functionality, and mobile optimization.",
        publish_date: "2024-02-01",
        formatted_date: "Feb 1, 2024",
        url: "/contentposts/post/responsive-search-interfaces",
        post_type: { id: 3, name: "Development" },
        category: { id: 4, name: "Web Development" },
        vendor_id: 2,
        image_url: "https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/51e6b63e-245f-4d78-bdc4-cd405d1e0fab.png"
    },
    {
        id: 5,
        title: "Search Engine Optimization Fundamentals",
        short_content: "Master the fundamentals of SEO to improve your content's visibility.",
        content_preview: "Complete introduction to search engine optimization covering keyword research, on-page optimization, technical SEO, and content strategy fundamentals.",
        publish_date: "2024-02-05",
        formatted_date: "Feb 5, 2024",
        url: "/contentposts/post/seo-fundamentals",
        post_type: { id: 2, name: "Guide" },
        category: { id: 3, name: "SEO & Marketing" },
        vendor_id: 1
    }
];

const mockCategories = [
    { id: 1, name: "Beginner Guides", url: "/contentposts/category/beginner-guides" },
    { id: 2, name: "Advanced Topics", url: "/contentposts/category/advanced-topics" },
    { id: 3, name: "SEO & Marketing", url: "/contentposts/category/seo-marketing" },
    { id: 4, name: "Web Development", url: "/contentposts/category/web-development" }
];

const mockPostTypes = [
    { id: 1, name: "Tutorial", url: "/contentposts/type/tutorial" },
    { id: 2, name: "Guide", url: "/contentposts/type/guide" },
    { id: 3, name: "Development", url: "/contentposts/type/development" }
];

function highlightText(text, query) {
    if (!query || !text) return text;
    
    const terms = query.split(' ').filter(term => term.length >= 2);
    let highlightedText = text;
    
    terms.forEach(term => {
        const regex = new RegExp(`(${term})`, 'gi');
        highlightedText = highlightedText.replace(regex, '<mark>$1</mark>');
    });
    
    return highlightedText;
}

function searchPosts(query, page = 1, pageSize = 10) {
    let results = mockPosts;
    
    if (query) {
        results = mockPosts.filter(post => 
            post.title.toLowerCase().includes(query.toLowerCase()) ||
            post.short_content.toLowerCase().includes(query.toLowerCase()) ||
            post.content_preview.toLowerCase().includes(query.toLowerCase())
        );
    }
    
    // Apply highlighting
    results = results.map(post => ({
        ...post,
        title: highlightText(post.title, query),
        short_content: highlightText(post.short_content, query),
        content_preview: highlightText(post.content_preview, query)
    }));
    
    const start = (page - 1) * pageSize;
    const paginatedResults = results.slice(start, start + pageSize);
    
    return {
        items: paginatedResults,
        total_count: results.length,
        page: page,
        page_size: pageSize,
        total_pages: Math.ceil(results.length / pageSize)
    };
}

const server = http.createServer((req, res) => {
    const parsedUrl = url.parse(req.url, true);
    const pathname = parsedUrl.pathname;
    const query = parsedUrl.query;
    
    // Enable CORS
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Requested-With');
    
    if (req.method === 'OPTIONS') {
        res.writeHead(200);
        res.end();
        return;
    }
    
    res.setHeader('Content-Type', 'application/json');
    
    try {
        switch (pathname) {
            case '/contentposts/ajax/test':
                res.writeHead(200);
                res.end(JSON.stringify({
                    success: true,
                    message: 'AJAX endpoint is working correctly!',
                    timestamp: new Date().toISOString(),
                    request_method: req.method,
                    request_params: query
                }));
                break;
                
            case '/contentposts/ajax/search':
                const searchQuery = query.q || '';
                const page = parseInt(query.page) || 1;
                const pageSize = Math.min(50, parseInt(query.page_size) || 10);
                
                const searchResults = searchPosts(searchQuery, page, pageSize);
                
                res.writeHead(200);
                res.end(JSON.stringify({
                    success: true,
                    data: searchResults,
                    message: `${searchResults.total_count} posts found.`
                }));
                break;
                
            case '/contentposts/ajax/suggestions':
                const suggestionsQuery = query.q || '';
                const suggestions = mockPosts
                    .filter(post => post.title.toLowerCase().includes(suggestionsQuery.toLowerCase()))
                    .slice(0, 5)
                    .map(post => post.title);
                
                res.writeHead(200);
                res.end(JSON.stringify({
                    success: true,
                    suggestions: suggestions
                }));
                break;
                
            case '/contentposts/ajax/filters':
                res.writeHead(200);
                res.end(JSON.stringify({
                    success: true,
                    filters: {
                        categories: mockCategories,
                        post_types: mockPostTypes
                    }
                }));
                break;
                
            default:
                res.writeHead(404);
                res.end(JSON.stringify({
                    success: false,
                    message: 'Endpoint not found',
                    available_endpoints: [
                        '/contentposts/ajax/test',
                        '/contentposts/ajax/search',
                        '/contentposts/ajax/suggestions',
                        '/contentposts/ajax/filters'
                    ]
                }));
        }
    } catch (error) {
        res.writeHead(500);
        res.end(JSON.stringify({
            success: false,
            message: 'Internal server error',
            error: error.message
        }));
    }
});

const PORT = 3001;
server.listen(PORT, '0.0.0.0', () => {
    console.log(`Mock API server running on port ${PORT}`);
    console.log('Available endpoints:');
    console.log('  - GET /contentposts/ajax/test');
    console.log('  - GET /contentposts/ajax/search?q=query');
    console.log('  - GET /contentposts/ajax/suggestions?q=query');
    console.log('  - GET /contentposts/ajax/filters');
});

module.exports = server;