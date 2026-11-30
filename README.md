# 6CS056 - Advanced Full Stack Development Workshops

Training Institute Management System built progressively across Workshops 1 to 4 in Laravel.

## Structure

Each workshop is organized both as a standalone folder on `main` and as a dedicated Git branch:

| Workshop | Folder | Branch | Topics Covered |
| --- | --- | --- | --- |
| Workshop 1 | `workshop-1/` | `Workshop1` | Basic Laravel setup, migrations, Eloquent models, closure routes, validation, Blade views, Student & Course CRUD |
| Workshop 2 | `workshop-2/` | `Workshop2` | MVC refactoring, resource controllers (`Route::resource`), route model binding, layouts, partials, Blade components, DRY validation |
| Workshop 3 | `workshop-3/` | `Workshop3` | REST API (`install:api`, `routes/api.php`), `Api\StudentController` & `Api\CourseController`, `FormRequest` validation, Eloquent API Resources, HTTP status codes |
| Workshop 4 | `workshop-4/` | `Workshop4` | Authentication (`AuthController`), `auth`/`guest` middleware, user roles (`user`/`admin`), `AdminSeeder`, course ownership, `manage-course` Gate authorization |

## Running Any Workshop Locally

```bash
cd workshop-1   # or workshop-2, workshop-3, workshop-4
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # --seed needed for Workshop 4 AdminSeeder
php artisan test
php artisan serve
```
