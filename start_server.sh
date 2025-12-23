#!/bin/bash

echo "Starting AdminLogPanel development server..."
echo "Server will be available at: http://localhost:8000"
echo ""
echo "Default credentials:"
echo "  Admin - login: admin, password: password"
echo "  User  - login: user, password: password"
echo ""
echo "Press Ctrl+C to stop the server"
echo ""

cd public_www
php -S localhost:8000
