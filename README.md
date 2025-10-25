# Dental Clinic Management System API

ระบบจัดการคลินิกทันตกรรมที่ครอบคลุมและสมบูรณ์ พัฒนาด้วย PHP และ MySQL

## 🚀 Features

### ระบบหลัก
- ✅ **Authentication & Authorization** - ระบบยืนยันตัวตนด้วย JWT
- ✅ **Patient Management** - จัดการข้อมูลผู้ป่วย
- ✅ **Dentist Management** - จัดการข้อมูลทันตแพทย์
- ✅ **Appointment System** - ระบบนัดหมาย
- ✅ **Treatment History** - ประวัติการรักษา
- ✅ **Service Management** - จัดการบริการ
- ✅ **Notification System** - ระบบแจ้งเตือน
- ✅ **Dashboard & Reports** - หน้าปัดและรายงาน

### ระบบความปลอดภัย
- 🔒 **JWT Authentication** - การยืนยันตัวตนแบบ Token
- 🔒 **Role-Based Access Control** - ควบคุมสิทธิ์ตาม Role
- 🔒 **Rate Limiting** - จำกัดจำนวนการเรียก API
- 🔒 **CORS Protection** - ป้องกัน Cross-Origin
- 🔒 **Input Validation** - ตรวจสอบข้อมูลนำเข้า
- 🔒 **SQL Injection Protection** - ป้องกัน SQL Injection

### ระบบรองรับ
- 📱 **RESTful API** - API แบบมาตรฐาน
- 📱 **JSON Response** - ตอบกลับแบบ JSON
- 📱 **Pagination Support** - รองรับการแบ่งหน้า
- 📱 **Error Handling** - จัดการข้อผิดพลาด
- 📱 **Logging System** - ระบบบันทึก Log
- 📱 **Configuration Management** - จัดการการตั้งค่า

## 📋 Requirements

- PHP 7.4 หรือใหม่กว่า
- MySQL 5.7 หรือใหม่กว่า
- Apache/Nginx Web Server
- Composer (สำหรับ dependencies)

## 🛠️ Installation

### 1. Clone Repository
```bash
git clone <repository-url>
cd dental-clinic-api
```

### 2. ตั้งค่าฐานข้อมูล
```bash
# สร้างฐานข้อมูล
mysql -u root -p
CREATE DATABASE dental_clinic;
USE dental_clinic;

# นำเข้าข้อมูล
mysql -u root -p dental_clinic < database/Databaselastup.sql
```

### 3. ตั้งค่าการเชื่อมต่อฐานข้อมูล
แก้ไขไฟล์ `config/config.php`:
```php
'database' => [
    'host' => 'localhost',
    'database' => 'dental_clinic',
    'username' => 'your_username',
    'password' => 'your_password',
    'charset' => 'utf8mb4'
]
```

### 4. ตั้งค่า Web Server
#### Apache
```apache
<VirtualHost *:80>
    ServerName dental-clinic.local
    DocumentRoot /path/to/dental-clinic-api
    
    <Directory /path/to/dental-clinic-api>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

#### Nginx
```nginx
server {
    listen 80;
    server_name dental-clinic.local;
    root /path/to/dental-clinic-api;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 5. ตั้งค่า Permissions
```bash
chmod -R 755 /path/to/dental-clinic-api
chmod -R 777 logs/
chmod -R 777 cache/
```

## 🔧 Configuration

### การตั้งค่าหลัก
แก้ไขไฟล์ `config/config.php`:

```php
return [
    'app' => [
        'name' => 'Dental Clinic Management System',
        'version' => '1.0.0',
        'debug' => true,
        'timezone' => 'Asia/Bangkok'
    ],
    
    'jwt' => [
        'secret_key' => 'your-secret-key-here',
        'access_token_expire' => 86400, // 24 hours
        'refresh_token_expire' => 604800 // 7 days
    ],
    
    'api' => [
        'rate_limit' => [
            'enabled' => true,
            'max_requests' => 1000,
            'window' => 3600
        ]
    ]
];
```

### การตั้งค่าฐานข้อมูล
```php
'database' => [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'dental_clinic',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4'
]
```

## 📚 API Documentation

ดูเอกสาร API ที่สมบูรณ์ได้ที่ [API Documentation](docs/API_Documentation.md)

### ตัวอย่างการใช้งาน

#### 1. ลงทะเบียนผู้ป่วยใหม่
```bash
curl -X POST http://localhost/backend/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "username": "patient01",
    "email": "patient@example.com",
    "password": "password123",
    "name": "John Doe",
    "phone": "0812345678"
  }'
```

#### 2. เข้าสู่ระบบ
```bash
curl -X POST http://localhost/backend/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "patient01",
    "password": "password123"
  }'
```

#### 3. สร้างนัดหมาย
```bash
curl -X POST http://localhost/backend/api/appointments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <access_token>" \
  -d '{
    "service_id": 1,
    "appointment_date": "2024-01-15",
    "appointment_time": "10:00:00"
  }'
```

## 🏗️ Architecture

### โครงสร้างระบบ
```
backend/
├── config/                 # การตั้งค่า
│   ├── config.php         # การตั้งค่าหลัก
│   └── database.php       # การตั้งค่าฐานข้อมูล
├── controllers/           # Controllers
│   ├── AuthController.php
│   ├── PatientController.php
│   ├── DentistController.php
│   ├── AppointmentController.php
│   └── ...
├── middleware/            # Middleware
│   ├── AuthMiddleware.php
│   ├── RoleMiddleware.php
│   ├── RateLimitMiddleware.php
│   └── CORSMiddleware.php
├── models/               # Models
│   ├── BaseModel.php
│   ├── User.php
│   ├── Patient.php
│   └── ...
├── routes/               # Routes
│   └── api.php
├── utils/                # Utilities
│   ├── Response.php
│   ├── Validator.php
│   ├── JWTHandler.php
│   ├── SessionAuth.php
│   └── Logger.php
├── database/             # Database
│   └── Databaselastup.sql
├── docs/                 # Documentation
│   └── API_Documentation.md
├── logs/                 # Log files
├── cache/                # Cache files
├── index.php             # Entry point
├── autoload.php          # Autoloader
└── .htaccess             # Apache configuration
```

### การทำงานของระบบ
1. **Request** → **CORS Middleware** → **Rate Limit Middleware**
2. **Router** → **Auth Middleware** → **Role Middleware**
3. **Controller** → **Model** → **Database**
4. **Response** → **Logger** → **Client**

## 🔐 Security Features

### Authentication
- JWT Token-based authentication
- Access Token (24 hours)
- Refresh Token (7 days)
- Password hashing with bcrypt

### Authorization
- Role-based access control (RBAC)
- Patient, Dentist, Head Dentist roles
- Resource-level permissions

### Protection
- Rate limiting (1000 requests/hour)
- CORS protection
- SQL injection prevention
- XSS protection
- CSRF protection

## 📊 Monitoring & Logging

### Logging System
- API request/response logging
- Error logging
- Authentication logging
- Database query logging

### Log Levels
- EMERGENCY
- ALERT
- CRITICAL
- ERROR
- WARNING
- NOTICE
- INFO
- DEBUG

## 🚀 Performance

### Optimizations
- Database connection pooling
- Query optimization
- Response compression
- Caching system
- Rate limiting

### Scalability
- Stateless API design
- Horizontal scaling support
- Database indexing
- Efficient pagination

## 🧪 Testing

### Manual Testing
ใช้ Postman Collection ที่มีให้:
```bash
# Import Postman Collection
dental-clinic-api.postman_collection.json
```

### API Testing
```bash
# Test authentication
curl -X POST http://localhost/backend/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"test","password":"test"}'

# Test protected endpoint
curl -X GET http://localhost/backend/api/patients \
  -H "Authorization: Bearer <token>"
```

## 🐛 Troubleshooting

### ปัญหาที่พบบ่อย

#### 1. Database Connection Error
```
Error: Database connection failed
```
**วิธีแก้:**
- ตรวจสอบการตั้งค่าใน `config/config.php`
- ตรวจสอบว่า MySQL service ทำงานอยู่
- ตรวจสอบ username/password

#### 2. JWT Token Error
```
Error: Invalid or expired token
```
**วิธีแก้:**
- ตรวจสอบ JWT secret key
- ตรวจสอบ token expiration
- ใช้ refresh token

#### 3. CORS Error
```
Error: CORS policy blocked
```
**วิธีแก้:**
- ตรวจสอบการตั้งค่า CORS
- เพิ่ม origin ที่อนุญาต
- ตรวจสอบ preflight requests

#### 4. Rate Limit Error
```
Error: Rate limit exceeded
```
**วิธีแก้:**
- รอให้ rate limit reset
- เพิ่ม rate limit ใน config
- ใช้ different IP address

### Debug Mode
เปิด debug mode ใน `config/config.php`:
```php
'app' => [
    'debug' => true
]
```

## 📈 Performance Monitoring

### Database Performance
- Query execution time
- Connection pool usage
- Slow query logging

### API Performance
- Response time
- Throughput
- Error rate

### System Resources
- Memory usage
- CPU usage
- Disk usage

## 🔄 Maintenance

### Regular Tasks
- Database backup
- Log rotation
- Cache cleanup
- Security updates

### Monitoring
- Health checks
- Performance metrics
- Error tracking
- User activity

## 📞 Support

### Documentation
- [API Documentation](docs/API_Documentation.md)
- [Database Schema](database/Databaselastup.sql)
- [Postman Collection](dental-clinic-api.postman_collection.json)

### Contact
- Email: support@dentalclinic.com
- Phone: +66-xxx-xxx-xxxx
- Website: https://dentalclinic.com

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## 📝 Changelog

### Version 1.0.0
- Initial release
- Complete API implementation
- Authentication system
- All core features implemented

---

**Dental Clinic Management System API** - ระบบจัดการคลินิกทันตกรรมที่สมบูรณ์และพร้อมใช้งาน
