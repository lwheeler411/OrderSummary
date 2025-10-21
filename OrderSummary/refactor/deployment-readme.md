# Order System Deployment Guide

## File Structure

After extracting all files, your directory structure should look like this:

```
/your-web-root/
├── .htaccess                    # Main Apache configuration
├── config/
│   └── database.php            # Database connection configuration
├── models/
│   ├── OrderModel.php          # Order database operations
│   └── JobModel.php            # Job and parts database operations
├── services/
│   ├── M1ApiService.php        # M1 ERP API integration
│   ├── OrderService.php        # Business logic and calculations
│   └── ErrorHandler.php        # Error handling and logging
├── controllers/
│   └── OrderController.php     # Request routing and control flow
├── views/
│   ├── components/
│   │   ├── navigation.php      # Reusable navigation bar
│   │   ├── pagination.php      # Pagination component
│   │   └── order-scripts.php   # JavaScript for order views
│   └── orders/
│       ├── list.php            # Order list view
│       ├── single.php          # Single order view
│       └── partials/
│           ├── edit-form.php       # Order edit form
│           ├── order-progress.php  # Progress metrics display
│           ├── sales-order-lines.php # Sales lines display
│           └── job-details.php     # Job details display
├── public/
│   ├── .htaccess              # Public directory configuration
│   ├── viewOrderSummary.php   # Main entry point
│   ├── style.css              # Styles for single order view (copy from original)
│   ├── listviewstyle.css     # Styles for list view (copy from original)
│   └── Logo.png              # Company logo (copy from original)
└── logs/                      # Error logs directory (auto-created)
```

## Deployment Steps

### 1. Prepare the Files

1. Create the directory structure as shown above
2. Copy all the provided PHP files to their respective directories
3. Copy your existing CSS files (`style.css`, `listviewstyle.css`) to the `public/` directory
4. Copy your Logo.png file to the `public/` directory

### 2. Set Permissions

```bash
# Set proper permissions for directories
chmod 755 config models services controllers views public
chmod 777 logs

# Set proper permissions for PHP files
find . -name "*.php" -exec chmod 644 {} \;

# Make logs directory writable
chmod 777 logs
```

### 3. Configure Apache

Ensure your Apache server has the following modules enabled:
- `mod_rewrite` (for URL rewriting)
- `mod_headers` (for security headers)
- `mod_deflate` (for compression, optional)
- `mod_expires` (for caching, optional)

### 4. Update Database Credentials

**IMPORTANT**: Update the database credentials in `/config/database.php`:

```php
// Update these values with your actual credentials
'primary' => [
    'serverName' => 'm1.williams-pyro.com',
    'options' => [
        'database' => 'M1_L1',
        'uid' => 'your_username',
        'pwd' => 'your_password',
        'TrustServerCertificate' => 'yes'
    ]
],
'secondary' => [
    'serverName' => '192.168.168.126',
    'options' => [
        'database' => 'M1_L1',
        'uid' => 'your_username',
        'pwd' => 'your_password',
        'TrustServerCertificate' => 'yes'
    ]
]
```

### 5. Update API Credentials

Update the API credentials in `/services/M1ApiService.php`:

```php
private $apiKey = 'your_api_key:your_api_secret';
```

### 6. Test the Installation

1. Navigate to `http://your-server/public/viewOrderSummary.php`
2. You should see the order list view
3. Click on an order to view its details
4. Test the edit functionality

## Troubleshooting

### Common Issues

#### 1. 500 Internal Server Error
- Check Apache error logs
- Verify all files are in correct locations
- Check file permissions
- Ensure required PHP extensions are installed (sqlsrv, curl)

#### 2. Database Connection Errors
- Verify SQL Server drivers are installed
- Check database credentials
- Ensure database server is accessible
- Test connection using a simple PHP script

#### 3. Page Not Found
- Verify .htaccess files are in place
- Ensure mod_rewrite is enabled
- Check Apache configuration allows .htaccess overrides

#### 4. CSS/JavaScript Not Loading
- Check that CSS files are copied to public directory
- Verify file permissions on static assets
- Check browser console for 404 errors

### Debug Mode

For development/debugging, you can enable detailed error reporting:

1. In `/public/viewOrderSummary.php`, the error reporting is already enabled for development
2. Errors will be logged to `/logs/` directory
3. Check logs with: `tail -f logs/error_*.log`

### Performance Optimization

1. **Enable PHP OPcache** for better performance
2. **Database Connection Pooling**: Consider implementing connection pooling for high traffic
3. **Caching**: Implement caching for API responses and database queries
4. **CDN**: Use CDN for Bootstrap and other static assets

## Security Considerations

1. **Move sensitive files**: In production, move the application directory above the web root:
   ```
   /var/
   ├── www/
   │   └── html/           # Web root (public directory only)
   └── order-app/
       ├── config/
       ├── models/
       ├── services/
       ├── controllers/
       └── views/
   ```

2. **Use environment variables** for credentials instead of hardcoding
3. **Enable HTTPS** for all connections
4. **Implement CSRF protection** for forms
5. **Add rate limiting** for API calls
6. **Regular security updates** for PHP and dependencies

## Backup and Recovery

1. **Database Backups**: Set up regular SQL Server backups
2. **Code Backups**: Use version control (Git) for code
3. **Log Rotation**: Implement log rotation to prevent disk space issues

## Support

For issues specific to the refactored code structure:
1. Check error logs in `/logs/` directory
2. Enable debug mode for detailed error messages
3. Verify all dependencies are installed
4. Test database connectivity separately

## Migration from Original File

The refactored code maintains the same functionality as the original `viewOrderSummary.txt` file but with improved:
- Separation of concerns
- Error handling
- Maintainability
- Security
- Performance potential

All existing features are preserved:
- Order listing with pagination
- Single order view with details
- Edit functionality
- Navigation between orders
- Sales order lines display
- Job tracking
- Shortage analysis
- Stock information

## Testing Checklist

- [ ] Order list displays correctly
- [ ] Pagination works
- [ ] Single order view loads
- [ ] Edit form saves changes
- [ ] Navigation between orders works
- [ ] Sales order lines expand/collapse
- [ ] Job details display correctly
- [ ] Stock information is accurate
- [ ] Shortage analysis shows
- [ ] All CSS styles load
- [ ] JavaScript functionality works
- [ ] Error handling works (test with invalid order number)
- [ ] Search functionality works

## Notes

- The system requires PHP 7.0+ with SQL Server drivers
- CURL extension is required for API calls
- Bootstrap 5.3.0 and Bootstrap Icons are loaded from CDN
- jQuery 3.7.1 is loaded from CDN
- The original CSS files must be copied to maintain the same appearance