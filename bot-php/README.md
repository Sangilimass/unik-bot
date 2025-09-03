# Amazon Telegram Bot

A PHP-based Telegram bot that posts Amazon deals and offers to a Telegram channel with affiliate links.

## Features

- Fetches real-time deal data from Apify (via webhooks and fallback polling)
- Transforms data into a standard message format
- Deduplicates and detects price changes
- Reliably sends messages to a Telegram channel
- Adds affiliate tag to Amazon links

## Requirements

- PHP 8.1+
- MySQL
- Redis (for queues)
- Composer

## Project Structure

This project provides two implementations:

1. **Laravel Implementation** - Full-featured implementation using Laravel framework
2. **Plain PHP Implementation** - Lightweight alternative without Laravel

## Environment Variables

```
# Apify Integration
APIFY_TOKEN=your_apify_api_key
APIFY_DATASET_ID=your_apify_dataset_id
APIFY_ACTOR_ID=your_apify_actor_id
APIFY_POLLING_INTERVAL=300

# Telegram Integration
TELEGRAM_BOT_TOKEN=your_telegram_bot_token
TELEGRAM_CHANNEL_ID=your_channel_id

# Affiliate Settings
AFFILIATE_TAG=sangili428203-21

# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=amazon_telegram_bot
DB_USERNAME=root
DB_PASSWORD=

# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Admin Dashboard
ADMIN_USERNAME=admin
ADMIN_PASSWORD=secure_password
```

## Installation

### Laravel Implementation

1. Clone the repository
2. Install dependencies: `composer install`
3. Copy `.env.example` to `.env` and configure environment variables
4. Run database migrations: `php artisan migrate`
5. Start the queue worker: `php artisan queue:work`

### Plain PHP Implementation

1. Clone the repository
2. Install dependencies: `composer install -d plain-php`
3. Copy `plain-php/.env.example` to `plain-php/.env` and configure environment variables
4. Run database migrations: `php plain-php/bin/migrate.php`
5. Start the worker: `php plain-php/bin/worker.php`

## Usage

### Webhook Endpoint

The webhook endpoint for Apify is available at:

- Laravel: `/webhook/apify`
- Plain PHP: `/plain-php/webhook.php`

You can test the webhook locally using curl:

```bash
curl -X POST -H "Content-Type: application/json" -d @sample-apify-item.json http://localhost:8000/webhook/apify
```

### Polling Command

To manually poll for new items from Apify:

- Laravel: `php artisan apify:poll`
- Plain PHP: `php plain-php/bin/poll-apify.php`

### Admin Dashboard

The admin dashboard is available at:

- Laravel: `/admin`
- Plain PHP: `/plain-php/admin.php`

## Sample Apify Item

```json
{
  "asin": "B000EXAMPLE",
  "title": "Sample Product Title",
  "image": "https://example.com/image.jpg",
  "price_original": "₹6,999",
  "price_discount": "₹3,149",
  "currency": "₹",
  "url": "https://www.amazon.in/dp/B000EXAMPLE"
}
```

## Sample Telegram Message

```
<b>Sample Product Title</b>
<s>₹6,999</s> ➜ <b>₹3,149</b>
```

With an inline keyboard button "Buy Now" linking to the affiliate URL.

## Docker Setup

```bash
# Build and start containers
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate

# Start queue worker
docker-compose exec app php artisan queue:work
```

## Testing

```bash
# Laravel tests
php artisan test

# Plain PHP tests
cd plain-php && ./vendor/bin/phpunit
```

## License

MIT