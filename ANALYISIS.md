# Dental Clinic & Appointment Management System

---

## 1. Client Overview and Problem Statement

The client manages a multi-specialty dental clinic where several doctors may serve one or more specialties, each doctor having a recurring weekly schedule and a fixed appointment duration. The current system has security and scheduling weaknesses: hiding mobile-app buttons does not protect API operations, simultaneous requests can create overlapping appointments, and access to patient records is not sufficiently restricted.

The proposed solution is a secure, documented RESTful API that centralizes authentication, role and permission management, appointment scheduling, attendance, patient restrictions, and medical records. All business rules must be enforced on the server, responses must follow one consistent JSON structure, and access to sensitive data must be checked independently of the client interface.

### 1.1 Problems in the Existing System and Their Solutions

| Existing problem / client concern | Required system solution |
|---|---|
| The old system relies on hiding buttons in the mobile application. A user can still send a request manually. | Protect every API endpoint with authentication and a specific permission. Enforce ownership and business rules on the server; never rely on frontend visibility. |
| A patient was able to submit a request to modify a doctor's diagnosis. | Keep medical records separate from appointment data. Only the doctor who owns the appointment may create or update its medical record. Apply an authorization policy to the record, not merely a hidden button. |
| Two patients were able to book the same doctor's slot at almost the same time. | Perform availability validation and appointment creation inside a database transaction, use an appropriate row/slot lock, and enforce a database-level overlap/uniqueness safeguard where the database design permits it. Return a conflict response to the losing request. |
| Patients must not see other patients' records. | Scope patient queries to the authenticated patient and apply ownership policies to individual resources. Do not expose medical-record fields in general appointment responses. |
| A doctor must not see another doctor's schedule. | Scope schedule and appointment queries to the authenticated doctor and authorize access to each appointment. |
| Reception staff need to manage appointments but must not read or change diagnoses. | Give reception staff appointment-management permissions only. Exclude medical-record read/write permissions and medical-record fields from their API responses. |
| A patient who repeatedly misses appointments should not be able to book online temporarily. | Count qualifying no-shows in a rolling 60-day period and automatically restrict patient self-booking for 14 days after the second qualifying absence. Reception staff and the manager may still book on the patient's behalf. |
| Appointment cancellation has a six-hour limit for patients. | Check the appointment start time on the server. Patients may cancel only when at least six hours remain; reception staff may cancel at any time. |
| The manager needs flexible roles and permissions. | Use a permission-based authorization model with dynamic role and permission management. Route access must be based on permissions, not hard-coded role names. |

---

## 2. Roles and Permission Matrix


###  Permission Matrix

**Legend**
- **Allowed:** The role may perform the operation.
- **Denied:** The role may not perform the operation.
- **Conditional:** The operation is allowed only under the condition stated in the cell.

| Operation / Permission | Manager | Receptionist | Doctor | Patient |
|---|---|---|---|---|
| Register a patient account | Allowed | Allowed, when registering a new patient at reception | Denied | Allowed, for self-registration |
| Log in / log out | Allowed | Allowed | Allowed | Allowed |
| View own account profile | Allowed | Allowed | Allowed | Allowed |
| View another user's account details | Allowed, for administration | Conditional: only the patient details needed for reception work | Denied, except authorized patient information needed for the doctor's own appointment | Denied |
| Manage specialties (create, view, update, delete) | Allowed | Denied | Denied | View only |
| Manage doctor accounts / doctor profiles | Allowed | Denied | Denied | Denied |
| Link a doctor to specialties / remove a specialty link | Allowed | Denied | Denied | Denied |
| Create or update a doctor's weekly working schedule | Allowed | Denied | Denied, unless separately authorized by the manager | Denied |
| Set a doctor's fixed appointment duration | Allowed | Denied | Denied, unless separately authorized by the manager | Denied |
| View doctors | Allowed | Allowed | Denied by default (the manager can grant it from the roles API) | Allowed |
| Filter doctors by specialty | Allowed | Allowed | Allowed | Allowed |
| View available appointment slots | Allowed | Allowed | Denied | Allowed |
| Create an appointment for oneself | Not applicable (the manager books through "create for any patient") | Denied as a patient action | Denied as a patient action | Conditional: only for self, if not restricted, and if all booking rules pass |
| Create an appointment for any patient | Allowed | Allowed | Denied | Denied |
| View all clinic appointments | Allowed | Allowed, excluding medical-record information | Denied | Denied |
| View appointments belonging to a specific patient | Allowed | Allowed, for reception operations | Conditional: only appointments assigned to the authenticated doctor | Conditional: own appointments only |
| View the doctor's appointment schedule | Allowed | Allowed, for reception operations | Conditional: own schedule only | Denied |
| View own upcoming and previous appointments | Allowed, if applicable | Allowed, if applicable | Allowed, for own doctor schedule | Allowed, own appointments only |
| Filter appointments by status / date | Allowed | Allowed | Conditional: within own schedule | Conditional: own appointments only |
| Confirm a pending appointment | Allowed | Allowed | Denied | Denied |
| Cancel an appointment | Allowed | Allowed, at any time | Denied | Conditional: own appointment and at least 6 hours before its start |
| Record patient arrival | Allowed | Allowed | Denied | Denied |
| Record patient absence / no-show | Allowed | Allowed | Denied | Denied |
| Complete an appointment | Denied (only the assigned doctor; the policy blocks everyone else) | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| Create a medical record | Denied | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| View a medical record | Denied | Denied | Conditional: only the doctor assigned to the appointment | Conditional: own record and only after the appointment is completed |
| Update a medical record | Denied | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| View treatment details in an appointment response | Denied | Denied | Conditional: own appointment | Conditional: own completed appointment only |
| View a patient's restriction status | Allowed | Allowed, for booking operations | Denied | Only through the error message of a refused booking |
| Book for a restricted patient | Allowed | Allowed | Denied | Denied |
| Remove a patient's booking restriction | Allowed | Denied | Denied | Denied |
| View roles | Allowed | Denied | Denied | Denied |
| View available permissions | Allowed | Denied | Denied | Denied |
| Create a role | Allowed | Denied | Denied | Denied |
| Update a role | Allowed, except protected primary manager account/role safeguards | Denied | Denied | Denied |
| Delete a role | Allowed, subject to protected-role safeguards and assignment checks | Denied | Denied | Denied |
| Add permissions to a role | Allowed | Denied | Denied | Denied |
| Remove permissions from a role | Allowed | Denied | Denied | Denied |
| Assign a role to a user | Allowed | Denied | Denied | Denied |
| Manage the protected primary manager account | Denied for deletion or modification as specified in the brief | Denied | Denied | Denied |


### 2.1 Permission Keys

Every route is protected by one of these permissions (not by a role name). Ownership (own appointment, own schedule, assigned doctor) is checked again by `AppointmentPolicy`. The permissions are created by `PermissionSeeder` and given to the roles by one seeder per role.

- Profile: `profile.view`
- Specialties: `specialties.view`, `specialties.manage`
- Doctors: `doctors.view`, `doctors.manage`, `doctors.manage-specialties`, `doctors.manage-schedule`
- Slots: `slots.view`
- Appointments: `appointments.create-own`, `appointments.create-any`, `appointments.view-own`, `appointments.view-any`, `appointments.view-doctor-schedule`, `appointments.confirm`, `appointments.cancel-own`, `appointments.cancel-any`, `appointments.mark-arrived`, `appointments.mark-no-show`, `appointments.complete`
- Medical records: `medical-records.view-own`, `medical-records.manage-assigned`
- Patients: `patients.view`, `patients.register`, `patients.remove-restriction`
- Roles and permissions: `roles.view`, `roles.manage`, `permissions.view`, `roles.assign`

---

## 3. Entities, Attributes, Relationships, and Data Structure

### 3.1 Proposed Entities

#### 3.1.1 Users

Stores accounts for patients, doctors, reception staff, and managers.

| Field | Description |
|---|---|
| `id` | Primary key |
| `name` | User's full name |
| `email` | Unique email address; required for every user (it is used to log in) |
| `phone` | Unique phone number; required for patients, optional for staff |
| `password` | Hashed password; never returned in API responses |
| `is_active` | Whether the account is active |
| `booking_restricted_until` | Nullable date/time until which patient self-booking is restricted |
| `restriction_reset_at` | Nullable date/time. The no-shows before this time are not counted again (set when a restriction starts or when the manager removes it) |
| `created_at`, `updated_at` | Timestamps |



#### 3.1.2 Doctor Profiles

Stores information that applies only to doctors.

| Field | Description |
|---|---|
| `id` | Primary key |
| `user_id` | Foreign key to `users.id`; unique |
| `appointment_duration_minutes` | Fixed duration of this doctor's appointments |
| `created_at`, `updated_at` | Timestamps |


#### 3.1.3 Specialties

Stores the clinic's dental specialties.

| Field | Description |
|---|---|
| `id` | Primary key |
| `name` | Specialty name, e.g. orthodontics, oral surgery, implants |
| `description` | Optional description |
| `created_at`, `updated_at` | Timestamps |

#### 3.1.4 Doctor–Specialty Pivot

Connects doctors to their specialties.

| Field | Description |
|---|---|
| `doctor_profile_id` | Foreign key to `doctor_profiles.id` |
| `specialty_id` | Foreign key to `specialties.id` |
| `created_at`, `updated_at` | Optional pivot timestamps |


#### 3.1.5 Doctor Working Hours

Stores a doctor's recurring weekly working schedule.

| Field | Description |
|---|---|
| `id` | Primary key |
| `doctor_profile_id` | Foreign key to `doctor_profiles.id` |
| `day_of_week` | 0 to 6, 0 = Sunday (same as Carbon's `dayOfWeek`) |
| `start_time` | Start of the working period |
| `end_time` | End of the working period |
| `created_at`, `updated_at` | Timestamps |

A unique index on (`doctor_profile_id`, `day_of_week`, `start_time`) stops duplicate periods. A day can have more than one period (for example a break). **Why a table and not a JSON column:** every period is one row, so it is easy to query by weekday when the available slots are generated.


#### 3.1.6 Appointments

Stores each booking and its lifecycle.

| Field | Description |
|---|---|
| `id` | Primary key |
| `patient_id` | Foreign key to `users.id` for the patient |
| `doctor_profile_id` | Foreign key to `doctor_profiles.id` |
| `specialty_id` | Foreign key to `specialties.id` |
| `start_at` | Appointment start date/time |
| `end_at` | Appointment end date/time, calculated from the doctor's duration |
| `status` | Appointment status |
| `created_by` | Foreign key to `users.id`; identifies the patient, receptionist, or manager who created it |
| `cancelled_at` | Nullable cancellation timestamp |
| `cancelled_by` | Nullable foreign key to `users.id` |
| `created_at`, `updated_at` | Timestamps |

#### 3.1.7 Medical Records

Stores the clinical information created for an appointment.

| Field | Description |
|---|---|
| `id` | Primary key |
| `appointment_id` | Unique foreign key to `appointments.id` |
| `diagnosis` | Diagnosis |
| `prescription` | Prescription / prescribed medication instructions |
| `procedures` | Procedures performed |
| `notes` | Optional clinical notes (private, the patient does not see them) |
| `created_at`, `updated_at` | Timestamps |

**Why a separate entity:** the record is sensitive, it is written by another person (the doctor) at another time, and it needs its own protection. If it was inside `appointments`, every appointment list for reception would carry clinical data. The doctor of the record is read from the appointment, so `doctor_profile_id` is not repeated here.


#### 3.1.8 Roles and Permissions

Use the role/permission package's standard data structure rather than inventing a fixed role column as the authorization mechanism.

Typical package tables include:
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`
- `role_has_permissions`

Authentication uses JWT (`tymon/jwt-auth`) with a guard called `api`. The roles and permissions are created for the same guard.


### 3.2 Relationships and Cardinality

| Relationship | Type | Explanation |
|---|---|---|
| User → Doctor Profile | One-to-one (optional) | A doctor profile belongs to one user; a user has a doctor profile only when acting as a doctor. |
| Doctor Profile ↔ Specialty | Many-to-many | A doctor may have multiple specialties, and each specialty may be assigned to multiple doctors. |
| Doctor Profile → Doctor Working Hours | One-to-many | A doctor has one or more recurring weekly working-hour entries. |
| Patient (User) → Appointments | One-to-many | A patient may book many appointments; each appointment belongs to one patient. |
| Doctor Profile → Appointments | One-to-many | A doctor has many appointments; each appointment is assigned to one doctor. |
| Specialty → Appointments | One-to-many | Each appointment is booked under one specialty; a specialty may appear in many appointments. |
| Appointment → Medical Record | One-to-one (optional) | An appointment may have one medical record, usually created after the consultation. |
| User → Appointments (created_by) | One-to-many | A user may create multiple appointments on behalf of patients, for audit purposes. |
| User ↔ Role | Many-to-many | Users may have one or more roles through the authorization package. |
| Role ↔ Permission | Many-to-many | Each role may contain many permissions, and a permission may belong to multiple roles. |

### 3.3 Entity Relationship Diagram

```mermaid
erDiagram
    USERS ||--o| DOCTOR_PROFILES : "has"
    DOCTOR_PROFILES ||--o{ DOCTOR_WORKING_HOURS : "has"
    DOCTOR_PROFILES ||--o{ DOCTOR_SPECIALTY : "assigned"
    SPECIALTIES ||--o{ DOCTOR_SPECIALTY : "includes"
    USERS ||--o{ APPOINTMENTS : "patient"
    DOCTOR_PROFILES ||--o{ APPOINTMENTS : "doctor"
    SPECIALTIES ||--o{ APPOINTMENTS : "specialty"
    USERS ||--o{ APPOINTMENTS : "created_by"
    APPOINTMENTS ||--o| MEDICAL_RECORDS : "has"
```

**Authorization package relationships (logical):**

```mermaid
erDiagram
    USERS }o--o{ ROLES : "model_has_roles"
    ROLES }o--o{ PERMISSIONS : "role_has_permissions"
    USERS }o--o{ PERMISSIONS : "model_has_permissions"
```

---

## 4. Critical Business Rules

The API must enforce these rules regardless of what the client application displays or sends.

### 4.1 Rules, Validation Timing, and Error Responses

The response messages below are suggested consistent API messages. Exact wording may be adjusted, but the status codes and meaning should remain consistent.

| # | Business rule | When it is checked | Suggested HTTP status | Suggested error message |
|---|---|---|---|---|
| 1 | A patient may view only their own profile, appointments, and medical records. | On every patient-specific read or write request. | `403 Forbidden` | `You are not allowed to access this resource.` |
| 2 | A doctor may view only their own appointment schedule. | Before returning a doctor's schedule or appointment list. | `403 Forbidden` | `You are not allowed to view this doctor's schedule.` |
| 3 | Only the doctor assigned to an appointment may create or update its medical record. | Before creating or updating a medical record. | `403 Forbidden` | `Only the assigned doctor can manage this medical record.` |
| 4 | Reception staff must not read or update diagnosis, prescription, procedures, or clinical notes. | On every medical-record endpoint and when serializing appointment responses for reception. | `403 Forbidden` for direct access; omit fields from reception responses | `You are not allowed to access medical records.` |
| 5 | A patient cannot book an appointment in the past. | During appointment creation, using server-side time. | `422 Unprocessable Content` | `Appointments cannot be booked in the past.` |
| 6 | A patient cannot have two overlapping appointments at the same time. | During booking, inside the transaction and before insertion. | `409 Conflict` | `The patient already has an appointment at this time.` |
| 7 | A doctor cannot have overlapping appointments. | During booking, inside the transaction and before insertion. | `409 Conflict` | `This appointment slot is no longer available.` |
| 8 | An appointment must fit entirely inside the doctor's working interval for that weekday. | When generating available slots and again during booking. | `422 Unprocessable Content` | `The selected time is outside the doctor's working hours.` |
| 9 | The user sends only `start_at`. The end time is calculated from the doctor's duration, and `start_at` must be one of the doctor's slots (for example 10:00, 10:30 for a 30-minute doctor who starts at 10:00). | When generating slots and during booking. | `422 Unprocessable Content` | `The selected time is outside the doctor's working hours.` |
| 10 | The selected doctor must be assigned to the selected specialty. | During available-slot lookup and appointment creation. | `422 Unprocessable Content` | `The selected doctor does not provide this specialty.` |
| 11 | A patient may cancel through the application only at least six hours before the appointment. | At cancellation time, comparing current server time with `start_at`. | `422 Unprocessable Content` | `Appointments can only be cancelled at least 6 hours before their start time.` |
| 12 | Reception staff may cancel an appointment at any time. | At cancellation time; the six-hour patient restriction does not apply to reception staff. | N/A when permitted | N/A |
| 13 | A restricted patient cannot book independently through the application for 14 days. | During patient self-booking; compare current time with `booking_restricted_until`. | `403 Forbidden` | `Your online booking is restricted until {date}. Please contact the clinic.` |
| 14 | Reception staff or the manager may book an appointment on behalf of a restricted patient. | During staff-created booking. | N/A when permitted | N/A |
| 15 | A patient is restricted after two no-shows within a rolling 60-day period. | When a no-show is recorded; count qualifying no-shows in the preceding 60 days. | N/A for the attendance action; restriction is applied automatically | `The patient has been restricted from online booking for 14 days.` |
| 16 | A manager may remove a patient's booking restriction at any time. | Before clearing `booking_restricted_until`. | N/A when permitted | N/A |
| 17 | Appointment state changes must follow the defined transition flow. | On every status-changing request. | `422 Unprocessable Content` | `This appointment status transition is not allowed.` |
| 18 | Only authenticated users may access protected API endpoints. | Authentication middleware, before controller execution. | `401 Unauthorized` | `Unauthenticated.` |
| 19 | Every protected operation requires its assigned permission. | Permission middleware, before the operation. | `403 Forbidden` | `You are not allowed to access this resource.` |
| 20 | The protected manager role cannot be modified or deleted, and the last user who has the manager role cannot lose it. | Before the role update, deletion, or assignment. | `403 Forbidden` | `The primary manager account or role is protected.` |
| 21 | A doctor cannot be assigned a medical record for an appointment belonging to another doctor. | Before record creation, retrieval, or update. | `403 Forbidden` | `Only the assigned doctor can access this medical record.` |
| 22 | Appointment creation must be atomic; two concurrent requests must not reserve overlapping time for one doctor. | Inside a transaction: the doctor row and then the patient row are locked with `lockForUpdate()`, then the overlap is checked again before the insert. | `409 Conflict` for the request that loses the race | `This appointment slot is no longer available.` |
| 23 | A patient may see treatment details only after the appointment is completed. | When serializing the patient's appointment or retrieving the medical record. | `403 Forbidden` for direct premature access, or omit the details from the appointment response | `Treatment details are available after the appointment is completed.` |
| 24 | A medical record can be created only while the appointment is `arrived`, and an appointment can be completed only if it has a medical record. | On record creation and on the complete action. | `422 Unprocessable Content` | `A medical record can only be created while the patient has arrived.` / `A medical record is required before completing the appointment.` |
| 25 | The doctor and the patient of a booking must be active, and the patient must have the patient role. | During booking. | `422 Unprocessable Content` | `The selected doctor is not available.` / `The selected patient is not available.` |
| 26 | The four base roles cannot be deleted or renamed, and a role assigned to users cannot be deleted. | Before role update or deletion. | `403 Forbidden` / `409 Conflict` | `Base roles cannot be deleted.` / `The role is assigned to users and cannot be deleted.` |
| 27 | A change in a doctor's schedule, duration or specialties must not break upcoming appointments. | Before saving the change. The conflicting appointments are returned in `errors`. | `409 Conflict` | `The new schedule conflicts with existing upcoming appointments.` |
| 28 | A doctor, a specialty or a patient that has appointments cannot be deleted. A doctor with upcoming appointments cannot be disabled. | Before deletion or disabling. | `409 Conflict` | `A doctor with appointment history cannot be deleted. Disable the account instead.` |

### 4.2 Consistent JSON Response Structure

All success and error responses must use one predictable JSON envelope. The exact property names can be agreed during implementation; the following is a proposed contract.

**Success response**

```json
{
  "success": true,
  "message": "Appointment created successfully.",
  "data": {
    "id": 101,
    "status": "confirmed"
  },
  "errors": null
}
```

**Validation error**

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "data": null,
  "errors": {
    "start_at": [
      "Appointments cannot be booked in the past."
    ]
  }
}
```

**Authorization error**

```json
{
  "success": false,
  "message": "You do not have permission to perform this action.",
  "data": null,
  "errors": null
}
```

**Conflict error**

```json
{
  "success": false,
  "message": "This appointment slot is no longer available.",
  "data": null,
  "errors": null
}
```

Recommended HTTP status mapping:

| HTTP status | Meaning |
|---|---|
| `200 OK` | Successful read or update |
| `201 Created` | Resource created |
| `204 No Content` | Use only if the agreed response contract permits an empty response; otherwise return the standard JSON envelope |
| `401 Unauthorized` | Missing or invalid authentication token |
| `403 Forbidden` | Authenticated user lacks permission or ownership |
| `404 Not Found` | Requested resource does not exist |
| `409 Conflict` | Concurrent booking or resource-state conflict |
| `422 Unprocessable Content` | Validation or business-rule failure |
| `500 Internal Server Error` | Unexpected server error, returned through the same JSON envelope without exposing sensitive details |

**Unauthenticated error (401)**

```json
{
  "success": false,
  "message": "Unauthenticated.",
  "data": null,
  "errors": null
}
```

**Not found error (404)**

```json
{
  "success": false,
  "message": "The requested resource was not found.",
  "data": null,
  "errors": null
}
```

The list endpoints return the items in `data` and add a `meta` key with `current_page`, `per_page`, `total` and `last_page`.

---

## 5. Appointment Statuses and Transition Flow

### 5.1 Defined Statuses

The client brief names six appointment states:

| Status | Meaning |
|---|---|
| `pending` | Appointment has been created but is awaiting confirmation, if the clinic adopts a confirmation step. |
| `confirmed` | Appointment is confirmed and reserves the doctor's time. |
| `arrived` | The patient has arrived at the clinic. |
| `completed` | The consultation has been completed by the assigned doctor. |
| `cancelled` | The appointment has been cancelled. |
| `no_show` | The patient did not attend the appointment. |

### 5.2 Proposed Transition Rules

The brief lists the statuses but does not fully define the transition workflow or identify who confirms a pending appointment. The following is a proposed workflow that uses all six states and must be confirmed by the client.

| Current status | Next status | Who may perform it | Conditions |
|---|---|---|---|
| `pending` | `confirmed` | Manager or receptionist | The appointment details are valid and the slot remains available. |
| `pending` | `cancelled` | Manager, receptionist, or patient | Patient cancellation must satisfy the six-hour rule. |
| `confirmed` | `arrived` | Receptionist or manager | Patient has physically arrived. |
| `confirmed` | `cancelled` | Manager or receptionist or patient| Reception/manager may cancel at any time. Patient may cancel only at least six hours before start. |
| `confirmed` | `no_show` | Receptionist or manager | The appointment end time has passed and the patient did not attend. |
| `arrived` | `completed` | Assigned doctor | Doctor has completed the consultation and records the clinical details. |


**Initial status:** a booking made by the patient starts as `pending`. A booking made by the receptionist or the manager starts directly as `confirmed`.

**Terminal states:** `completed`, `cancelled`, and `no_show` are terminal in the normal workflow.

### 5.3 Status Flow Diagram

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Confirmed: Manager / Receptionist
    Pending --> Cancelled: Patient (6-hour rule) / Receptionist / Manager
    Confirmed --> Arrived: Receptionist / Manager
    Confirmed --> Cancelled: Patient (6-hour rule) / Receptionist / Manager
    Confirmed --> NoShow: Receptionist / Manager after appointment end time
    Arrived --> Completed: Assigned doctor
    Completed --> [*]
    Cancelled --> [*]
    NoShow --> [*]
```

**Important implementation note:** Cancelled and no-show appointments should no longer reserve the doctor's slot. Confirmed and arrived appointments should reserve it. Whether pending appointments reserve a slot depends on the confirmation workflow; the proposed approach is to reserve the slot while pending to prevent another patient from taking it.

---

## 6. Questions for the Client and Assumptions Used

The following questions address requirements that are missing or can be interpreted in more than one way. Each question is followed by the provisional assumption used in this analysis so implementation can proceed without silently treating an unknown as a confirmed requirement.

| # | Question to the client | Provisional assumption used in this analysis |
|---|---|---|
| 1 | When a patient books through the application, is the appointment confirmed immediately, or does it remain pending until reception confirms it? | A patient-created booking is initially `pending`; reception or the manager confirms it. Staff-created bookings may be confirmed directly. |
| 2 | What should happen if the manager changes a doctor's working hours while future appointments already exist outside the new schedule? | Do not silently cancel or move existing appointments. Reject the schedule change if it conflicts with existing future appointments, and return the conflicting appointments so management can resolve them first. |
| 3 | Can a patient book more than one future appointment, provided the appointments do not overlap? | Yes. The stated restriction is against overlapping appointments, not against having multiple future bookings. |
| 4 | Who is allowed to mark a patient as a no-show, and after what time may this be done? | Reception staff may mark a confirmed appointment as `no_show` after its scheduled end time if the patient did not attend. The manager can do it too. |
| 5 | Does the manager have permission to read medical records, even though only the assigned doctor may modify them? | No medical-record read or write access is granted to the manager by default in this analysis. The explicit rule protects clinical records, and manager read access is not clearly stated. Confirm whether the manager needs read-only access for administrative or legal purposes. |
| 6 | When a patient is restricted after two no-shows, does a further no-show extend the restriction, restart it, or have no additional effect? | Absences are recorded as usual, and the restriction period is reset from the date of the absence (a new 14-day period), with no accumulation or escalation. When a restriction starts, or when the manager removes it, `restriction_reset_at` is set to now, so the old no-shows are not counted again. |
| 7 | Can a doctor modify a medical record after the appointment has been completed, and should every revision be preserved? | The assigned doctor may update the record for their own appointment at any time. Old versions are not stored (no revision history). |
| 8 | Can one appointment cover more than one specialty or more than one doctor? | No. Each appointment is assigned to one doctor and one specialty. The doctor must be linked to that specialty. |
| 9 | Should a patient be able to see a medical record as soon as the appointment is marked completed, or only after the doctor saves/finalizes it? | The patient may see their treatment details after the appointment is completed and the record exists. If the record is not yet saved, no clinical details are returned. |
| 10 | What should happen if the doctor becomes inactive or is removed while future appointments exist? | Do not hard-delete a doctor with appointment history. Prevent deletion/deactivation that would leave future appointments unmanaged; the manager must cancel or reassign them first. |
| 11 | When reception registers a new patient, who chooses the password? | Reception types a password when it registers the patient (the same way the manager creates a doctor). |
| 12 | How far in advance can a patient book? | There is no maximum. The only limit is that the date cannot be in the past. |

---

## 7. Revision Log (changes made while writing the code)

1. Removed `appointments.cancellation_reason`. The brief never uses it and no rule depends on it. `cancelled_at` and `cancelled_by` are kept.
2. Removed `medical_records.doctor_profile_id`. The doctor is already in the appointment, so keeping it twice could give two different answers.
3. Added `users.restriction_reset_at`, so a restriction that already happened (or was removed by the manager) does not count the same no-shows again.
4. The matrix cells that said "pending clarification" or "denied by default" now have a final answer, and the permission keys list was added (section 2.1).
5. New rule 9: the user sends only `start_at`; the end time comes from the doctor's duration and the start must be a real slot (10:10 is refused for a 30-minute doctor who starts at 10:00).
6. The two codes that said "403 or 422" (rules 13 and 20) are now `403`.
7. Locking: the booking locks the doctor row and then the patient row inside one transaction (rule 22).
8. New rules 24 to 28, found while coding: medical record timing, active doctor/patient, protected base roles, schedule changes with upcoming appointments, and deletion of used records.
9. Appointments have an initial status (patient: `pending`, staff: `confirmed`), and the manager was added to the status transitions.
10. A disabled user could still use an old token, so a small middleware (`EnsureUserIsActive`) checks `is_active` on every protected route.
11. The list endpoints return a `meta` key for pagination, and a 401/404 example was added to the response section.
12. Questions 4, 7 and 10 were completed, and questions 11 and 12 were added.

