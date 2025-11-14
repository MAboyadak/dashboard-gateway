# Dashboard Service

A Laravel 11-based microservice that serves as the central gateway for all dashboard-related actions and data visualizations. This service integrates with multiple external services over REST APIs and provides a clean, modular architecture with comprehensive testing and caching strategies.

## 🏗️ Architecture

This service follows a **layered, service-based architecture** with clear separation of concerns:

- **Services**: Business logic layer with caching and error handling
- **DTOs**: Data Transfer Objects for request/response validation
- **Clients**: HTTP clients for external service communication
- **Events / Listeners**: Integrate core flows with audit logging

## 🚀 Features

- ✅ Laravel 11 with PHP 8.3+
- ✅ Redis caching with expiration strategies
- ✅ Centralized HTTP client with retry logic
- ✅ PSR-12 coding standards enforcement
- ✅ Comprehensive unit and feature tests
- ✅ Docker support with docker-compose
- ✅ Structured logging and error handling
- ✅ API resources and DTOs
- ✅ CI/CD ready with automated testing

## 📋 Requirements

- PHP 8.3+
- Composer
- Redis
- Docker & Docker Compose (optional)

## 🛠️ Installation

### 1. Clone and Setup
```bash
git clone <repository-url>
cd dashboard-service
composer install
```

### 2. Environment Configuration
```bash
cp .env.example .env
php artisan key:generate
```

Update your `.env` file with the following key configurations (placeholders are safe for public use and should be changed for real deployments):

```env
APP_NAME="Dashboard Service"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

# Redis Configuration
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_CACHE_DB=1

# Cache and Session
CACHE_STORE=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# External Services (example internal hostnames)
BASE_SERVICE_URL=http://core-service.local
ORDERING_SERVICE_URL=http://ordering-service.local
BUSINESS_ANALYTICS_SERVICE_URL=http://business-analytics-service.local
AUDIT_SERVICE_URL=http://audit-service.local
NOTIFICATION_SERVICE_URL=http://notification-service.local
DASHBOARD_URL=http://dashboard-frontend.local
RESET_PASSWORD_URL=http://dashboard-frontend.local/reset-password

# JWT configuration
JWT_KEY=change-me-to-a-random-32-char-string
JWT_ALGORITHM=HS256
JWT_EXPIRATION=3600
JWT_REFRESH_EXPIRATION=43200
```

### 3. Run with Docker (Recommended)

#### Build and start services
```bash
docker-compose up --build
```

The API will be available at `http://localhost:8000`.  
When running via Docker Compose, ensure your `.env` uses `REDIS_HOST=redis` so the app can reach the Redis container.

### 4. Run Locally
```bash
# Start Redis
redis-server

# Start Laravel development server
php artisan serve

# Run tests
php artisan test
```

## 🧪 Testing

### Run All Tests
```bash
php artisan test
```

### Run Specific Test Suite
```bash
# Feature tests
php artisan test --testsuite=Feature

# Unit tests
php artisan test --testsuite=Unit

# Auth tests only
php artisan test tests/Feature/Auth/
```

### Code Style
```bash
# Check code style
./vendor/bin/pint --test

# Fix code style
./vendor/bin/pint
```

## 🏗️ Project Structure

```
app/
├── Clients/                  # HTTP clients for external services
│   ├── BaseHttpClient.php
│   ├── AuthServiceClient.php
│   ├── OrderingServiceClient.php
│   ├── BusinessAnalyticsClient.php
│   ├── AuditServiceClient.php
│   ├── NotificationServiceClient.php
│   └── UserManagementClient.php
├── DTOs/                     # Data Transfer Objects
│   ├── BaseDTO.php
│   ├── Auth/
│   ├── Audit/
│   ├── BusinessAnalytics/
│   └── UserManagement/
├── Events/                   # Domain events for audit logging
├── Http/
│   ├── Controllers/          # API controllers (Auth, Users, Analytics, Store, Audit)
│   └── Middleware/           # JWT auth and API logging middleware
├── Services/                 # Business logic layer
│   ├── AuthenticationService.php
│   ├── UserManagementService.php
│   ├── BusinessAnalyticsService.php
│   ├── AuditService.php
│   ├── NotificationService.php
│   ├── StoreService.php
│   └── JWTService.php
├── Transformers/             # Transform external responses into API-friendly payloads
└── Helpers/                  # Shared helpers (caching, timestamp parsing, etc.)

config/
├── services.php              # External service configuration
├── audit.php                 # Audit service configuration
└── logging.php               # Logging channels (file + Graylog)

tests/
├── Feature/                  # HTTP feature tests
└── Unit/                     # Service and DTO unit tests
```

## 💡 What This Project Demonstrates (Interview-Friendly)

- **Clean Laravel microservice architecture** with clear layering (Controllers → Services → DTOs → Clients).
- **Resilient HTTP integration** using a centralized Guzzle client with retries, backoff, and structured logging.
- **Security-focused design** including JWT middleware, token blacklisting, and audit event hooks.
- **Production-ready concerns**: Redis caching, Graylog integration, Docker support, and PHPUnit test suites.

## 🔧 Configuration

### External Services
Configure external service URLs in `config/services.php`:

```php
'auth' => [
    'url' => env('AUTH_SERVICE_URL', 'http://localhost:8001'),
    'timeout' => env('AUTH_SERVICE_TIMEOUT', 30),
    'retry_attempts' => env('AUTH_SERVICE_RETRY_ATTEMPTS', 3),
],
```

### Caching
Redis caching is configured properly with abstraction helper layer for any failures

### Logging
Multiple logging channels are available:
- `gelf`: General dashboard logs
- `apis-gelf`: APIs Logger Channel
- `trusted-gelf`: Trusted TCP channel for sensitive logs

## 🚀 Deployment

For a detailed deployment guide (containerized deployment, health checks, and monitoring), see `docs/deployment.md`.

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Run tests: `php artisan test`
5. Check code style: `./vendor/bin/pint --test`
6. Submit a pull request

## 📄 License

This project is licensed under the MIT License.

## 🆘 Support

For support and questions:
- Create an issue in the repository
- Check the documentation
- Review the test cases for usage examples
