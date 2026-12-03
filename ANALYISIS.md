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
| Manage doctor accounts / doctor profiles | Allowed | Denied | View own profile only | Denied |
| Link a doctor to specialties / remove a specialty link | Allowed | Denied | Denied | Denied |
| Create or update a doctor's weekly working schedule | Allowed | Denied | Denied, unless separately authorized by the manager | Denied |
| Set a doctor's fixed appointment duration | Allowed | Denied | Denied, unless separately authorized by the manager | Denied |
| View doctors | Allowed | Allowed | View own profile / relevant doctor information | Allowed |
| Filter doctors by specialty | Allowed | Allowed | Allowed | Allowed |
| View available appointment slots | Allowed | Allowed | View own schedule | Allowed |
| Create an appointment for oneself | Allowed only if the manager is also registered as a patient; otherwise not applicable | Denied as a patient action | Denied as a patient action | Conditional: only for self, if not restricted, and if all booking rules pass |
| Create an appointment for any patient | Allowed | Allowed | Denied | Denied |
| View all clinic appointments | Allowed | Allowed, excluding medical-record information | Denied | Denied |
| View appointments belonging to a specific patient | Allowed | Allowed, for reception operations | Conditional: only appointments assigned to the authenticated doctor | Conditional: own appointments only |
| View the doctor's appointment schedule | Allowed | Allowed, for reception operations | Conditional: own schedule only | Denied |
| View own upcoming and previous appointments | Allowed, if applicable | Allowed, if applicable | Allowed, for own doctor schedule | Allowed, own appointments only |
| Filter appointments by status / date | Allowed | Allowed | Conditional: within own schedule | Conditional: own appointments only |
| Confirm a pending appointment | Allowed | Allowed | Denied by default; subject to the confirmation workflow approved by the client | Denied |
| Cancel an appointment | Allowed | Allowed, at any time | Denied by default | Conditional: own appointment and at least 6 hours before its start |
| Record patient arrival | Allowed | Allowed | Denied by default | Denied |
| Record patient absence / no-show | Allowed | Allowed | Denied by default | Denied |
| Complete an appointment | Allowed only if explicitly granted; medical completion should be performed by its doctor | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| Create a medical record | Denied by default pending clarification | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| View a medical record | Denied by default pending clarification | Denied | Conditional: only the doctor assigned to the appointment | Conditional: own record and only after the appointment is completed |
| Update a medical record | Denied | Denied | Conditional: only the doctor assigned to the appointment | Denied |
| View treatment details in an appointment response | Denied by default pending clarification | Denied | Conditional: own appointment | Conditional: own completed appointment only |
| View a patient's no-show count / restriction status | Allowed | Allowed, for booking operations | Denied by default | Own restriction status only, if exposed |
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


---

## 3. Entities, Attributes, Relationships, and Data Structure

### 3.1 Proposed Entities

#### 3.1.1 Users

Stores accounts for patients, doctors, reception staff, and managers.

| Field | Description |
|---|---|
| `id` | Primary key |
| `name` | User's full name |
| `email` | Unique email address; nullable only if the final registration rules permit phone-only accounts |
| `phone` | Unique phone number used for patient registration/contact |
| `password` | Hashed password; never returned in API responses |
| `is_active` | Whether the account is active |
| `booking_restricted_until` | Nullable date/time until which patient self-booking is restricted |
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
| `day_of_week` | Day of the week (use a documented convention, e.g. 0–6) |
| `start_time` | Start of the working period |
| `end_time` | End of the working period |
| `created_at`, `updated_at` | Timestamps |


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
| `cancellation_reason` | Optional reason, if required |
| `created_at`, `updated_at` | Timestamps |

#### 3.1.7 Medical Records

Stores the clinical information created for an appointment.

| Field | Description |
|---|---|
| `id` | Primary key |
| `appointment_id` | Unique foreign key to `appointments.id` |
| `doctor_profile_id` | Foreign key to `doctor_profiles.id`, identifying the responsible doctor |
| `diagnosis` | Diagnosis |
| `prescription` | Prescription / prescribed medication instructions |
| `procedures` | Procedures performed |
| `notes` | Optional clinical notes |
| `created_at`, `updated_at` | Timestamps |


#### 3.1.8 Roles and Permissions

Use the role/permission package's standard data structure rather than inventing a fixed role column as the authorization mechanism.

Typical package tables include:
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`
- `role_has_permissions`

**Notes**
- Seed all permissions required by the system.
- Seed the four initial roles: manager, receptionist, doctor, and patient.
- Assign permissions to these roles through seeders.
- The manager may create additional roles and assign or remove permissions dynamically.
- Protect the primary manager account/role from deletion or modification as required by the brief.
- Route protection must use permissions. Policies must enforce resource ownership and contextual restrictions.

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
| 1 | A patient may view only their own profile, appointments, and medical records. | On every patient-specific read or write request. | `403 Forbidden` (or `404` when intentionally concealing resource existence) | `You are not allowed to access this resource.` |
| 2 | A doctor may view only their own appointment schedule. | Before returning a doctor's schedule or appointment list. | `403 Forbidden` | `You are not allowed to view this doctor's schedule.` |
| 3 | Only the doctor assigned to an appointment may create or update its medical record. | Before creating or updating a medical record. | `403 Forbidden` | `Only the assigned doctor can manage this medical record.` |
| 4 | Reception staff must not read or update diagnosis, prescription, procedures, or clinical notes. | On every medical-record endpoint and when serializing appointment responses for reception. | `403 Forbidden` for direct access; omit fields from reception responses | `You are not allowed to access medical records.` |
| 5 | A patient cannot book an appointment in the past. | During appointment creation, using server-side time. | `422 Unprocessable Content` | `Appointments cannot be booked in the past.` |
| 6 | A patient cannot have two overlapping appointments at the same time. | During booking, inside the transaction and before insertion. | `409 Conflict` | `The patient already has an appointment at this time.` |
| 7 | A doctor cannot have overlapping appointments. | During booking, inside the transaction and before insertion. | `409 Conflict` | `This appointment slot is no longer available.` |
| 8 | An appointment must fit entirely inside the doctor's working interval for that weekday. | When generating available slots and again during booking. | `422 Unprocessable Content` | `The selected time is outside the doctor's working hours.` |
| 9 | Appointment duration must equal the selected doctor's configured duration. | When generating slots and validating the booking request. | `422 Unprocessable Content` | `The selected appointment duration is invalid.` |
| 10 | The selected doctor must be assigned to the selected specialty. | During available-slot lookup and appointment creation. | `422 Unprocessable Content` | `The selected doctor does not provide this specialty.` |
| 11 | A patient may cancel through the application only at least six hours before the appointment. | At cancellation time, comparing current server time with `start_at`. | `422 Unprocessable Content` | `Appointments can only be cancelled at least 6 hours before their start time.` |
| 12 | Reception staff may cancel an appointment at any time. | At cancellation time; the six-hour patient restriction does not apply to reception staff. | N/A when permitted | N/A |
| 13 | A restricted patient cannot book independently through the application for 14 days. | During patient self-booking; compare current time with `booking_restricted_until`. | `403 Forbidden` or `422 Unprocessable Content` (choose one convention consistently) | `Your online booking is restricted until {date}. Please contact the clinic.` |
| 14 | Reception staff or the manager may book an appointment on behalf of a restricted patient. | During staff-created booking. | N/A when permitted | N/A |
| 15 | A patient is restricted after two no-shows within a rolling 60-day period. | When a no-show is recorded; count qualifying no-shows in the preceding 60 days. | N/A for the attendance action; restriction is applied automatically | `The patient has been restricted from online booking for 14 days.` |
| 16 | A manager may remove a patient's booking restriction at any time. | Before clearing `booking_restricted_until`. | N/A when permitted | N/A |
| 17 | Appointment state changes must follow the defined transition flow. | On every status-changing request. | `422 Unprocessable Content` | `This appointment status transition is not allowed.` |
| 18 | Only authenticated users may access protected API endpoints. | Authentication middleware, before controller execution. | `401 Unauthorized` | `Unauthenticated.` |
| 19 | Every protected operation requires its assigned permission. | Permission middleware, before the operation. | `403 Forbidden` | `You do not have permission to perform this action.` |
| 20 | A role or permission management operation must not delete or modify the protected primary manager account/role. | Before the role/account update or deletion. | `403 Forbidden` or `422 Unprocessable Content` | `The primary manager account or role is protected.` |
| 21 | A doctor cannot be assigned a medical record for an appointment belonging to another doctor. | Before record creation, retrieval, or update. | `403 Forbidden` | `Only the assigned doctor can access this medical record.` |
| 22 | Appointment creation must be atomic; two concurrent requests must not reserve overlapping time for one doctor. | Within the database transaction, with locking and a final conflict check. | `409 Conflict` for the request that loses the race | `This appointment slot is no longer available.` |
| 23 | A patient may see treatment details only after the appointment is completed. | When serializing the patient's appointment or retrieving the medical record. | `403 Forbidden` for direct premature access, or omit the details from the appointment response | `Treatment details are available after the appointment is completed.` |

### 4.5 Consistent JSON Response Structure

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
| `confirmed` | `arrived` | Receptionist (manager may also be authorized) | Patient has physically arrived. |
| `confirmed` | `cancelled` | Manager or receptionist or patient| Reception/manager may cancel at any time. Patient may cancel only at least six hours before start. |
| `confirmed` | `no_show` | Receptionist (manager may also be authorized) | The appointment time has passed and the patient did not attend. |
| `arrived` | `completed` | Assigned doctor | Doctor has completed the consultation and records the clinical details. |


**Terminal states:** `completed`, `cancelled`, and `no_show` are terminal in the normal workflow.

### 5.3 Status Flow Diagram

```mermaid
stateDiagram-v2
    [*] --> Pending
    Pending --> Confirmed: Manager / Receptionist
    Pending --> Cancelled: Patient (6-hour rule) / Receptionist
    Confirmed --> Arrived: Receptionist
    Confirmed --> Cancelled: Patient (6-hour rule) / Receptionist
    Confirmed --> NoShow: Receptionist after appointment time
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
| 4 | Who is allowed to mark a patient as a no-show, and after what time may this be done? | Reception staff may mark a confirmed appointment as `no_show` after its scheduled end time if the patient did not attend. Manager access may also be granted |
| 5 | Does the manager have permission to read medical records, even though only the assigned doctor may modify them? | No medical-record read or write access is granted to the manager by default in this analysis. The explicit rule protects clinical records, and manager read access is not clearly stated. Confirm whether the manager needs read-only access for administrative or legal purposes. |
| 6 | When a patient is restricted after two no-shows, does a further no-show extend the restriction, restart it, or have no additional effect? | Absences are recorded as usual, and the restriction period is reset from the date of the absence (a new 14-day period), with no accumulation or escalation. |
| 7 | Can a doctor modify a medical record after the appointment has been completed, and should every revision be preserved? | The assigned doctor may update the record for their own appointment |
| 8 | Can one appointment cover more than one specialty or more than one doctor? | No. Each appointment is assigned to one doctor and one specialty. The doctor must be linked to that specialty. |
| 9 | Should a patient be able to see a medical record as soon as the appointment is marked completed, or only after the doctor saves/finalizes it? | The patient may see their treatment details after the appointment is completed and the record exists. If the record is not yet saved, no clinical details are returned. |
| 10 | What should happen if the doctor becomes inactive or is removed while future appointments exist? | Do not hard-delete a doctor with appointment history. Prevent deletion/deactivation that would leave future appointments unmanaged |

