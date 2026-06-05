# WEMakeStudio Exhibition Management & Lead Generation Platform

## Overview
A comprehensive cloud-based platform for exhibition floor plan management, lead generation, and automated email campaigns powered by AI.

## Features
- **Staff Authentication**: Secure login system for team members
- **Exhibition Management**: Add and manage yearly exhibition shows
- **Floor Plan Visualization**: Interactive floor plans with color-coded lead status
- **Contact Discovery**: Automated email extraction from exhibition websites
- **AI Email Automation**: Human-like personalized email campaigns
- **Lead Tracking**: Visual dashboard for monitoring opportunities
- **Smart Scheduling**: Automated email timing (6 months, 3 months, post-show)

## Technology Stack
- **Backend**: PHP 8.x with MySQL database
- **Frontend**: Modern HTML5, CSS3, JavaScript with Tailwind CSS
- **AI Integration**: OpenAI API for email generation
- **Email Service**: SMTP/PHPMailer for automated campaigns
- **Floor Plan Processing**: Image processing and OCR capabilities

## Installation
1. Set up XAMPP/WAMP server environment
2. Create MySQL database from `database/schema.sql`
3. Configure `config/database.php` with your credentials
4. Set up AI API keys in `config/ai.php`
5. Configure email settings in `config/email.php`

## Quick Start
1. Import database schema
2. Create admin user via registration
3. Add first exhibition show
4. Configure AI email templates
5. Start automated campaigns

## Directory Structure
```
├── backend/           # PHP API endpoints
├── frontend/          # Web interface
├── config/           # Configuration files
├── database/         # Database schema and migrations
├── assets/           # CSS, JS, images
└── docs/            # Documentation
```

## Browser Compatibility
- Chrome (Recommended)
- Firefox, Edge, Safari
- Compatible with Windows and macOS
