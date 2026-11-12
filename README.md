# EEC LMS — Learning Management System

A modern Learning Management System built with Laravel 12, featuring role-based access, automated certificate generation, and comprehensive progress tracking.

## Core Features

- **Course Management**: Author modules with lessons (PDF, Video, YouTube) and interactive quizzes.
- **Progress Tracking**: Real-time task-based progress calculation for learners.
- **Approval Workflows**: Instructor-led approval for lesson completions and module certifications.
- **Automated Certification**: Generation of verifiable PDF certificates upon course completion.
- **Role-Based Access**: Specialized interfaces for Learners, Instructors, and Admins.
- **Notifications**: In-app and email alerts for enrollment, approvals, and milestones.

## Technical Stack

- **Backend**: Laravel 12 (PHP 8.2+)
- **Frontend**: Tailwind CSS, Alpine.js (Vite)
- **Database**: MySQL / PostgreSQL
- **Key Packages**: Spatie Permission (RBAC), DomPDF (Certificates)

## Getting Started

1. **Clone the repository**:
   ```bash
   git clone <repository-url>
   cd eec-lms
   ```

2. **Install dependencies**:
   ```bash
   composer install
   npm install && npm run build
   ```

3. **Environment Setup**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database Migration & Seeding**:
   ```bash
   php artisan migrate --seed
   ```

5. **Start the server**:
   ```bash
   php artisan serve
   ```

## Development Status

This project is currently under active development. Refer to `PROJECT-TRACKER.md` for current progress, and `docs/` for detailed reviews and recommendations.

## License

The EEC LMS is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
