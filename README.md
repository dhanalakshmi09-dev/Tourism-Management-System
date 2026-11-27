# Tourism Management System

A complete PHP-based tourism management system with MySQL database, featuring HTML5 and Bootstrap 5 for modern, responsive design.

## Features

### User Features
- **Home Page**: Clean, modern landing page with options for Admin and User access
- **Package Browsing**: View all available tourism packages with detailed information
- **Responsive Design**: Mobile-friendly interface using Bootstrap 5

### Admin Features
- **Secure Login**: Admin authentication (Username: `admin`, Password: `admin`)
- **Dashboard**: Overview of system statistics and recent packages
- **Package Management**: Complete CRUD operations for tourism packages
  - Add new packages
  - Edit existing packages
  - Delete packages
  - View all packages in a table format

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, Bootstrap 5.3.0
- **Icons**: Font Awesome 6.0.0
- **JavaScript**: Vanilla JS with Bootstrap components

## Installation & Setup

### Prerequisites
- XAMPP/WAMP/LAMP server
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser

### Step 1: Database Setup
1. Start your MySQL server
2. Open phpMyAdmin or MySQL command line
3. Import the database file:
   ```sql
   source database/tourism_db.sql
   ```
   Or manually run the SQL commands from `database/tourism_db.sql`

### Step 2: Configuration
1. Update database credentials in `config/database.php` if needed:
   ```php
   private $host = "localhost";
   private $db_name = "tourism_db";
   private $username = "root";
   private $password = "";
   ```

### Step 3: File Permissions
Ensure your web server has read/write permissions to the project directory.

### Step 4: Access the Application
1. Start your web server (Apache)
2. Navigate to: `http://localhost/tourism/`

## Project Structure

```
tourism/
├── config/
│   ├── database.php          # Database connection class
│   └── session.php           # Session management functions
├── database/
│   └── tourism_db.sql        # Database schema and sample data
├── admin/
│   ├── dashboard.php         # Admin dashboard
│   ├── login.php            # Admin login form
│   ├── logout.php           # Logout functionality
│   └── manage_packages.php   # Package CRUD operations
├── user/
│   └── packages.php         # User package browsing
├── index.php                # Home page
└── README.md               # This file
```

## Default Login Credentials

**Admin Access:**
- Username: `admin`
- Password: `admin`

## Database Schema

### packages table
- `id` (INT, AUTO_INCREMENT, PRIMARY KEY)
- `package_name` (VARCHAR 255)
- `destination` (VARCHAR 255)
- `duration` (VARCHAR 100)
- `price` (DECIMAL 10,2)
- `description` (TEXT)
- `image_url` (VARCHAR 500)
- `created_at` (TIMESTAMP)
- `updated_at` (TIMESTAMP)

## Usage

### Admin Workflow
1. Access the home page
2. Click "Admin Panel"
3. Login with credentials (admin/admin)
4. Navigate to "Manage Packages"
5. Perform CRUD operations:
   - **Create**: Fill the form and click "Add Package"
   - **Read**: View all packages in the table
   - **Update**: Click edit icon, modify details, and save
   - **Delete**: Click delete icon and confirm

### User Workflow
1. Access the home page
2. Click "User Portal"
3. Browse available packages
4. Click "Book Now" for booking (demo functionality)

## Features in Detail

### Package Management (CRUD)
- **Create**: Add new tourism packages with all details
- **Read**: Display packages in a responsive table with images
- **Update**: Edit existing package information
- **Delete**: Remove packages with confirmation

### Security Features
- Session-based authentication
- SQL injection prevention using prepared statements
- XSS protection with htmlspecialchars()
- Admin access control

### Responsive Design
- Mobile-first approach
- Bootstrap 5 grid system
- Modern UI components
- Font Awesome icons

## Customization

### Adding New Features
1. Create new PHP files in appropriate directories
2. Update navigation menus
3. Add database tables if needed
4. Follow the existing code structure

### Styling
- Modify CSS in the `<style>` sections of each file
- Add custom CSS files if needed
- Update Bootstrap classes for different themes

## Troubleshooting

### Common Issues
1. **Database Connection Error**: Check credentials in `config/database.php`
2. **Session Issues**: Ensure session support is enabled in PHP
3. **Permission Denied**: Check file permissions on the project directory
4. **Images Not Loading**: Verify image URLs in the database

### Error Reporting
Enable PHP error reporting for development:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## Future Enhancements

- User registration and authentication
- Booking system implementation
- Payment gateway integration
- Email notifications
- Advanced search and filtering
- Image upload functionality
- Multi-language support

## Support

For issues and questions, please check the code comments and this documentation. The system is designed to be self-explanatory with clear variable names and structured code.

## License

This project is created for educational purposes. Feel free to modify and use as needed.
