<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AppointmentStatusController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorAppointmentController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\DoctorScheduleController;
use App\Http\Controllers\Api\DoctorSpecialtyController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\MyAppointmentController;
use App\Http\Controllers\Api\MyMedicalRecordController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\SlotController;
use App\Http\Controllers\Api\SpecialtyController;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Authentication 
Route::prefix('auth')->group(function () {
    // Public routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Routes that need a valid token of an active user
    Route::middleware(['auth:api', EnsureUserIsActive::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        // "can:" checks the permission itself, not the role name.
        Route::get('me', [AuthController::class, 'me'])->middleware('can:profile.view');
    });
});

//Protected routes: every route has its own permission
Route::middleware(['auth:api', EnsureUserIsActive::class])->group(function () {

    // Roles and permissions management
    Route::get('permissions', [PermissionController::class, 'index'])->middleware('can:permissions.view');

    Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles.view');
    Route::get('roles/{role}/permissions', [RolePermissionController::class, 'index'])->middleware('can:roles.view');
    Route::post('roles', [RoleController::class, 'store'])->middleware('can:roles.manage');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('can:roles.manage');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('can:roles.manage');
    Route::post('roles/{role}/permissions', [RolePermissionController::class, 'store'])->middleware('can:roles.manage');
    Route::delete('roles/{role}/permissions', [RolePermissionController::class, 'destroy'])->middleware('can:roles.manage');

    Route::put('users/{user}/role', [UserRoleController::class, 'update'])->middleware('can:roles.assign');

    // Specialties
    Route::get('specialties', [SpecialtyController::class, 'index'])->middleware('can:specialties.view');
    Route::post('specialties', [SpecialtyController::class, 'store'])->middleware('can:specialties.manage');
    Route::put('specialties/{specialty}', [SpecialtyController::class, 'update'])->middleware('can:specialties.manage');
    Route::delete('specialties/{specialty}', [SpecialtyController::class, 'destroy'])->middleware('can:specialties.manage');

    // Doctors
    Route::get('doctors', [DoctorController::class, 'index'])->middleware('can:doctors.view');
    Route::get('doctors/{doctor}', [DoctorController::class, 'show'])->middleware('can:doctors.view');
    Route::post('doctors', [DoctorController::class, 'store'])->middleware('can:doctors.manage');
    Route::put('doctors/{doctor}', [DoctorController::class, 'update'])->middleware('can:doctors.manage');
    Route::delete('doctors/{doctor}', [DoctorController::class, 'destroy'])->middleware('can:doctors.manage');
    Route::put('doctors/{doctor}/specialties', [DoctorSpecialtyController::class, 'update'])->middleware('can:doctors.manage-specialties');
    Route::put('doctors/{doctor}/schedule', [DoctorScheduleController::class, 'update'])->middleware('can:doctors.manage-schedule');

    // Patients
    Route::get('patients', [PatientController::class, 'index'])->middleware('can:patients.view');
    Route::delete('patients/{patient}/restriction', [PatientController::class, 'removeRestriction'])->middleware('can:patients.remove-restriction');

    // Register a new patient (reception)
    Route::post('patients', [PatientController::class, 'store'])->middleware('can:patients.register');

    // Available slots of a doctor
    Route::get('doctors/{doctor}/slots', [SlotController::class, 'index'])->middleware('can:slots.view');

    // The patient: his own appointments
    Route::get('my/appointments', [MyAppointmentController::class, 'index'])->middleware('can:appointments.view-own');
    Route::post('my/appointments', [MyAppointmentController::class, 'store'])->middleware('can:appointments.create-own');
    Route::post('my/appointments/{appointment}/cancel', [MyAppointmentController::class, 'cancel'])->middleware('can:appointments.cancel-own');
    Route::get('my/appointments/{appointment}/medical-record', [MyMedicalRecordController::class, 'show'])->middleware('can:medical-records.view-own');

    // Reception and manager: all appointments
    Route::get('appointments', [AppointmentController::class, 'index'])->middleware('can:appointments.view-any');
    Route::post('appointments', [AppointmentController::class, 'store'])->middleware('can:appointments.create-any');
    Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])->middleware('can:appointments.cancel-any');
    Route::post('appointments/{appointment}/confirm', [AppointmentStatusController::class, 'confirm'])->middleware('can:appointments.confirm');
    Route::post('appointments/{appointment}/arrive', [AppointmentStatusController::class, 'arrive'])->middleware('can:appointments.mark-arrived');
    Route::post('appointments/{appointment}/no-show', [AppointmentStatusController::class, 'noShow'])->middleware('can:appointments.mark-no-show');

    // The doctor: his schedule, the medical record and the completion of the appointment
    Route::get('doctor/appointments', [DoctorAppointmentController::class, 'index'])->middleware('can:appointments.view-doctor-schedule');
    Route::post('appointments/{appointment}/complete', [AppointmentStatusController::class, 'complete'])->middleware('can:appointments.complete');
    Route::get('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'show'])->middleware('can:medical-records.manage-assigned');
    Route::post('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'store'])->middleware('can:medical-records.manage-assigned');
    Route::put('appointments/{appointment}/medical-record', [MedicalRecordController::class, 'update'])->middleware('can:medical-records.manage-assigned');
});
