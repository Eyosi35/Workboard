# WorkBoard — Project Management API

WorkBoard is a RESTful project management API built with **Laravel**. It helps organizations manage members, organize projects, assign tasks, track progress, and review submitted work.

The project focuses on backend development practices, including authentication, authorization, service-layer architecture, database relationships, and business logic.

## Tech Stack

- **Backend:** PHP, Laravel
- **Database:** PostgreSQL
- **Authentication:** Laravel Sanctum
- **API Testing:** Postman
- **Architecture:** Service classes, Form Requests, Eloquent ORM
- **Authorization:** Laravel Gates
- **Identifiers:** UUIDs

## Features

### 1. Authentication
- User registration
- User login
- User logout
- Token-based authentication using Laravel Sanctum

### 2. Organization Management
- Create organizations
- Automatically assign the creator as organization admin
- View organizations
- Add organization members
- Update member roles
- Remove members
- Support multiple organizations per user

### 3. Project Management
- Create projects within organizations
- View organization projects
- View individual project details
- Add and remove project members
- Bulk-add multiple project members
- Update projects
- Delete projects
- Role-based project access

### 4. Task Management
- Create tasks within projects
- Assign tasks to project members
- Unassign users from tasks
- Update task information
- View individual tasks
- List all tasks in a project
- View tasks assigned to the authenticated user
- Delete tasks

### 5. Task Workflow and Review
WorkBoard implements a task lifecycle:

`Pending → In Progress → Under Review → Completed`

Features include:
- Assigned employees can start tasks.
- Employees can submit completed work for review.
- Submissions can include file attachments and descriptions.
- Managers and administrators can review submissions.
- Managers can approve or reject submitted work.
- Rejected tasks return to `In Progress`.
- Review decisions and feedback are recorded.

## Authorization and Business Rules

WorkBoard uses Laravel Gates to enforce access control.

- Organization roles are stored in the organization membership relationship.
- Organization admins can manage organization members.
- Admins and managers can create and manage projects and tasks.
- Project access is restricted according to organization membership and project membership.
- Users can only be assigned to projects and tasks when they satisfy the relevant membership requirements.
- Only assigned employees can start and submit their tasks.
- Only authorized managers and admins can approve or reject submissions.
- Users can only modify their own comments once the collaboration feature is implemented.

## Project Structure

The application follows a service-oriented approach to separate business logic from HTTP controllers.

```text
app/
├── Http/
│   ├── Controllers/
│   └── Requests/
│
├── Models/
│
└── Services/
    ├── OrganizationService.php
    ├── ProjectService.php
    ├── TaskService.php
    └── CommentService.php
```

- **Models:** Define database entities and relationships.
- **Controllers:** Handle incoming HTTP requests and API responses.
- **Form Requests:** Handle request validation.
- **Services:** Contain business logic and database operations.
- **Gates:** Handle authorization and access control.

## API Endpoints

All protected endpoints require a valid Sanctum Bearer Token.

### Authentication

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/register` | Register a user |
| POST | `/api/login` | Login |
| POST | `/api/logout` | Logout |

### Organizations

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/organizations` | List organizations |
| POST | `/api/organizations` | Create organization |
| POST | `/api/organizations/{organization}/members` | Add member |
| PATCH | `/api/organizations/{organization}/members` | Update member role |
| DELETE | `/api/organizations/{organization}/members` | Remove member |

### Projects

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/organizations/{organization}/projects` | List organization projects |
| POST | `/api/organizations/{organization}/projects` | Create project