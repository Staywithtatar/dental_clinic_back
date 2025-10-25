# Dental Clinic Management System API Documentation

## Overview
This API provides endpoints for managing a dental clinic system including patients, dentists, appointments, treatments, and notifications.

## Base URL
```
http://localhost/backend
```

## Authentication
The API uses JWT (JSON Web Token) for authentication. Include the token in the Authorization header:

```
Authorization: Bearer <your_access_token>
```

## Response Format
All responses follow this format:

### Success Response
```json
{
    "success": true,
    "message": "Success message",
    "data": {
        // Response data
    }
}
```

### Error Response
```json
{
    "success": false,
    "message": "Error message",
    "errors": {
        // Validation errors (if any)
    }
}
```

## Endpoints

### Authentication

#### Register Patient
- **POST** `/api/auth/register`
- **Description**: Register a new patient
- **Body**:
```json
{
    "username": "patient01",
    "email": "patient@example.com",
    "password": "password123",
    "name": "John Doe",
    "phone": "0812345678",
    "date_of_birth": "1990-01-01",
    "gender": "male",
    "address": "123 Main St",
    "medical_history": "None"
}
```

#### Login
- **POST** `/api/auth/login`
- **Body**:
```json
{
    "username": "patient01",
    "password": "password123"
}
```

#### Logout
- **POST** `/api/auth/logout`
- **Headers**: Authorization required

#### Get Current User
- **GET** `/api/auth/me`
- **Headers**: Authorization required

#### Change Password
- **PUT** `/api/auth/change-password`
- **Headers**: Authorization required
- **Body**:
```json
{
    "current_password": "oldpassword",
    "new_password": "newpassword123"
}
```

#### Refresh Token
- **POST** `/api/auth/refresh`
- **Body**:
```json
{
    "refresh_token": "your_refresh_token"
}
```

### Patients

#### Get All Patients (Head Dentist Only)
- **GET** `/api/patients`
- **Headers**: Authorization required (Head Dentist)
- **Query Parameters**:
  - `page` (optional): Page number
  - `limit` (optional): Items per page
  - `search` (optional): Search by name
  - `email` (optional): Filter by email
  - `phone` (optional): Filter by phone
  - `gender` (optional): Filter by gender

#### Get Patient by ID
- **GET** `/api/patients/{id}`
- **Headers**: Authorization required

#### Update Patient
- **PUT** `/api/patients/{id}`
- **Headers**: Authorization required
- **Body**: Patient data to update

#### Get Patient Appointments
- **GET** `/api/patients/{id}/appointments`
- **Headers**: Authorization required
- **Query Parameters**:
  - `status` (optional): Filter by appointment status

#### Get Patient Treatments
- **GET** `/api/patients/{id}/treatments`
- **Headers**: Authorization required
- **Query Parameters**:
  - `page` (optional): Page number
  - `limit` (optional): Items per page

#### Search Patients
- **GET** `/api/patients/search?q={query}`
- **Headers**: Authorization required (Dentist or Head Dentist)

#### Get New Patients
- **GET** `/api/patients/new`
- **Headers**: Authorization required (Head Dentist)

#### Get Inactive Patients
- **GET** `/api/patients/inactive`
- **Headers**: Authorization required (Head Dentist)

#### Get Patient Statistics
- **GET** `/api/patients/stats`
- **Headers**: Authorization required (Head Dentist)

### Dentists

#### Get All Dentists
- **GET** `/api/dentists`
- **Headers**: Authorization required (Dentist or Head Dentist)

#### Get Dentist by ID
- **GET** `/api/dentists/{id}`
- **Headers**: Authorization required

#### Update Dentist
- **PUT** `/api/dentists/{id}`
- **Headers**: Authorization required
- **Body**: Dentist data to update

#### Get Dentist Appointments
- **GET** `/api/dentists/{id}/appointments`
- **Headers**: Authorization required
- **Query Parameters**:
  - `date` (optional): Filter by date

#### Get Dentist Performance
- **GET** `/api/dentists/{id}/performance`
- **Headers**: Authorization required
- **Query Parameters**:
  - `year` (optional): Year
  - `month` (optional): Month

#### Get Today's Appointments
- **GET** `/api/dentists/{id}/today`
- **Headers**: Authorization required

#### Get Pending Appointments
- **GET** `/api/dentists/{id}/pending`
- **Headers**: Authorization required

#### Get Available Dentists
- **GET** `/api/dentists/available`
- **Headers**: Authorization required (Head Dentist)
- **Query Parameters**:
  - `date`: Date
  - `time`: Time
  - `duration`: Duration in minutes

#### Get Dentists by Specialization
- **GET** `/api/dentists/specialization/{specialization}`
- **Headers**: Authorization required (Dentist or Head Dentist)

#### Get Dentist Statistics
- **GET** `/api/dentists/stats`
- **Headers**: Authorization required (Head Dentist)

### Appointments

#### Get All Appointments
- **GET** `/api/appointments`
- **Headers**: Authorization required
- **Query Parameters**:
  - `page` (optional): Page number
  - `limit` (optional): Items per page
  - `status` (optional): Filter by status
  - `date_from` (optional): Start date
  - `date_to` (optional): End date
  - `patient_name` (optional): Filter by patient name

#### Get Appointment by ID
- **GET** `/api/appointments/{id}`
- **Headers**: Authorization required

#### Create Appointment
- **POST** `/api/appointments`
- **Headers**: Authorization required (Patient)
- **Body**:
```json
{
    "service_id": 1,
    "appointment_date": "2024-01-15",
    "appointment_time": "10:00:00",
    "notes": "Regular checkup"
}
```

#### Update Appointment
- **PUT** `/api/appointments/{id}`
- **Headers**: Authorization required
- **Body**: Appointment data to update

#### Cancel Appointment
- **DELETE** `/api/appointments/{id}`
- **Headers**: Authorization required

#### Assign Appointment
- **PUT** `/api/appointments/{id}/assign`
- **Headers**: Authorization required (Head Dentist)
- **Body**:
```json
{
    "dentist_id": 1
}
```

#### Confirm Appointment
- **PUT** `/api/appointments/{id}/confirm`
- **Headers**: Authorization required (Dentist)

#### Start Treatment
- **PUT** `/api/appointments/{id}/start`
- **Headers**: Authorization required (Dentist)

#### Complete Appointment
- **PUT** `/api/appointments/{id}/complete`
- **Headers**: Authorization required (Dentist)

#### Get Today's Appointments
- **GET** `/api/appointments/today`
- **Headers**: Authorization required

#### Get Upcoming Appointments
- **GET** `/api/appointments/upcoming`
- **Headers**: Authorization required

#### Get Pending Appointments
- **GET** `/api/appointments/pending`
- **Headers**: Authorization required

#### Get My Cases (Dentist)
- **GET** `/api/appointments/my-cases`
- **Headers**: Authorization required (Dentist)

#### Get Available Time Slots
- **GET** `/api/appointments/available-slots`
- **Headers**: Authorization required
- **Query Parameters**:
  - `dentist_id`: Dentist ID
  - `date`: Date
  - `duration`: Duration in minutes

#### Get Appointment Statistics
- **GET** `/api/appointments/stats`
- **Headers**: Authorization required (Head Dentist)
- **Query Parameters**:
  - `date_from`: Start date
  - `date_to`: End date

### Services

#### Get All Services
- **GET** `/api/services`
- **Headers**: Authorization required

#### Get Service by ID
- **GET** `/api/services/{id}`
- **Headers**: Authorization required

#### Create Service
- **POST** `/api/services`
- **Headers**: Authorization required (Head Dentist)
- **Body**:
```json
{
    "service_name": "Teeth Cleaning",
    "description": "Professional teeth cleaning",
    "duration_minutes": 60,
    "price": 500.00
}
```

#### Update Service
- **PUT** `/api/services/{id}`
- **Headers**: Authorization required (Head Dentist)
- **Body**: Service data to update

#### Delete Service
- **DELETE** `/api/services/{id}`
- **Headers**: Authorization required (Head Dentist)

#### Search Services
- **GET** `/api/services/search`
- **Headers**: Authorization required
- **Query Parameters**:
  - `name` (optional): Search by name
  - `min_price` (optional): Minimum price
  - `max_price` (optional): Maximum price
  - `max_duration` (optional): Maximum duration

#### Get Popular Services
- **GET** `/api/services/popular`
- **Headers**: Authorization required

#### Get Services by Price Range
- **GET** `/api/services/price-range`
- **Headers**: Authorization required
- **Query Parameters**:
  - `min_price`: Minimum price
  - `max_price`: Maximum price

#### Get Services by Duration
- **GET** `/api/services/duration`
- **Headers**: Authorization required
- **Query Parameters**:
  - `max_duration`: Maximum duration in minutes

#### Get Service Statistics
- **GET** `/api/services/stats`
- **Headers**: Authorization required (Head Dentist)

#### Update Service Status
- **PUT** `/api/services/{id}/status`
- **Headers**: Authorization required (Head Dentist)
- **Body**:
```json
{
    "is_active": true
}
```

#### Get Unused Services
- **GET** `/api/services/unused`
- **Headers**: Authorization required (Head Dentist)

### Treatments

#### Get All Treatments
- **GET** `/api/treatments`
- **Headers**: Authorization required

#### Get Treatment by ID
- **GET** `/api/treatments/{id}`
- **Headers**: Authorization required

#### Create Treatment
- **POST** `/api/treatments`
- **Headers**: Authorization required (Dentist)
- **Body**:
```json
{
    "appointment_id": 1,
    "dentist_id": 1,
    "patient_id": 1,
    "service_id": 1,
    "treatment_date": "2024-01-15",
    "diagnosis": "Cavity in tooth #12",
    "treatment_provided": "Filling",
    "medications": "Pain medication",
    "cost": 500.00
}
```

#### Update Treatment
- **PUT** `/api/treatments/{id}`
- **Headers**: Authorization required
- **Body**: Treatment data to update

#### Get Treatments by Patient
- **GET** `/api/treatments/patient/{id}`
- **Headers**: Authorization required

#### Get Treatments by Dentist
- **GET** `/api/treatments/dentist/{id}`
- **Headers**: Authorization required

#### Get Treatments by Date Range
- **GET** `/api/treatments/date-range`
- **Headers**: Authorization required
- **Query Parameters**:
  - `date_from`: Start date
  - `date_to`: End date

#### Get Treatment Statistics
- **GET** `/api/treatments/stats`
- **Headers**: Authorization required (Head Dentist)

#### Get Dentist Treatment Statistics
- **GET** `/api/treatments/dentist-stats/{id}`
- **Headers**: Authorization required

#### Get Service Treatment Statistics
- **GET** `/api/treatments/service-stats/{id}`
- **Headers**: Authorization required

#### Get Most Expensive Treatments
- **GET** `/api/treatments/most-expensive`
- **Headers**: Authorization required

#### Get Least Expensive Treatments
- **GET** `/api/treatments/least-expensive`
- **Headers**: Authorization required

### Notifications

#### Get All Notifications
- **GET** `/api/notifications`
- **Headers**: Authorization required

#### Get Unread Notifications
- **GET** `/api/notifications/unread`
- **Headers**: Authorization required

#### Get Recent Notifications
- **GET** `/api/notifications/recent`
- **Headers**: Authorization required

#### Get Notifications by Type
- **GET** `/api/notifications/type/{type}`
- **Headers**: Authorization required

#### Mark Notification as Read
- **PUT** `/api/notifications/{id}/read`
- **Headers**: Authorization required

#### Mark All Notifications as Read
- **PUT** `/api/notifications/read-all`
- **Headers**: Authorization required

#### Delete Notification
- **DELETE** `/api/notifications/{id}`
- **Headers**: Authorization required

#### Get Notification Count
- **GET** `/api/notifications/count`
- **Headers**: Authorization required

#### Get Notification Statistics
- **GET** `/api/notifications/stats`
- **Headers**: Authorization required

#### Create Notification
- **POST** `/api/notifications`
- **Headers**: Authorization required
- **Body**:
```json
{
    "user_id": 1,
    "type": "reminder",
    "title": "Appointment Reminder",
    "message": "You have an appointment tomorrow",
    "related_appointment_id": 1
}
```

#### Cleanup Old Notifications
- **DELETE** `/api/notifications/cleanup`
- **Headers**: Authorization required (Head Dentist)

### Dashboard

#### Get Dashboard Statistics
- **GET** `/api/dashboard/stats`
- **Headers**: Authorization required (Head Dentist)

#### Get Recent Activity
- **GET** `/api/dashboard/recent-activity`
- **Headers**: Authorization required (Head Dentist)

#### Get Today's Appointments
- **GET** `/api/dashboard/today-appointments`
- **Headers**: Authorization required

#### Get Pending Appointments
- **GET** `/api/dashboard/pending-appointments`
- **Headers**: Authorization required

#### Get Upcoming Appointments
- **GET** `/api/dashboard/upcoming-appointments`
- **Headers**: Authorization required

#### Get Head Dentist Dashboard
- **GET** `/api/dashboard/head`
- **Headers**: Authorization required (Head Dentist)

#### Get Dentist Dashboard
- **GET** `/api/dashboard/dentist/{id}`
- **Headers**: Authorization required

#### Get Patient Dashboard
- **GET** `/api/dashboard/patient/{id}`
- **Headers**: Authorization required

## Error Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 422 | Validation Error |
| 429 | Rate Limit Exceeded |
| 500 | Internal Server Error |

## Rate Limiting

The API implements rate limiting to prevent abuse. By default:
- 1000 requests per hour per IP address
- Rate limit headers are included in responses:
  - `X-RateLimit-Limit`: Maximum requests allowed
  - `X-RateLimit-Remaining`: Remaining requests
  - `X-RateLimit-Reset`: Time when limit resets

## CORS

The API supports CORS for cross-origin requests. Allowed origins, methods, and headers are configurable.

## Examples

### Register and Login Flow

1. Register a new patient:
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

2. Login:
```bash
curl -X POST http://localhost/backend/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "patient01",
    "password": "password123"
  }'
```

3. Use the access token for subsequent requests:
```bash
curl -X GET http://localhost/backend/api/patients/1 \
  -H "Authorization: Bearer <access_token>"
```

### Create Appointment

```bash
curl -X POST http://localhost/backend/api/appointments \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <access_token>" \
  -d '{
    "service_id": 1,
    "appointment_date": "2024-01-15",
    "appointment_time": "10:00:00",
    "notes": "Regular checkup"
  }'
```

## Support

For support and questions, please contact the development team.

