# 🐱 PurrVet - Cat Veterinary Management System

A modern, professional veterinary management system specifically designed for cat care. Built with PHP, MySQL, and modern web technologies.

![PurrVet Screenshot](https://img.shields.io/badge/Version-1.0-blue?style=for-the-badge&logo=veterinary&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

## ✨ Features

- **🔐 Secure Authentication System** - Role-based login for veterinarians and staff
- **🐱 Cat Patient Management** - Complete feline patient profiles with medical history
- **📅 Appointment Scheduling** - Easy-to-use appointment booking and management
- **💉 Vaccination Tracking** - Keep track of vaccination schedules and due dates
- **📋 Medical Records** - Comprehensive medical record keeping
- **👥 Owner Management** - Contact information and emergency contacts
- **📊 Dashboard Analytics** - Overview of clinic statistics and activities
- **📱 Mobile Responsive** - Works perfectly on all devices

## 🚀 Quick Start

### Prerequisites

- XAMPP (includes Apache, MySQL, and PHP)
- Web browser
- Text editor (optional)

### Installation Steps

1. **Start XAMPP Services**
   ```
   - Start Apache
   - Start MySQL
   ```

2. **Set Up Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema: `database/setup.sql`
   - The database will be created automatically with sample data

3. **Configure Application**
   - The app is pre-configured for XAMPP defaults
   - Database: `cat_veterinary_clinic`
   - User: `root`
   - Password: (empty)

4. **Access the Application**
   ```
   http://localhost/Laparan-Withdatabase/
   ```

### 🔑 Default Login Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `admin123` |
| Veterinarian | `drsmith` | `vet123` |

## 📁 Project Structure

```
Laparan-Withdatabase/
├── auth/
│   ├── login.php          # Authentication logic
│   └── logout.php         # Session cleanup
├── config/
│   └── database.php       # Database configuration
├── database/
│   └── setup.sql          # Database schema and sample data
├── index.html             # Login page
├── dashboard.php          # Main dashboard
├── cats.php              # Cat management
├── add-cat.php           # Add new cat form
└── README.md             # This file
```

## 🎨 Design Features

- **Modern UI/UX** - Clean, professional interface with cat-themed design
- **Responsive Design** - Works on desktop, tablet, and mobile
- **Intuitive Navigation** - Easy-to-use sidebar navigation
- **Visual Feedback** - Hover effects, animations, and status indicators
- **Professional Color Scheme** - Veterinary-appropriate colors and styling

## 🛠️ Technology Stack

- **Frontend**: HTML5, CSS3, JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Styling**: Custom CSS with modern design patterns
- **Icons**: Font Awesome 6.4
- **Fonts**: Poppins (Google Fonts)

## 📊 Database Schema

The application uses a well-structured database with the following main tables:

- `users` - System users (veterinarians, staff)
- `cats` - Feline patient records
- `cat_owners` - Pet owner information
- `appointments` - Appointment scheduling
- `medical_records` - Medical history and treatments
- `vaccinations` - Vaccination tracking

## 🔧 Configuration

### Database Configuration
Edit `config/database.php` to modify database settings:

```php
private $host = 'localhost';
private $db_name = 'cat_veterinary_clinic';
private $username = 'root';
private $password = '';
```

### Adding New Users
New veterinarians and staff can be added through the database or by extending the application with a user management interface.

## 🚀 Features in Detail

### Dashboard
- Real-time statistics
- Recent cats overview
- Upcoming appointments
- Quick action buttons

### Cat Management
- Complete patient profiles
- Search and filter functionality
- Owner contact information
- Medical history integration

### Appointments
- Schedule and manage appointments
- Different appointment types
- Status tracking
- Calendar integration ready

### Medical Records
- Detailed medical history
- Treatment plans
- Prescription tracking
- Follow-up scheduling

## 📱 Mobile Support

The application is fully responsive and provides an excellent experience on:
- Desktop computers
- Tablets
- Mobile phones
- All modern browsers

## 🔒 Security Features

- Session management
- SQL injection prevention (prepared statements)
- Input validation and sanitization
- Role-based access control
- Secure password handling

## 🎯 Future Enhancements

- Report generation (PDF)
- Email notifications
- Appointment reminders
- Inventory management
- Payment tracking
- Advanced analytics

## 💡 Usage Tips

1. **Adding Your First Cat**: Use the "Add New Cat" button from the dashboard
2. **Navigation**: Use the sidebar menu to access different sections
3. **Search**: Use the search functionality to quickly find cats or owners
4. **Mobile**: The app works great on mobile devices for on-the-go access

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `config/database.php`

2. **Login Issues**
   - Use the provided default credentials
   - Ensure the database has been set up correctly

3. **Missing Pages**
   - Ensure all files are in the correct directory structure
   - Check file permissions

## 🤝 Support

This veterinary management system is designed to be intuitive and user-friendly. The modern design makes it immediately recognizable as a professional veterinary application.

## 📄 License

This project is created for educational and professional veterinary use.

---

**PurrVet** - *Professional Cat Care Management* 🐱

Made with ❤️ for feline health professionals
