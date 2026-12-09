# Design Notes

This file explains what I learned while writing the code, two design decisions I took, and where I put the booking rules.

## 1. What I found while coding that was not in my analysis

When I wrote the code I came back to the analysis and fixed it. The full list is in the revision log at the end of `ANALYISIS.md`. These are the main things:

1. **Counting no-shows again.** After a patient is restricted, the same two no-shows would be counted again on the next no-show, and the patient would be restricted again at once. Also, when the manager removes a restriction, the old no-shows must not count. I added the column `users.restriction_reset_at`, and only the no-shows after that time are counted.
2. **The base roles cannot be renamed or deleted.** The code uses the role name `patient` when a patient registers (`assignRole('patient')`). If the manager deleted or renamed this role, the registration would break. So the four base roles can change their permissions, but not their names, and they cannot be deleted. The manager role cannot be changed at all.
3. **The doctor role needs a doctor profile.** A user with the doctor role but without a doctor profile has no schedule and no duration. So the role of a doctor is not given or taken from the roles API, only the doctors endpoints create doctors.
4. **A disabled user kept a working token.** A JWT token is valid until it expires, even if the account is disabled after that. I added the middleware `EnsureUserIsActive` which checks `is_active` on every protected route.
5. **The framework tried to redirect to a login page.** A request without the `Accept: application/json` header made Laravel look for a route called `login`, which does not exist. I told Laravel not to redirect guests, and I added JSON handlers in `bootstrap/app.php` for validation, authentication, permission, not found and server errors. Now all the errors have the same JSON shape.
6. **The user sends only the start time.** In my analysis the booking had a duration check. In the code the user sends only `start_at`, the end time is calculated from the doctor duration, and the start must be one of the slots of the doctor. So 10:10 is refused for a doctor who starts at 10:00 with 30-minute appointments.
7. **A schedule change can break booked appointments.** When the manager changes the schedule, the duration or the specialties of a doctor, the code checks the upcoming appointments. If one of them does not fit, the change is refused with `409` and the appointments are returned in `errors`.
8. **The medical record needs the right status.** A record can be written only when the patient has arrived, and an appointment can be completed only if it has a record.
9. **SQLite has no row locks.** `lockForUpdate()` does nothing in SQLite. The code is the same for MySQL, so I wrote in the README to use MySQL to test two patients booking at the same moment.

## 2. Two design decisions

### Decision 1: separate routes for "my" and "all" instead of one route with if-statements

The patient books and cancels through `/api/my/appointments`, and reception and the manager use `/api/appointments`.
Each route has its own permission (`appointments.create-own` and `appointments.create-any`, `appointments.cancel-own` and `appointments.cancel-any`).

Why:
- The brief asks for a separate permission for every route, and not the role name.
- The code of each controller is short, because it does not need to ask "who is this user?".
- The ownership check stays in one place: `AppointmentPolicy` checks that the appointment is really the patient's, or the doctor's.
- If the manager makes a new role (for example an assistant) and gives it `appointments.view-any`, it works without changing any code.

The two checks together are important. The manager has all the permissions, but he still cannot read a medical record, because the policy says he is not the doctor of that appointment.

### Decision 2: a cancelled or no-show appointment is not deleted, its status changes

When an appointment is cancelled, I keep the row and change `status` to `cancelled` (and save `cancelled_at` and `cancelled_by`).
The statuses are defined once in the enum `AppointmentStatus`, which also says which statuses keep the doctor time (`slotOccupying()`) and which changes are allowed (`canTransitionTo()`).

Why:
- The time becomes free immediately, because the available slots and the overlap checks only look at the appointments with a status that keeps the time (the scope `occupyingSlot`).
- I need the old rows to count the no-shows of a patient in the last 60 days and to keep the history.
- The foreign keys (medical records and the history of the patient) stay valid.
- There is no raw status text in the code, so a wrong status like `"canceled"` cannot be written by mistake.

## 3. Where the booking and time rules are, and why

The rules are in two classes in `app/Services`:

- `SlotService` creates the slots of a doctor for one date. It reads the working periods of that weekday, cuts them in pieces of the doctor duration, removes the times in the past, and removes the times that overlap with an appointment that still keeps the time. The same class is used to check that a start time is a real slot, so the list of free times and the booking always use the same calculation.
- `AppointmentService` has the rules: `book()` (past date, active doctor, doctor has the specialty, real slot, no overlap for the doctor, no overlap for the patient), `cancel()` (status flow and the 6-hour rule), `changeStatus()`, `markNoShow()` (end time and the automatic restriction) and `complete()`.
- `DoctorScheduleService` checks the schedule, duration and specialty changes against the upcoming appointments.

I chose this place and not the controllers or the form requests because:
- Both the patient route and the reception route call `AppointmentService::book()`, so both have exactly the same rules. The old system had the rules only in the mobile application, and this is the problem the client had.
- The controllers only check the permission and the owner (with the policy), and then call the service. They stay short.
- The form requests only check the shape of the data (required, date format, the id exists). They do not know the doctor schedule.
- The overlap check and the insert must happen in one database transaction, and this is easier to see in one method.

The booking steps in `book()`:

1. Check the rules that do not need the database lock (past date, doctor, specialty, working hours).
2. Start a transaction.
3. Lock the doctor row, then the patient row, with `lockForUpdate()` (always in this order, so two requests cannot wait for each other).
4. Check again if the doctor is free and if the patient is free. If not, stop with `409`.
5. Create the appointment.

If two patients send the same slot at the same moment, the second request waits for the lock, then it sees the first appointment and gets `409 Conflict` with the message `This appointment slot is no longer available.`

When a rule is broken, the service calls `abort(code, message)`. The error handler in `bootstrap/app.php` turns it into the same JSON shape as all the other responses.
