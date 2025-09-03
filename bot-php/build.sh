#!/bin/bash

# Navigate to plain-php directory
cd plain-php

# Install composer dependencies
composer install --no-dev --optimize-autoloader

# Create .env file from example if it doesn't exist
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Return to root directory
cd ..

echo "Build completed successfully!"