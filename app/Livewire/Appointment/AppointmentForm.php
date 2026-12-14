<?php

namespace App\Livewire\Appointment;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Livewire\Component;

class AppointmentForm extends Component
{
    public string $doctor_id = '';

    public string $patient_name = '';

    public string $patient_id = '';

    public string $phone = '';

    public string $insurance_type = 'umum';

    public string $date = '';

    public string $time_slot = '';

    public string $complaint = '';

    /** @var array<string> Slot waktu yang tersedia untuk kombinasi dokter/tanggal yang dipilih */
    public array $availableSlots = [];

    public string $noScheduleMessage = '';

    /** @var array<int, array{id: int, name: string}> */
    public array $doctors = [];

    /**
     * Boot: memuat data dokter sekali saat inisialisasi.
     */
    public function mount(): void
    {
        $this->doctors = Doctor::active()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])
            ->toArray();

        $this->date = today()->toDateString();
    }

    /**
     * Bereaksi terhadap perubahan dokter atau tanggal dan memuat ulang slot waktu.
     */
    public function updated(string $field): void
    {
        if (in_array($field, ['doctor_id', 'date'])) {
            $this->time_slot = '';
            $this->loadAvailableSlots();
        }
    }

    /**
     * Memuat slot waktu yang tersedia untuk dokter yang dipilih pada tanggal yang dipilih.
     */
    public function loadAvailableSlots(): void
    {
        $this->availableSlots = [];
        $this->noScheduleMessage = '';

        if (! $this->doctor_id || ! $this->date) {
            return;
        }

        $date = Carbon::parse($this->date);

        // Memetakan hari-dalam-minggu Carbon (1=Senin…7=Minggu) ke nama hari dalam bahasa Indonesia
        $dayMap = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
        $dayName = $dayMap[$date->isoWeekday()];

        $schedule = DoctorSchedule::where('doctor_id', $this->doctor_id)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->first();

        if (! $schedule) {
            $this->noScheduleMessage = "Dokter tidak praktik pada hari {$dayName}.";

            return;
        }

        // Menghasilkan semua slot waktu dari start_time hingga end_time
        $allSlots = $this->generateSlots(
            $schedule->start_time,
            $schedule->end_time,
            $schedule->slot_duration_minutes
        );

        // Mengambil slot yang sudah terisi (tidak dibatalkan)
        $takenSlots = Appointment::where('doctor_id', $this->doctor_id)
            ->whereDate('date', $this->date)
            ->whereIn('status', ['waiting', 'in_progress', 'done'])
            ->pluck('time_slot')
            ->toArray();

        $this->availableSlots = array_values(array_diff($allSlots, $takenSlots));

        if (empty($this->availableSlots)) {
            $this->noScheduleMessage = 'Semua slot sudah penuh untuk hari ini.';
        }
    }

    /**
     * Menghasilkan slot waktu antara waktu mulai dan waktu selesai dengan interval yang diberikan.
     *
     * @return array<string>
     */
    private function generateSlots(string $startTime, string $endTime, int $intervalMinutes): array
    {
        $slots = [];
        $current = Carbon::createFromTimeString($startTime);
        $end = Carbon::createFromTimeString($endTime);

        // Slot terakhir harus dimulai sebelum end_time (slot pada end_time tidak memiliki durasi)
        while ($current->lt($end)) {
            $slots[] = $current->format('H:i');
            $current->addMinutes($intervalMinutes);
        }

        return $slots;
    }

    /**
     * Aturan validasi.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_name' => ['required', 'string', 'max:100'],
            'insurance_type' => ['required', 'string', 'in:umum,vip,vvip'],
            'patient_id' => ['nullable', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', 'string', 'in:'.implode(',', $this->availableSlots ?: ['__none__'])],
            'complaint' => ['nullable', 'string'],
        ];
    }

    /**
     * Pesan validasi kustom.
     *
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'time_slot.in' => 'Slot waktu yang dipilih tidak tersedia.',
            'date.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
        ];
    }

    /**
     * Menyimpan appointment (janji temu) baru.
     */
    public function save(): void
    {
        if (! in_array(auth()->user()->role, ['admin', 'receptionist', 'doctor'])) {
            abort(403);
        }

        // Memuat ulang slot tepat sebelum validasi agar aturan menggunakan data yang segar
        $this->loadAvailableSlots();

        $this->validate();

        $appointment = new Appointment([
            'doctor_id' => $this->doctor_id,
            'patient_name' => $this->patient_name,
            'insurance_type' => $this->insurance_type,
            'patient_id' => $this->patient_id ?: null,
            'phone' => $this->phone,
            'date' => $this->date,
            'time_slot' => $this->time_slot,
            'complaint' => $this->complaint ?: null,
            'status' => 'waiting',
        ]);

        $appointment->queue_number = $appointment->generateQueueNumber();
        $appointment->save();

        $this->dispatch('appointment-saved');

        $this->reset(['patient_name', 'insurance_type', 'patient_id', 'phone', 'time_slot', 'complaint']);
        $this->loadAvailableSlots();
    }

    /**
     * Merender komponen.
     */
    public function render()
    {
        return view('livewire.appointment.appointment-form');
    }
}
