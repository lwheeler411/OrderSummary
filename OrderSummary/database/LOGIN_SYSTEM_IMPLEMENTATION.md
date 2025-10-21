# Login System Implementation

## Overview
Implemented LDAP-based authentication for the Order Summary application using Active Directory credentials.

## Files Created/Modified

### Created:
1. **services/AuthService.php** - Authentication service class
2. **public/login.php** - Login page

### Modified:
1. **public/viewOrderSummary.php** - Added authentication requirement
2. **views/components/navigation.php** - Added user info and logout button

## Features

### ✅ Active Directory Authentication
- Authenticates against `williams-pyro.com` domain
- Uses LDAP protocol
- Validates credentials in real-time

### ✅ Session Management
- Secure session handling
- Prevents unauthorized access
- Stores user information

### ✅ User Experience
- Clean, modern login page with gradient design
- Shows error messages for failed logins
- Remembers requested page and redirects after login
- Shows logged-in user's name in navigation
- Easy logout functionality

### ✅ Security Features
- Cache-Control headers prevent caching of authenticated pages
- Session-based authentication
- Redirects to login if not authenticated
- LDAP secure binding

## How It Works

### 1. User Access Flow
```
User visits viewOrderSummary.php
    ↓
AuthService::requireAuth() checks if logged in
    ↓
If NOT logged in → Redirect to login.php
If logged in → Show requested page
```

### 2. Login Process
```
User enters username/password
    ↓
AuthService connects to AD LDAP
    ↓
Validates credentials
    ↓
If valid → Create session, redirect to requested page
If invalid → Show error message
```

### 3. Logout Process
```
User clicks Logout button
    ↓
login.php?logout=1
    ↓
AuthService::logout() destroys session
    ↓
Redirect to login page
```

## Configuration

### AuthService.php Settings:
```php
private $adServer = "ldap://dc1.williams-pyro.com";
private $domain = "williams-pyro.com";
private $baseDN = "dc=williams-pyro,dc=COM";
```

### Optional Group Restriction:
To restrict access to specific AD group, uncomment this section in AuthService.php:
```php
if (!$this->isMemberOfGroup($ldap, $userInfo['distinguishedName'])) {
    return [
        'success' => false,
        'message' => 'Access denied. You do not have permission...'
    ];
}
```

And update the group DN:
```php
private $authorizedGroup = "CN=OrderSummary,OU=IT,OU=Security Groups,OU=WMSRDM,DC=williams-pyro,DC=COM";
```

## Usage

### For Users:
1. Navigate to any Order Summary page
2. If not logged in, redirected to login page
3. Enter domain username (without @domain)
4. Enter domain password
5. Click "Sign In"
6. Redirected to originally requested page
7. User info displayed in top-right navigation
8. Click "Logout" when done

### For Developers:

**Check if user is logged in:**
```php
if (AuthService::isLoggedIn()) {
    // User is authenticated
}
```

**Get current user:**
```php
$user = AuthService::getCurrentUser();
echo $user['username'];
echo $user['displayName'];
echo $user['email'];
```

**Require authentication on a page:**
```php
require_once __DIR__ . '/../services/AuthService.php';
AuthService::requireAuth();
```

**Manual login (from controller):**
```php
$authService = new AuthService();
$result = $authService->authenticate($username, $password);

if ($result['success']) {
    AuthService::login($result['user']);
    // Redirect or continue
}
```

**Manual logout:**
```php
AuthService::logout();
header('Location: login.php');
```

## Session Data Structure

After successful login, session contains:
```php
$_SESSION = [
    'authenticated' => true,
    'user' => [
        'username' => 'jdoe',
        'displayName' => 'John Doe',
        'email' => 'jdoe@williams-pyro.com',
        'distinguishedName' => 'CN=John Doe,OU=Users,...'
    ],
    'login_time' => 1696524000,
    'redirect_after_login' => '/public/viewOrderSummary.php?ordernumber=12345'
];
```

## Security Notes

✅ **What's Protected:**
- LDAP credentials never stored
- Sessions use PHP's secure session handling
- Cache headers prevent sensitive data caching
- LDAP connection uses protocol version 3
- Password never appears in logs or output

✅ **Best Practices:**
- Always use `AuthService::requireAuth()` on protected pages
- Never bypass authentication checks
- Keep LDAP credentials secure
- Use HTTPS in production (highly recommended)

## Troubleshooting

### Common Issues:

**1. "Could not connect to LDAP server"**
- Check network connectivity to dc1.williams-pyro.com
- Verify LDAP port 389 is accessible
- Check firewall rules

**2. "Invalid username or password"**
- Verify credentials are correct
- Check that username doesn't include @domain
- Ensure user account is not locked/disabled

**3. "User not found"**
- User may not exist in Active Directory
- Check baseDN is correct
- Verify user is in correct OU

**4. Redirect loop**
- Clear browser cookies
- Check session configuration
- Verify AuthService::requireAuth() not called twice

**5. Can't logout**
- Check logout link: `login.php?logout=1`
- Verify session_destroy() works
- Clear browser cache

## Testing Checklist

- [ ] Can access login page
- [ ] Invalid credentials show error message
- [ ] Valid credentials log in successfully
- [ ] Redirects to originally requested page after login
- [ ] User name appears in navigation
- [ ] Protected pages require login
- [ ] Logout button works
- [ ] After logout, cannot access protected pages
- [ ] Session persists across page loads
- [ ] Works in different browsers

## Future Enhancements

Potential additions:
- Remember me functionality
- Session timeout warnings
- Failed login attempt tracking
- Password change on first login
- Multi-factor authentication
- Role-based access control
- Audit logging of login/logout events
- Integration with M1 user table

## Comparison with BPTracker Auth

| Feature | BPTracker | Order Summary |
|---------|-----------|---------------|
| **Auth Method** | LDAP | LDAP |
| **Domain** | williams-pyro.com | williams-pyro.com |
| **Session** | Basic | Enhanced with redirect |
| **UI** | Simple | Modern gradient design |
| **Group Check** | BPTracker group | Optional (commented out) |
| **Architecture** | Inline | Service class |
| **Error Handling** | Basic echo | Structured messages |
| **User Display** | None | Shows in navigation |

## Notes

- Login page uses Bootstrap 5 for modern, responsive design
- Navigation automatically shows/hides user info based on auth status
- All authenticated pages have cache prevention headers
- System maintains compatibility with existing M1 LDAP structure
- AuthService is reusable for other applications
