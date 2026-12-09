# Dental Clinic and Appointments Management System (RESTful API)

This is my Task 07 project. It is a REST API (no web pages) for a dental clinic complex that has many specialties and doctors.
Patients can register, choose a specialty and a doctor, see the free times and book an appointment.
Reception, doctors and the manager have their own work, and the manager can create roles and permissions from the API.

Built with:

- PHP 8.3 or newer and Laravel 13
- JWT login with `tymon/jwt-auth`
- Roles and permissions with `spatie/laravel-permission`
- SQLite (default) or MySQL

Other documents in the root of the repository:

- `ANALYISIS.md`: the analysis (roles matrix, entities, business rules, statuses, questions, revision log)
- `DESIGN.md`: what I found while coding, two design decisions, and where the booking rules are
- `postman/`: the Postman collection with an example response for every request

## How to run the project

You need PHP 8.3+, Composer and the PHP extension `pdo_sqlite` (or MySQL).

1. Clone the repository and open the folder.

   ```bash
   git clone <repository-url>
   cd <repository-folder>
   ```

2. Install the packages.

   ```bash
   composer install
   ```

3. Create the settings file.

   ```bash
   cp .env.example .env
   ```

4. Generate the application key and the JWT secret key. Both are written in `.env`.

   ```bash
   php artisan key:generate
   php artisan jwt:secret --force
   ```

   `--force` is needed because `.env` already has an empty `JWT_SECRET=` line, and without it the command asks for a confirmation (the default answer is no, so no key is created).

5. Prepare the database.
   - SQLite (default): create an empty file.

     ```bash
     touch database/database.sqlite
     ```

     On Windows use `type nul > database\database.sqlite`.
   - MySQL: create an empty database, then in `.env` put `DB_CONNECTION=mysql` and fill `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD`.

6. Create the tables and the demo data (permissions, roles, accounts, doctors, appointments).

   ```bash
   php artisan migrate --seed
   ```

   To start again from zero at any time use `php artisan migrate:fresh --seed`.

7. Start the server.

   ```bash
   php artisan serve
   ```

   The API is now on `http://localhost:8000/api`.

If you change a value in `.env` after the server started, run `php artisan config:clear`.

## Demo accounts

The password of all the accounts is `password`.

| Email | Password | Role | Notes |
|---|---|---|---|
| manager@clinic.test | password | manager | Has all the permissions |
| reception@clinic.test | password | receptionist | |
| ahmad.doctor@clinic.test | password | doctor | Orthodontics and Cosmetic Dentistry, 30 minutes, Sunday and Tuesday 10:00 to 16:00 |
| sara.doctor@clinic.test | password | doctor | Implants, 45 minutes, Monday, Wednesday and Thursday 09:00 to 15:00 |
| patient1@clinic.test | password | patient | |
| patient2@clinic.test | password | patient | |
| restricted@clinic.test | password | patient | Restricted: cannot book alone for 10 days |

The seeder also creates 6 appointments (the dates are calculated from the day you run the seeder), so every action can be tested:

1. Old completed appointment of patient 1 with a medical record.
2. Old confirmed appointment of patient 2 (test: arrived, medical record, complete).
3. Old confirmed appointment of patient 2 (test: no-show).
4. Old confirmed appointment of patient 2 (test: second no-show, the patient becomes restricted).
5. Future confirmed appointment of patient 1 with Dr. Sara (test: cancel).
6. Future pending appointment of patient 2 with Dr. Sara (test: confirm).

## Testing with Postman

1. Import `postman/Dental_Clinic_API.postman_collection.json`.
2. The variable `baseUrl` is `http://localhost:8000`. Change it if your server uses another address.
3. Open the folder `1. Authentication` and run the login requests first. Each login saves its token in a variable (`manager_token`, `reception_token`, and so on) and the other requests use them.
4. The folders are in the order of the work: authentication, roles and permissions, doctors and slots, appointments, medical records. The requests of a folder depend on the ones before them, so run them in order.
5. Every request has a saved example with the real response. The test of every request checks the status code.
6. Before you run the whole collection a second time, run `php artisan migrate:fresh --seed`.

Every request needs the header `Accept: application/json` (the collection already has it). The protected requests also need `Authorization: Bearer <token>`.

## Main endpoints

All the routes start with `/api`. Every protected route has its own permission, and the policy checks the owner when needed.

Authentication
- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`

Roles and permissions (manager)
- `GET /roles` (search and filter), `GET /permissions` (search and filter), `GET /roles/{role}/permissions`
- `POST /roles`, `PUT /roles/{role}`, `DELETE /roles/{role}`
- `POST /roles/{role}/permissions` (add), `DELETE /roles/{role}/permissions` (remove)
- `PUT /users/{user}/role` (give a role to a user)

Clinic management
- Specialties: `GET`, `POST`, `PUT`, `DELETE /specialties`
- Doctors: `GET /doctors` (filter by `specialty_id`), `GET /doctors/{doctor}`, `POST`, `PUT`, `DELETE /doctors`
- `PUT /doctors/{doctor}/specialties` and `PUT /doctors/{doctor}/schedule`
- Patients: `GET /patients`, `POST /patients` (reception registers a patient), `DELETE /patients/{patient}/restriction` (manager)

Slots and appointments
- `GET /doctors/{doctor}/slots?date=2026-12-20&specialty_id=1`
- Patient: `GET /my/appointments`, `POST /my/appointments`, `POST /my/appointments/{id}/cancel`, `GET /my/appointments/{id}/medical-record`
- Reception and manager: `GET /appointments`, `POST /appointments`, `POST /appointments/{id}/cancel`, `/confirm`, `/arrive`, `/no-show`
- Doctor: `GET /doctor/appointments`, `POST /appointments/{id}/complete`
- Medical record (doctor of the appointment): `GET`, `POST`, `PUT /appointments/{id}/medical-record`

Every response has the same shape:

```json
{ "success": true, "message": "...", "data": {}, "errors": null }
```

The list endpoints also have a `meta` part with `current_page`, `per_page`, `total` and `last_page`.

## Business rules (short)

- A patient cannot book in the past, outside the doctor working hours, or at a time that is not one of the doctor slots.
- A doctor cannot have two appointments at the same time, and a patient cannot have two appointments at the same time.
- A patient can cancel only 6 hours or more before the appointment. Reception and manager can cancel at any time.
- A patient who does not come twice in 60 days cannot book alone for 14 days. Reception and manager can still book for him, and the manager can remove the restriction.
- A doctor sees only his own schedule. Only the doctor of the appointment can write or read its medical record. Reception and manager cannot read it.
- The patient sees the treatment details only after the appointment is completed.
- The manager role cannot be changed or deleted. The four base roles cannot be deleted or renamed.

The full list is in `ANALYISIS.md`.

## Things to know

- Dates and times use the timezone in `config/app.php` (UTC). A booking time is sent like `2026-12-20 10:30`.
- Two patients booking the same slot at the same moment: the booking uses a transaction and locks the doctor row (`lockForUpdate`). SQLite does not have row locks, so use MySQL to test this case for real.
- The permissions are saved in the cache by the permission package. If you change a permission directly in the database and nothing changes in the API, run `php artisan permission:cache-reset`.
