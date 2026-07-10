<?php

namespace App\Livewire\Medical;

use App\Models\Appointment;
use Livewire\Component;

class PatientHistory extends Component
{
    public string $patientId;

    /**
     * Menginisialisasi komponen.
     */
    public function mount(string $patientId): void
    {
        if (! in_array(auth()->user()->role, ['admin', 'doctor'])) {
            abort(403);
        }

        $this->patientId = $patientId;
    }

    /**
     * Merender komponen.
     */
    public function render()
    {
        if (! in_array(auth()->user()->role, ['admin', 'doctor'])) {
            abort(403);
        }

        $appointments = Appointment::with(['doctor', 'medicalRecord'])
            ->where('patient_id', $this->patientId)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        // Menggunakan appointment pertama yang cocok untuk nama tampilan pasien
        $patientName = $appointments->first()?->patient_name ?? $this->patientId;

        return view('livewire.medical.patient-history', compact('appointments', 'patientName'))
            ->layout('layouts.app');
    }
}
