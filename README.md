# Issue Tracker

A web-based issue management system built with Laravel 12 and Filament 3. Features role-based access control, issue tracking with image uploads, task progress monitoring, and REST API support for mobile integration.

## Features

- **Role-Based Access Control** - Admin, Operator, and Mechanic roles
- **Issue Management** - Create, assign, track, and resolve issues
- **Image Uploads** - Attach problem and completion photos to issues
- **Progress Tracking** - Monitor task completion with current/total progress
- **Dashboard** - Overview statistics and recent activities
- **Excel Export** - Export issue data to spreadsheet
- **REST API** - Full API with token authentication for mobile apps

## Tech Stack

- **Backend:** Laravel 12, PHP 8.2+
- **Admin Panel:** Filament 3
- **Frontend:** Vite, Tailwind CSS
- **Database:** MySQL
- **Authentication:** Laravel Sanctum (API), Session (Web)

## Installation

```bash
# Clone the repository
git clone https://github.com/yourusername/issue-tracker.git
cd issue-tracker

# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Configure database in .env file
# DB_DATABASE=issue_tracker
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Build assets
npm run build

# Start the server
php artisan serve
```

## Usage

Access the admin panel at: `http://localhost:8000/admin`

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/login` | User login |
| POST | `/api/register` | User registration |
| GET | `/api/user` | Get authenticated user |
| POST | `/api/logout` | User logout |
| GET | `/api/issues` | List all issues |
| POST | `/api/issues` | Create new issue |
| GET | `/api/issues/{id}` | Get issue details |
| PUT | `/api/issues/{id}` | Update issue |
| DELETE | `/api/issues/{id}` | Delete issue |
| POST | `/api/issues/{id}/images` | Upload issue images |
| GET | `/api/dashboard` | Dashboard statistics |
| GET | `/api/mechanics` | List mechanics |

## Screenshots

<img width="1898" height="951" alt="admin-dashboard" src="https://github.com/user-attachments/assets/55888bba-8b1a-46c6-af66-b316f13d62a7" />
<img width="1910" height="956" alt="issue-dash" src="https://github.com/user-attachments/assets/274d83ed-83e2-47ee-a2ec-783bf425ed6e" />
<img width="1892" height="952" alt="3" src="https://github.com/user-attachments/assets/aadcd231-441a-45a7-9b16-b954df9bc348" />






