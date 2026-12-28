# DTI Bohol Leave Monitoring System

A Laravel and MySQL leave tracker based on the supplied DTI HTML screens. It has separate Employee and Admin portals, login roles, leave applications, approval decisions, leave balance management, a leave calendar, history, employee accounts, and reports. Each menu page has its own Blade view under `resources/views/employee` or `resources/views/admin`.

## XAMPP and MySQL setup

1. Install and open XAMPP. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`.
3. Select **New**, create a database named `dti_leave_tracker`, and choose the `utf8mb4_unicode_ci` collation.
4. From a terminal, go to this project folder and install PHP dependencies:

   ```sh
   composer install
   ```

5. Copy `.env.example` to `.env` if you do not already have an `.env` file. Configure these values for the default XAMPP MySQL account:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dti_leave_tracker
   DB_USERNAME=root
   DB_PASSWORD=
   DTI_ADMIN_SEED_PASSWORD="Set-a-unique-password-of-at-least-16-characters"
   ```

   If you set a MySQL password in XAMPP, put it in `DB_PASSWORD`.

6. Generate the Laravel application key and create the tables plus sample accounts:

   ```sh
   php artisan key:generate
   php artisan migrate --seed
   ```

7. Start the Laravel development server:

   ```sh
   php artisan serve --host=0.0.0.0 --port=8000
   ```

8. Open the forwarded port 8000 URL provided by your IDE (or `http://127.0.0.1:8000` locally) and choose the matching account type on the login form.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@dti.gov.ph` | The value of `DTI_ADMIN_SEED_PASSWORD` in `.env` |
| Employee | `employee@dti.gov.ph` | `employee123` |

Choose a unique admin password with at least 16 characters before running the seeder. Create additional employee accounts from **Admin → Employee Management**.

If the database was seeded before changing the password, start MySQL in XAMPP and run this once to update only the admin account:

```sh
php artisan db:seed --class=AdminUserSeeder
```

## Leave request flow

1. Sign in as an employee and submit a leave type, date range, and reason.
2. The system counts weekdays, rejects date ranges that overlap a pending or approved request, and saves the application as **Pending**.
3. Sign in as the administrator and open **Applications**.
4. Approve or reject the request. On approval, the matching leave balance is reduced by the number of weekdays. If the balance is too low, the request is declined with an explanation.
5. The employee can view the result and any administrator comment under **My Applications** or **Leave History**.

The working-day calculation excludes Saturdays, Sundays, and holidays entered on the Admin **Leave Calendar** page.

## Page folders

- `resources/views/auth/login.blade.php` — role selection and login
- `resources/views/employee/` — dashboard, application form, applications, calendar, balances, history, profile, and settings
- `resources/views/admin/` — dashboard, employee management, applications, calendar, balances, history, reports, accounts, and settings
- `resources/views/layouts/portal.blade.php` — shared sidebar and portal header
