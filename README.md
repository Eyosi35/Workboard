# WorkBoard

WorkBoard is a project and task management REST API built with Laravel. It helps organizations manage members, projects, tasks, assignments, and employee work submissions.

## Tech Stack

- PHP
- Laravel 13
- PostgreSQL
- Laravel Sanctum
- Pest
- Postman

## Implemented Features

### 1. Authentication
- User registration and login
- Logout using Laravel Sanctum
- Token-based authentication

### 2. Organization Management
- Create organizations
- Automatically assign the creator as organization admin
- View organization members
- Add, update, and remove members
- Organization-based roles

### 3. Project Management
- Create, view, update, and delete projects
- View organization projects
- Add and remove project members
- Bulk add multiple project members
- Role-based project access
- Project membership validation

### 4. Task Management
- Create tasks
- View all tasks within a project
- View individual task details
- Assign and unassign users
- View tasks assigned to the authenticated user
- Update and delete tasks (implementation completed; further testing and refinement ongoing)

### 5. Task Workflow
Implemented task status transitions:

- `pending` → `in_progress`
- `in_progress` → `under_review`

Current workflow rules:
- Only the assigned employee can start a task.
- Only the assigned employee can submit a task for review.
- Tasks cannot be started or submitted when their current status does not allow the transition.

### 6. Task Submissions and File Uploads
- Employees can submit completed work for review.
- Optional file attachments.
- Optional submission descriptions.
- Store uploaded files using Laravel's private local storage.
- Save file paths and submission details in PostgreSQL.
- Preserve multiple submissions per task.


## Current Focus

Building a practical project management API while learning Laravel backend development, service-layer architecture, database relationships, authorization, transactions, and file handling.