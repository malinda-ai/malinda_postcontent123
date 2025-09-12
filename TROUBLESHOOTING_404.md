# AJAX 404 Error Troubleshooting Guide

## 🚨 Common Causes and Solutions

### 1. **URL Rewrite Issues**
**Problem**: Magento URL rewrites not working correctly
**Solution**:
```bash
# Enable URL rewrites in Apache/Nginx
# For Apache (.htaccess should be present in Magento root)
# For Nginx, ensure proper rewrite rules are configured

# Magento commands:
bin/magento cache:clean
bin/magento cache:flush
bin/magento setup:upgrade
bin/magento indexer:reindex
```

### 2. **Module Not Enabled**
**Problem**: ContentPosts module not properly enabled
**Solution**:
```bash
# Enable the module
bin/magento module:enable Omnyfy_ContentPosts
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### 3. **Route Caching Issues**
**Problem**: Magento route cache not reflecting new controllers
**Solution**:
```bash
# Clear specific caches
bin/magento cache:clean config
bin/magento cache:clean layout
bin/magento cache:clean full_page
bin/magento setup:upgrade
```

### 4. **Incorrect Base URL**
**Problem**: AJAX requests going to wrong domain/path
**Solution**: Update templates to use proper URL generation:

```php
// In templates, use:
$ajaxSearchUrl = $this->getUrl('contentposts/ajax/search');

// NOT hardcoded URLs like:
// $ajaxSearchUrl = '/contentposts/ajax/search';
```

### 5. **Missing Dependencies**
**Problem**: Required helper classes or dependencies not found
**Solution**: Check DI configuration and module dependencies:

```xml
<!-- In etc/frontend/di.xml -->
<preference for="Omnyfy\ContentPosts\Api\Data\SearchResultInterface" 
            type="Omnyfy\ContentPosts\Model\SearchResult" />
```

### 6. **Server Configuration**
**Problem**: Server not routing AJAX requests correctly
**Solution**:

#### Apache Configuration:
```apache
# Ensure mod_rewrite is enabled
LoadModule rewrite_module modules/mod_rewrite.so

# In .htaccess or virtual host:
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . index.php [L]
```

#### Nginx Configuration:
```nginx
location / {
    try_files $uri $uri/ /index.php?$args;
}

location ~ \.php$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

## 🔧 Debugging Steps

### Step 1: Check Module Status
```bash
bin/magento module:status Omnyfy_ContentPosts
```

### Step 2: Verify Route Registration
```bash
bin/magento debug:router:list
# Look for 'contentposts' in the frontend routes
```

### Step 3: Test Direct Controller Access
Try accessing the controller directly in browser:
```
https://yoursite.com/contentposts/ajax/test
```

### Step 4: Check Server Logs
```bash
# Check Magento logs
tail -f var/log/system.log
tail -f var/log/exception.log

# Check web server logs
tail -f /var/log/apache2/error.log
# or
tail -f /var/log/nginx/error.log
```

### Step 5: Verify Database Tables
```sql
-- Check if module is in setup_module table
SELECT * FROM setup_module WHERE module = 'Omnyfy_ContentPosts';

-- Check if posts exist
SELECT COUNT(*) FROM omnyfy_post_post_entity;
```

## 🛠 Alternative Solutions

### Solution 1: Add CSP (Content Security Policy) Headers
```xml
<!-- In etc/csp_whitelist.xml -->
<csp_whitelist xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" 
               xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Csp:etc/csp_whitelist.xsd">
    <policies>
        <policy id="connect-src">
            <values>
                <value id="contentposts_ajax" type="host">self</value>
            </values>
        </policy>
    </policies>
</csp_whitelist>
```

### Solution 2: Alternative Controller Base
If standard Action doesn't work, try HttpInterface:

```php
<?php
namespace Omnyfy\ContentPosts\Controller\Ajax;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;

class Search implements HttpGetActionInterface
{
    // ... implementation
}
```

### Solution 3: Add CSRF Token Handling
```php
// In controller constructor
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;

class Search extends Action implements CsrfAwareActionInterface
{
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null; // Disable CSRF for AJAX
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true; // Allow AJAX requests
    }
}
```

## 📋 Quick Fix Checklist

1. ✅ **Module enabled**: `bin/magento module:status Omnyfy_ContentPosts`
2. ✅ **Setup upgraded**: `bin/magento setup:upgrade`
3. ✅ **Cache cleared**: `bin/magento cache:flush`
4. ✅ **DI compiled**: `bin/magento setup:di:compile`
5. ✅ **URL rewrites**: Check .htaccess/nginx config
6. ✅ **File permissions**: Ensure proper file permissions
7. ✅ **Base URL**: Verify store base URL configuration
8. ✅ **Developer mode**: Enable for better error messages

## 🔍 Testing Commands

```bash
# Test if module is working
curl -H "X-Requested-With: XMLHttpRequest" \
     "https://yoursite.com/contentposts/ajax/test"

# Test search endpoint
curl -H "X-Requested-With: XMLHttpRequest" \
     "https://yoursite.com/contentposts/ajax/search?q=test"

# Test from Magento root
php bin/magento contentposts:test-ajax
```

## 📞 Support Information

If issues persist:
1. **Check Magento version compatibility** (module requires Magento 2.3+)
2. **Verify PHP version** (requires PHP 7.4+)
3. **Check composer dependencies** (`composer show omnyfy/content-posts`)
4. **Review custom routing** in existing Router.php file
5. **Test with Magento's REST API** framework compliance

The 404 error is typically resolved by running `bin/magento setup:upgrade` and clearing caches after installing the module files.