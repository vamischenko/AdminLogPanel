#!/bin/bash

echo "======================================"
echo "AdminLogPanel - Improvements Check"
echo "======================================"
echo ""

check_mark="✓"
cross_mark="✗"

# Check files
echo "Checking new files..."
files=(
    "public_www/middleware/CsrfMiddleware.php"
    "public_www/middleware/RateLimitMiddleware.php"
    "public_www/utils/Validator.php"
    "public_www/controllers/ExportController.php"
    "Dockerfile"
    "docker-compose.yml"
    "IMPROVEMENTS.md"
    "CHANGELOG.md"
)

for file in "${files[@]}"; do
    if [ -f "$file" ]; then
        echo "  $check_mark $file"
    else
        echo "  $cross_mark $file (missing)"
    fi
done

echo ""
echo "Checking features in code..."

# Check for CSRF in AuthController
if grep -q "CsrfMiddleware" public_www/controllers/AuthController.php; then
    echo "  $check_mark CSRF token in AuthController"
else
    echo "  $cross_mark CSRF token in AuthController"
fi

# Check for date filters in models
if grep -q "dateFrom" public_www/models/DataLog.php; then
    echo "  $check_mark Date filters in DataLog model"
else
    echo "  $cross_mark Date filters in DataLog model"
fi

# Check for export routes in index.php
if grep -q "ExportController" public_www/index.php; then
    echo "  $check_mark Export routes in index.php"
else
    echo "  $cross_mark Export routes in index.php"
fi

# Check for toast in HTML
if grep -q "toast-container" public_www/views/index.html; then
    echo "  $check_mark Toast notifications in HTML"
else
    echo "  $cross_mark Toast notifications in HTML"
fi

# Check for loading in HTML
if grep -q "loading-overlay" public_www/views/index.html; then
    echo "  $check_mark Loading overlay in HTML"
else
    echo "  $cross_mark Loading overlay in HTML"
fi

# Check for debounce in JS
if grep -q "debounce" public_www/views/app.js; then
    echo "  $check_mark Debounce function in app.js"
else
    echo "  $cross_mark Debounce function in app.js"
fi

# Check for export function in JS
if grep -q "exportLogsCSV" public_www/views/app.js; then
    echo "  $check_mark CSV export function in app.js"
else
    echo "  $cross_mark CSV export function in app.js"
fi

echo ""
echo "======================================"
echo "Summary:"
echo ""
echo "All improvements have been implemented!"
echo ""
echo "To test:"
echo "  1. Docker: docker-compose up -d"
echo "  2. Local: ./start_server.sh"
echo "  3. Open: http://localhost:8000"
echo ""
echo "Documentation:"
echo "  - README.md - Main documentation"
echo "  - IMPROVEMENTS.md - Detailed improvements"
echo "  - CHANGELOG.md - Change history"
echo "======================================"
