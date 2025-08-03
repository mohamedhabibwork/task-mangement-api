# Task Management System - ERD and Requirements Analysis

## Entity Relationship Diagram (ERD)

```
┌─────────────────────┐
│       USERS         │
├─────────────────────┤
│ id (PK)            │
│ name               │
│ email (UNIQUE)     │
│ email_verified_at  │
│ password           │
│ remember_token     │
│ created_at         │
│ updated_at         │
└─────────────────────┘
          │
          │ 1:N (created_by)
          ▼
┌─────────────────────┐
│       TASKS         │
├─────────────────────┤
│ id (PK)            │
│ title              │
│ description        │
│ status             │
│ due_date           │
│ created_by (FK)    │
│ assigned_to (FK)   │
│ created_at         │
│ updated_at         │
└─────────────────────┘
          │
          │ 1:N
          ▼
┌─────────────────────┐
│      COMMENTS       │
├─────────────────────┤
│ id (PK)            │
│ content            │
│ task_id (FK)       │
│ user_id (FK)       │
│ created_at         │
│ updated_at         │
└─────────────────────┘
          │
          │ N:1
          ▼
┌─────────────────────┐
│       USERS         │
│   (same as above)   │
└─────────────────────┘

┌─────────────────────┐
│        JOBS         │
├─────────────────────┤
│ id (PK)            │
│ queue              │
│ payload            │
│ attempts           │
│ reserved_at        │
│ available_at       │
│ created_at         │
└─────────────────────┘
```

## Relationships

1. **USERS ↔ TASKS (Creator)**
   - One user can create many tasks (1:N)
   - Each task is created by one user
   - Foreign Key: `created_by` in TASKS table

2. **USERS ↔ TASKS (Assignee)**
   - One user can be assigned many tasks (1:N)
   - Each task can be assigned to one user (nullable)
   - Foreign Key: `assigned_to` in TASKS table

3. **TASKS ↔ COMMENTS**
   - One task can have many comments (1:N)
   - Each comment belongs to one task
   - Foreign Key: `task_id` in COMMENTS table

4. **USERS ↔ COMMENTS**
   - One user can write many comments (1:N)
   - Each comment is written by one user
   - Foreign Key: `user_id` in COMMENTS table

5. **JOBS**
   - Independent table for Laravel queue system
   - Used for asynchronous email notifications

## Detailed Requirements Analysis

### 1. Core Requirements

#### A. Task Management
- **CRUD Operations**: Create, Read, Update, Delete tasks
- **Task Attributes**:
  - `title` (string, required)
  - `description` (text, required)
  - `status` (enum: pending, in-progress, completed)
  - `due_date` (date, required)
  - `created_by` (user reference, required)
  - `assigned_to` (user reference, optional)
- **Validation Rules**:
  - Title: required, string, max 255 characters
  - Description: required, text
  - Status: required, enum validation
  - Due date: required, date, not in past
  - Assignment: must be valid user ID

#### B. User Management
- **Authentication**: Only authenticated users can manage tasks
- **User Attributes**:
  - `name` (string, required)
  - `email` (string, unique, required)
  - `password` (hashed, required)
- **Authorization**:
  - Users can create tasks
  - Users can view tasks assigned to them
  - Users can view tasks they created
  - Users can edit/delete their own tasks

#### C. Comments System
- **CRUD Operations**: Add, Edit, Delete, View comments
- **Comment Attributes**:
  - `content` (text, required)
  - `task_id` (foreign key, required)
  - `user_id` (foreign key, required)
- **Business Rules**:
  - Multiple comments per task allowed
  - Comments are linked to specific users
  - Comments are linked to specific tasks

#### D. Notification System
- **Trigger**: New comment added to task
- **Recipient**: Task author (created_by user)
- **Method**: Email notification
- **Processing**: Asynchronous via Laravel queues

### 2. Technical Requirements

#### A. Advanced Queue Management
- **Implementation**: Laravel Queue system
- **Purpose**: Asynchronous email notifications
- **Queue Driver**: Database (configurable)
- **Job Processing**: Background workers

#### B. Design Patterns
- **Repository Pattern**: Data access abstraction
- **Service Pattern**: Business logic separation
- **Observer Pattern**: Event-driven notifications
- **Factory Pattern**: Model factories for testing

#### C. Best Practices
- **Laravel Conventions**: Follow PSR standards
- **API Resources**: Consistent response formatting
- **Middleware**: Authentication and rate limiting
- **Validation**: Form Request classes
- **Error Handling**: Consistent error responses

### 3. Optional Requirements (Plus Section)

#### A. Caching Strategy
- **Task Listing Cache**: Redis/Memcached implementation
- **Comment Cache**: Per-task comment caching
- **Cache Invalidation**:
  - Task updates invalidate task cache
  - New comments invalidate comment cache
  - Cache tags for efficient invalidation

#### B. Testing Requirements
- **Unit Tests**: Model methods, services, utilities
- **Feature Tests**: API endpoints, authentication flows
- **Test Coverage**: Minimum 80% code coverage
- **Test Database**: SQLite in-memory for speed

### 4. API Endpoints Structure

#### Authentication
- `POST /api/register` - User registration
- `POST /api/login` - User login
- `POST /api/logout` - User logout

#### Tasks
- `GET /api/tasks` - List tasks (with filters)
- `POST /api/tasks` - Create task
- `GET /api/tasks/{id}` - Show task details
- `PUT /api/tasks/{id}` - Update task
- `DELETE /api/tasks/{id}` - Delete task
- `GET /api/my-tasks` - List user's assigned tasks

#### Comments
- `GET /api/tasks/{task}/comments` - List task comments
- `POST /api/tasks/{task}/comments` - Add comment
- `PUT /api/comments/{id}` - Update comment
- `DELETE /api/comments/{id}` - Delete comment

### 5. Data Validation Rules

#### Task Validation
```php
'title' => 'required|string|max:255',
'description' => 'required|string',
'status' => 'required|in:pending,in-progress,completed',
'due_date' => 'required|date|after:today',
'assigned_to' => 'nullable|exists:users,id'
```

#### Comment Validation
```php
'content' => 'required|string|min:1|max:1000'
```

#### User Validation
```php
'name' => 'required|string|max:255',
'email' => 'required|email|unique:users,email',
'password' => 'required|string|min:8|confirmed'
```

### 6. Performance Considerations

- **Database Indexing**: On foreign keys, status, and date fields
- **Eager Loading**: Prevent N+1 queries
- **Pagination**: For large result sets
- **Cache Strategy**: Frequently accessed data
- **Queue Workers**: Efficient background processing

### 7. Security Considerations

- **Authentication**: Laravel Sanctum tokens
- **Authorization**: Policy-based access control
- **Input Validation**: Comprehensive validation rules
- **SQL Injection**: Eloquent ORM protection
- **Mass Assignment**: Fillable properties protection