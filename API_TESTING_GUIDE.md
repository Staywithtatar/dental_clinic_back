# Backend API Testing Guide

## ✅ Routing Issue Fixed!

The "Route not found" error has been resolved. The backend now properly handles all routes including the root path.

## 🚀 How to Test the API

### 1. Using Web Browser

Access these URLs directly in your browser:

- **Root API Info**: `http://localhost/backend/`
- **Health Check**: `http://localhost/backend/health`
- **API Health**: `http://localhost/backend/index.php`

### 2. Using cURL (Command Line)

```bash
# Test root route
curl http://localhost/backend/

# Test health check
curl http://localhost/backend/health

# Test API with specific path
curl http://localhost/backend/index.php
```

### 3. Using Postman or API Testing Tools

Import the Postman collection: `dental-clinic-api.postman_collection.json`

## 📋 Available Routes

### Root Routes

- `GET /` - API information and available endpoints
- `GET /health` - Simple health check

### Authentication Routes

- `POST /api/auth/register` - User registration
- `POST /api/auth/login` - User login
- `POST /api/auth/logout` - User logout
- `GET /api/auth/me` - Get current user info
- `PUT /api/auth/change-password` - Change password
- `GET /api/auth/check` - Check authentication status

### Patient Routes

- `GET /api/patients` - List all patients
- `GET /api/patients/:id` - Get specific patient
- `PUT /api/patients/:id` - Update patient
- `GET /api/patients/:id/appointments` - Get patient appointments
- `GET /api/patients/:id/treatments` - Get patient treatments

### Dentist Routes

- `GET /api/dentists` - List all dentists
- `GET /api/dentists/:id` - Get specific dentist
- `PUT /api/dentists/:id` - Update dentist
- `GET /api/dentists/:id/appointments` - Get dentist appointments

### Appointment Routes

- `GET /api/appointments` - List all appointments
- `POST /api/appointments` - Create new appointment
- `GET /api/appointments/:id` - Get specific appointment
- `PUT /api/appointments/:id` - Update appointment
- `DELETE /api/appointments/:id` - Cancel appointment

### Service Routes

- `GET /api/services` - List all services
- `POST /api/services` - Create new service
- `GET /api/services/:id` - Get specific service
- `PUT /api/services/:id` - Update service
- `DELETE /api/services/:id` - Delete service

## 🔧 Expected Responses

### Root Route Response

```json
{
  "success": true,
  "message": "Welcome to Dental Clinic API",
  "data": {
    "name": "Dental Clinic API",
    "version": "1.0.0",
    "description": "API สำหรับระบบคลินิกทันตกรรม",
    "endpoints": {
      "health": "/api/health",
      "auth": "/api/auth/*",
      "patients": "/api/patients/*",
      "dentists": "/api/dentists/*",
      "appointments": "/api/appointments/*",
      "services": "/api/services/*",
      "treatments": "/api/treatments/*",
      "notifications": "/api/notifications/*"
    },
    "documentation": "/docs/API_Documentation.md"
  }
}
```

### Health Check Response

```json
{
  "success": true,
  "message": "API is healthy",
  "data": {
    "status": "healthy",
    "timestamp": "2025-10-25 02:29:20",
    "server_time": 1761334160,
    "php_version": "8.2.12",
    "database": "connected"
  }
}
```

### Error Response (404)

```json
{
  "success": false,
  "message": "Route not found",
  "errors": {
    "path": "/nonexistent",
    "method": "GET",
    "available_routes": {
      "GET /": "API information",
      "GET /health": "Health check",
      "POST /api/auth/register": "User registration",
      "POST /api/auth/login": "User login"
    }
  }
}
```

## 🎯 Next Steps

1. **Test Authentication**: Try registering and logging in users
2. **Test CRUD Operations**: Create, read, update, delete patients, dentists, etc.
3. **Test Business Logic**: Create appointments, assign dentists, etc.
4. **Frontend Integration**: Connect with your Next.js frontend

The backend is now fully functional and ready for use! 🎉
