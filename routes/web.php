<?php

use App\Livewire\Appointment\AppointmentIndex;
use App\Livewire\Dashboard;
use App\Livewire\Doctor\DoctorIndex;
use App\Livewire\Doctor\DoctorSchedule;
use App\Livewire\Medical\MedicalRecordForm;
use App\Livewire\Medical\PatientHistory;
use App\Livewire\Medical\PatientSearch;
use App\Livewire\POS\InvoiceIndex;
use App\Livewire\POS\InvoicePayment;
use App\Livewire\Report\ReportIndex;
use App\Livewire\User\UserIndex;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');

    Route::get('/doctors', DoctorIndex::class)->name('doctors.index');
    Route::get('/doctors/{id}/schedules', DoctorSchedule::class)->name('doctors.schedules');

    Route::get('/appointments', AppointmentIndex::class)->name('appointments.index');
    Route::get('/appointments/{appointmentId}/examine', MedicalRecordForm::class)->name('appointments.examine');

    Route::get('/patients/search', PatientSearch::class)->name('patients.search');
    Route::get('/patients/{patientId}/history', PatientHistory::class)->name('patients.history');

    Route::get('/pos', InvoiceIndex::class)->name('pos.index');
    Route::get('/pos/{invoiceId}/pay', InvoicePayment::class)->name('pos.pay');

    Route::get('/users', UserIndex::class)->name('users.index');

    Route::get('/reports', ReportIndex::class)->name('reports.index');
});

Route::get('/test-doctor-form-view', function () {
    return view('livewire.doctor.doctor-form');
});

require __DIR__.'/settings.php';
