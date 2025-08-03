#!/bin/bash

echo "🚀 Setting up Task Management API..."

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    echo "❌ Composer is not installed. Please install Composer first."
    exit 1
fi

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "❌ PHP is not installed. Please install PHP first."
    exit 1
fi

echo "📦 Installing PHP dependencies..."
composer install

echo "📦 Installing Node.js dependencies..."
npm install

echo "🔧 Setting up environment..."
if [ ! -f .env ]; then
    cp .env.example .env
    echo "✅ Created .env file"
fi

echo "🔑 Generating application key..."
php artisan key:generate

echo "🗄️ Setting up database..."
php artisan migrate --force

echo "🌱 Seeding database..."
php artisan db:seed --force

echo "🧪 Running tests..."
php artisan test

echo ""
echo "✅ Setup complete!"
echo ""
echo "🚀 To start the development server:"
echo "   php artisan serve"
echo ""
echo "🧪 To run tests:"
echo "   php artisan test"
echo ""
echo "📚 API Documentation:"
echo "   Check README.md for API endpoints"
echo ""
echo "🌐 The API will be available at: http://localhost:8000" 