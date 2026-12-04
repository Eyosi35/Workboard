WorkBoard – Project Management API

WorkBoard is a RESTful project management API built with Laravel. It provides a structured backend for managing organizations, projects, and team members, with authentication and role-based access control.

The project focuses on building a maintainable backend using Laravel’s service classes, form request validation, database relationships, and authorization mechanisms.

🚀 Features

Authentication

* User registration.
* User login and logout.
* Token-based authentication using Laravel Sanctum.
* Secure password hashing.

Organization Management

* Create organizations.
* Retrieve organizations associated with the authenticated user.
* Manage organization memberships.
* Assign roles to organization members.
* Prevent duplicate memberships.

Project Management

* Create projects within organizations.
* Retrieve projects belonging to an organization.
* Add employees to projects.
* Remove members from projects.
* Control project membership through authorization.

Authorization

* Laravel Gates for access control.
* Organization membership-based permissions.
* Protected API endpoints.
* Validation of user permissions before performing sensitive operations.

🛠️ Tech Stack

* PHP – Backend programming language.
* Laravel – Backend framework.
* PostgreSQL – Relational database.
* Laravel Sanctum – API authentication.
* REST API – API architecture.
* Git & GitHub – Version control.

🏗️ Project Architecture

The application follows a structured approach to separate responsibilities.

app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   ├── OrganizationController.php
│   │   └── ProjectController.php
│   │
│   └── Requests/
│       ├── RegisterRequest.php
│       ├── LoginRequest.php
│       ├── StoreProjectRequest.php
│       ├── AddProjectMemberRequest.php
│       └── RemoveProjectMember.php
│
├── Models/
│   ├── User.php
│   ├── Organization.php
│   └── Project.php
│
└── Services/
    ├── OrganizationService.php
    └── ProjectService.php

Note: The structure above illustrates the main application components and may evolve as development continues.

⚙️ Installation and Setup

1. Clone the repository

git clone <repository-url>

2. Navigate to the project directory

cd workboard

3. Install dependencies

composer install

4. Configure environment variables

cp .env.example .env

Generate the application key:

php artisan key:generate

5. Configure the database

Update your .env file with your PostgreSQL credentials:

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=workboard
DB_USERNAME=your_username
DB_PASSWORD=your_password

6. Run migrations

php artisan migrate

7. Start the development server

php artisan serve

The API will be available at:

http://127.0.0.1:8000

🔌 API Endpoints

Authentication

Method	Endpoint	Description
POST	/api/register	Register a new user
POST	/api/login	Authenticate a user
POST	/api/logout	Log out the authenticated user

Organizations

Method	Endpoint	Description
GET	/api/organizations	Retrieve user’s organizations
POST	/api/organizations	Create an organization

Organization Membership

Method	Endpoint	Description
POST	/api/organizations/{organization}/members	Add an organization member

Projects

Method	Endpoint	Description
GET	/api/organizations/{organization}/projects	Retrieve organization projects
POST	/api/organizations/{organization}/projects	Create a project
POST	/api/projects/{project}/member	Add a project member
DELETE	/api/projects/{project}/member	Remove a project member

All protected endpoints require a valid Sanctum bearer token.

🧠 Development Principles

The project emphasizes practical backend development concepts:

* Service Classes: Business logic is separated from controllers.
* Form Request Validation: Incoming API data is validated through dedicated request classes.
* Eloquent Relationships: Database relationships are managed using Laravel Eloquent.
* Authorization: Gates are used to control access to protected operations.
* Database Design: UUID-based identifiers and relational database structures.
* RESTful Design: API endpoints follow resource-oriented conventions.

🎯 Project Goals

WorkBoard is a practical backend development project focused on improving software engineering skills through real-world implementation.

The main objectives are:

* Build maintainable and scalable Laravel applications.
* Understand separation of concerns.
* Practice business logic implementation.
* Improve database relationship design.
* Implement authentication and authorization.
* Develop clean and structured REST APIs.

📌 Project Status

Work in progress 🚧

New features and improvements are being implemented as the project evolves.

⸻

Developed with Laravel and PostgreSQL.