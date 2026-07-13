<?php

namespace App\Livewire\Appointment;

use App\Models\Appointment;
use App\Models\Doctor;
use Livewire\Attributes\On;
use Livewire\Component;

class AppointmentIndex extends Component
{
    public string $search = '';

    public string $filterDoctor = '';

    public string $filterStatus = '';

    public bool $showForm = false;

    /** @var int|null ID yang sedang dibatalkan — memicu input alasan pembatalan inline */
    public ?int $cancellingId = null;

    public string $cancellationReason = '';

    /**
     * Membuka modal "Tambah Appointment".
     */
    public function openCreate(): void
    {
        $this->showForm = true;
    }

    /**
     * Menutup modal form.
     */
    public function closeForm(): void
    {
        $this->showForm = false;
    }

    /**
     * Menangani event appointment-saved dari AppointmentForm.
     */
    #[On('appointment-saved')]
    public function onAppointmentSaved(): void
    {
        $this->closeForm();
    }

    /**
     * Mengubah status appointment dari waiting → in_progress.
     */
    public function startExamination(int $appointmentId): void
    {
        $this->authorizeAccess();
        $this->authorizeAppointmentAccess($appointmentId);

        Appointment::whereIn('status', ['waiting'])
            ->findOrFail($appointmentId)
            ->update(['status' => 'in_progress']);
    }

    /**
     * Menampilkan input alasan pembatalan sebaris untuk appointment.
     */
    public function initCancel(int $appointmentId): void
    {
        $this->authorizeAppointmentAccess($appointmentId);
        $this->cancellingId = $appointmentId;
        $this->cancellationReason = '';
    }

    /**
     * Membatalkan proses pembatalan yang sedang berlangsung.
     */
    public function abortCancel(): void
    {
        $this->cancellingId = null;
        $this->cancellationReason = '';
    }

    /**
     * Mengonfirmasi pembatalan dengan alasan opsional.
     */
    public function confirmCancel(int $appointmentId): void
    {
        $this->authorizeAccess();
        $this->authorizeAppointmentAccess($appointmentId);

        Appointment::whereIn('status', ['waiting', 'in_progress'])
            ->findOrFail($appointmentId)
            ->update([
                'status' => 'cancelled',
                'cancellation_reason' => $this->cancellationReason ?: null,
            ]);

        $this->cancellingId = null;
        $this->cancellationReason = '';
    }

    /**
     * Merender komponen.
     */
    public function render()
    {
        $this->authorizeAccess();
        $user = auth()->user();

        $doctors = Doctor::active()->orderBy('name')->get();

        $appointments = Appointment::with('doctor')
            ->today()
            ->when($user->isDoctor(), function ($q) use ($user) {
                if ($user->doctor) {
                    $q->where('doctor_id', $user->doctor->id);
                } else {
                    $q->where('doctor_id', -1); // Fallback
                }
            })
            ->when($this->filterDoctor && !$user->isDoctor(), fn ($q) => $q->where('doctor_id', $this->filterDoctor))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search, function ($q) {
                $q->where(function ($inner) {
                    $inner->where('patient_name', 'like', '%'.$this->search.'%')
                        ->orWhere('patient_id', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('queue_number')
            ->get();

        return view('livewire.appointment.appointment-index', compact('appointments', 'doctors'))
            ->layout('layouts.app');
    }

    /**
     * Membatalkan permintaan dengan 403 jika pengguna tidak memiliki akses.
     */
    private function authorizeAccess(): void
    {
        if (! in_array(auth()->user()->role, ['admin', 'receptionist', 'doctor'])) {
            abort(403);
        }
    }

    /**
     * Memastikan jika user adalah dokter, ia hanya bisa memodifikasi appointment miliknya.
     */
    private function authorizeAppointmentAccess(int $appointmentId): void
    {
        $user = auth()->user();
        
        if ($user->isDoctor()) {
            $appointment = Appointment::findOrFail($appointmentId);
            if (!$user->doctor || $appointment->doctor_id !== $user->doctor->id) {
                abort(403, 'Akses ditolak: Ini bukan antrean pasien Anda.');
            }
        }
    }
}
