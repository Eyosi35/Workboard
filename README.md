# WorkBoard – Project & Task Management API

A RESTful project and task management API built with **Laravel 13**, **PHP**, and **PostgreSQL**. WorkBoard helps organizations manage members, projects, tasks, assignments, and task workflows.

## Tech Stack

- PHP 8.6
- Laravel 13
- PostgreSQL
- Laravel Sanctum
- Pest (automated testing)
- REST API

## Features

### Authentication
- User registration and login.
- Logout using Laravel Sanctum.
- Protected API endpoints.

### Organization Management
- Create and view organizations.
- Automatically assign the creator as organization admin.
- Add and remove organization members.
- Manage member roles: admin, manager, and employee.
- Restrict organization operations using authorization Gates.

### Project Management
- Create, view, update, and delete projects.
- Automatically add the project creator as a member.
- Add and remove project members.
- Add multiple members to a project.
- Restrict project access based on membership and permissions.
- Filter projects according to organization membership and role.

### Task Management
- Create, update, view, and delete tasks.
- Assign and unassign tasks.
- View project tasks and assigned tasks.
- Set task deadlines and descriptions.
- Validate project membership before assigning tasks.

### Task Workflow
Tasks follow a structured workflow:

`Pending → In Progress → Under Review → Completed`

- Employees can start assigned tasks.
- Employees can submit tasks for review.
- Managers and admins can approve or reject submissions.
- Rejected tasks can return to the in-progress stage.
- Task submissions support descriptions and file attachments.

### Collaboration and Activity Tracking
- Add comments to tasks.
- Edit and delete comments.
- Track task activities, including creation, assignment, updates, and workflow actions.
- View task activity history.

## Architecture

The application follows a service-oriented structure:

- **Controllers:** Handle HTTP requests and responses.
- **Services:** Contain business logic and application operations.
- **Form Requests:** Handle request validation.
- **API Resources:** Standardize API responses.
- **Models:** Manage database relationships and data.
- **Authorization Gates:** Control access to protected operations.

## Database Design

Main models include:

- User
- Organization
- Project
- Task
- TaskSubmission
- Comment
- TaskActivity

Many-to-many relationships are used for organization and project memberships, with pivot data for membership roles and timestamps.

## Testing

Feature tests use Pest and Laravel's testing tools.

Current automated test coverage includes:

- Organization creation and membership management.
- Organization role permissions.
- Project creation and creator membership.
- Project member management.
- Project access restrictions.
- Project updates and deletion.

Task management and workflow test coverage is still being expanded.

Run the test suite:

```bash
php artisan test
```

Run a specific test file:

```bash
php artisan test --filter=ProjectTest
```

## Installation

1. Clone the repository:

```bash
git clone https://github.com/Eyosi35/Workboard.git
cd Workboard
```

2. Install dependencies:

```bash
composer install
```

3. Create the environment file:

```bash
cp .env.example .env
```

4. Generate the application key:

```bash
php artisan key:generate
```

5. Configure your PostgreSQL database in `.env`.

6. Run migrations:

```bash
php artisan migrate
```

7. Start the development server:

```bash
php artisan serve
```

## Project Status

**Core organization and project management:** Implemented and covered by feature tests.

**Task management, workflow, and collaboration:** Implemented; automated testing and refinement are ongoing.

WorkBoard is an ongoing backend development project focused on building a structured, maintainable REST API using Laravel and practical software engineering principles.