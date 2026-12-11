# WorkBoard

A project and task management REST API built with Laravel. WorkBoard helps organizations manage members, organize projects, assign tasks, and track work progress.

## Tech Stack

- PHP
- Laravel
- PostgreSQL
- Laravel Sanctum
- Pest

## Implemented Features

- **Authentication:** User registration, login, and logout using Laravel Sanctum.
- **Organization Management:** Organization creation, member management, and role assignment.
- **Project Management:** Project CRUD, member management, and bulk member assignment.
- **Task Management:**
  - Create and view tasks.
  - View all tasks within a project.
  - View individual task details.
  - Assign and unassign users.
  - View tasks assigned to the authenticated user.
  - Update task details (implementation in progress).
- **Authorization:** Gates and project-level access control.

## What's Next

- Complete and test task updates.
- Implement task deletion.
- Implement task status workflow:
  - Pending
  - In Progress
  - Under Review
  - Completed
- Implement task submission, approval, and rejection.
- Add task comments and discussion history.
- Write feature and authorization tests.
- Refine error handling and API consistency.

## Getting Started

Clone the repository:

```bash
git clone https://github.com/Eyosi35/Workboard.git
cd Workboard
```

Install dependencies:

```bash
composer install
```

Configure the environment:

```bash
cp .env.example .env
php artisan key:generate
```

Configure your PostgreSQL database in `.env`, then run:

```bash
php artisan migrate
php artisan serve
```

## Running Tests

```bash
php artisan test
```

## Project Status

WorkBoard is an ongoing backend learning project focused on practical Laravel development, REST API design, database relationships, authorization, and maintainable application architecture.

---

**Built with Laravel by [Eyosi35](https://github.com/Eyosi35).**