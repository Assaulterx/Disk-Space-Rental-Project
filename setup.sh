#!/bin/bash
# Quick Setup Script for Disk Space Rental System

echo "🚀 Disk Space Rental System - Quick Setup"
echo "==========================================="
echo ""

# Create directory structure
echo "📁 Creating directory structure..."
mkdir -p backend
mkdir -p uploads/encrypted
chmod 777 uploads/encrypted

echo "✅ Directories created successfully"
echo ""

# Create .htaccess for URL rewriting (optional)
echo "📝 Creating .htaccess..."
cat > .htaccess << 'EOF'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /disk-space-rental/
    RewriteRule ^index\.html$ - [L]
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . /disk-space-rental/index.html [L]
</IfModule>
EOF

echo "✅ .htaccess created"
echo ""

# Create git ignore
echo "📝 Creating .gitignore..."
cat > .gitignore << 'EOF'
/uploads/
/backend/config.php
.DS_Store
*.log
*.tmp
EOF

echo "✅ .gitignore created"
echo ""

echo "🎯 Setup Complete!"
echo ""
echo "Next Steps:"
echo "1. Open phpMyAdmin and create database 'disk_space_rental'"
echo "2. Copy-paste SQL queries to create tables"
echo "3. Create backend/config.php with database credentials"
echo "4. Test the frontend at http://localhost/disk-space-rental/"
echo ""
echo "Happy coding! 💪"
