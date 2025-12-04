# Greenstone Finance Application

A dynamic banking application with admin panel, user management, KYC verification, loan management, and transaction tracking.

## Features

- **User Dashboard**: Personal banking dashboard for regular users
- **Admin Panel**: Comprehensive admin console for managing the banking system
- **Role-Based Access**: Admin and user roles with proper access control
- **KYC Management**: Know Your Customer verification system
- **Loan Management**: Loan application and tracking system
- **Transaction Tracking**: Real-time transaction monitoring
- **OAuth Integration**: Seamless authentication via Identity Service

## Database Setup

1. **Create the database**:
   ```bash
   php scripts/init-database.php
   ```

2. **Or manually**:
   - Create database: `greenstone_finance`
   - Import schema: `database/schema.sql`

## Configuration

Update `config/database.php` with your database credentials:
- `DB_HOST`: Database host (default: localhost)
- `DB_NAME`: Database name (default: greenstone_finance)
- `DB_USER`: Database user (default: root)
- `DB_PASS`: Database password

## User Roles

### Admin Users
- Access admin dashboard at `/admin/dashboard.php`
- Manage KYC requests
- View all transactions
- Manage loans
- View system statistics

### Regular Users
- Access user dashboard at `/dashboard.php`
- View personal transactions
- Manage their account

## API Endpoints

All API endpoints require admin authentication:

- `GET /api/stats` - Dashboard statistics
- `GET /api/kyc?status=pending` - Get KYC requests
- `POST /api/kyc/approve` - Approve KYC request
- `POST /api/kyc/reject` - Reject KYC request
- `GET /api/transactions` - Get transaction list
- `GET /api/loans?status=pending` - Get loan applications

## Project Structure

```
Greenstone/
├── admin/
│   └── dashboard.php          # Admin panel
├── api/
│   ├── index.php              # API router
│   └── endpoints/             # API endpoints
├── config/
│   ├── config.php             # App configuration
│   └── database.php           # Database connection
├── database/
│   └── schema.sql             # Database schema
├── scripts/
│   └── init-database.php      # Database initialization
├── dashboard.php              # User dashboard
├── auth.php                   # OAuth login initiator
├── callback.php               # OAuth callback handler
└── logout.php                 # Logout handler
```

## Integration with Identity Service

The Greenstone Finance app integrates with the Identity Service for authentication:

1. Users log in through Identity Service
2. On first login, user is synced to Greenstone database
3. User role is determined by `is_superuser` flag from Identity Service
4. Subsequent logins update user information

## Development

1. Start Identity Service: `php -S localhost:8000 -t Greenstone.IdentityService/public`
2. Start Greenstone App: `php -S localhost:8080 -t Greenstone`
3. Access admin panel: `http://localhost:8080/admin/dashboard.php` (requires admin user)

## Notes

- Users are automatically created in Greenstone database on first login
- Admin users are determined by `is_superuser` flag from Identity Service
- All financial data is stored in the Greenstone database
- Identity Service handles authentication only

