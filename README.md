# Food Delivery System (Android + PHP)

A self-hosted, pure **PHP 8 + MySQL** backend/admin panel with a **pure Java Android app** consuming a REST API (no Firebase).

## Quick start (PHP backend)

1. Upload this repository to your hosting (InfinityFree-compatible) or run locally with PHP 8 + MySQL.
2. Create a MySQL database.
3. Open the installer:
   - `/<root>/install.php` (redirects to `admin/install/index.php`)
4. After install:
   - Admin panel: `/admin/index.php`
   - API health check: `/api/v1/health.php`

## API endpoints (v1)

- `POST /api/v1/auth.php?action=register`
- `POST /api/v1/auth.php?action=login`
- `GET  /api/v1/auth.php?action=me`
- `GET  /api/v1/restaurants.php?action=list`
- `GET  /api/v1/restaurants.php?action=detail&id=...`
- `POST /api/v1/orders.php?action=create` (Bearer token)
- `GET  /api/v1/orders.php?action=list` (Bearer token)
- `GET  /api/v1/orders.php?action=detail&id=...` (Bearer token)
- `POST /api/v1/orders.php?action=update_status` (driver/admin)
- `POST /api/v1/orders.php?action=proof_of_delivery` (multipart)
- `GET  /api/v1/notifications.php?action=list` (polling)
- `POST /api/v1/notifications.php?action=mark_read`
- `POST /api/v1/drivers.php?action=update_location` (driver)
- `GET  /api/v1/drivers.php?action=location&order_id=...`
- `GET  /api/v1/chat.php?action=threads`
- `GET  /api/v1/chat.php?action=messages&chat_id=...`
- `POST /api/v1/chat.php?action=send`

## Directory structure

```
/
├── admin/
│   ├── index.php
│   ├── dashboard.php
│   ├── install/
│   ├── api/
│   ├── includes/
│   └── assets/
├── api/
│   └── v1/
├── uploads/
├── storage/
├── config/
└── android-app/
    └── FoodDeliveryApp/
```

## Android app

The Android project scaffold is located at `android-app/FoodDeliveryApp/`.

It includes:
- Retrofit + OkHttp (with a security-challenge-friendly interceptor for restrictive free hosting)
- Room cache
- Glide
- Material 3 themes (DayNight)
- Google Maps dependencies (for order tracking)

Build and run using Android Studio.
