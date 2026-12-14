<?php

namespace App\Models;

use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * Nonaktifkan updated_at — tabel ini hanya memiliki created_at.
     *
     * @var string|null
     */
    const UPDATED_AT = null;

    protected $fillable = [
        'doctor_id',
        'patient_name',
        'insurance_type',
        'patient_id',
        'phone',
        'email',
        'date',
        'time_slot',
        'complaint',
        'diagnosis',
        'status',
        'queue_number',
        'cancellation_reason',
    ];

    /**
     * Dapatkan konversi tipe data (casts) untuk model ini.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'queue_number' => 'integer',
        ];
    }

    /**
     * Dapatkan data dokter yang terkait dengan appointment ini.
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Dapatkan rekam medis untuk appointment ini.
     */
    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    /**
     * Dapatkan tagihan (invoice) untuk appointment ini.
     */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Menandai appointment ini sebagai selesai (done) dan otomatis membuat tagihan jika belum ada.
     */
    public function markAsDone(): bool
    {
        $result = $this->update(['status' => 'done']);

        if (! $this->invoice()->exists()) {
            $this->loadMissing('doctor');

            Invoice::create([
                'invoice_number' => Invoice::generateInvoiceNumber(),
                'appointment_id' => $this->id,
                'cashier_id' => null,
                'subtotal' => $this->doctor->consultation_fee,
                'discount' => 0,
                'total_amount' => $this->doctor->consultation_fee,
                'payment_method' => 'cash',
                'payment_status' => 'unpaid',
            ]);
        }

        return $result;
    }

    /**
     * Scope: appointment hari ini.
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('date', today());
    }

    /**
     * Scope: filter berdasarkan status.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Menghasilkan nomor antrean berikutnya untuk dokter ini pada hari ini.
     * Menghitung semua appointment yang tidak dibatalkan untuk dokter pada tanggal yang sama, lalu ditambah 1.
     */
    public function generateQueueNumber(): int
    {
        // Pastikan format date aman dari instance Carbon yang sudah ada waktunya (misal: "2026-07-13 00:00:00")
        $dateString = \Illuminate\Support\Carbon::parse($this->date)->format('Y-m-d');

        // 1. Dapatkan nama hari dalam bahasa Indonesia untuk mencari jadwal dokter
        $dayName = ucfirst(\Illuminate\Support\Carbon::parse($dateString)->locale('id')->dayName);

        // 2. Ambil jadwal dokter yang aktif pada hari tersebut
        $schedule = DoctorSchedule::where('doctor_id', $this->doctor_id)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->first();

        // Fallback: Jika jadwal tidak ditemukan (seharusnya tidak terjadi), kembali ke logika awal
        if (! $schedule) {
            return self::where('doctor_id', $this->doctor_id)
                ->whereDate('date', $dateString)
                ->where('status', '!=', 'cancelled')
                ->count() + 1;
        }

        // 3. Hitung selisih waktu antara jam praktek dimulai dengan jam slot pasien
        $startTime = \Illuminate\Support\Carbon::parse($dateString . ' ' . $schedule->start_time);
        $appointmentTime = \Illuminate\Support\Carbon::parse($dateString . ' ' . $this->time_slot);

        $diffInMinutes = $startTime->diffInMinutes($appointmentTime, false);
        
        if ($diffInMinutes < 0) {
            return 1; // Fallback jika time_slot lebih awal dari start_time
        }

        // 4. Nomor antrian adalah (selisih menit dibagi durasi slot) ditambah 1
        // Contoh: Beda 60 menit dengan durasi 30 menit per slot -> (60 / 30) + 1 = 3
        return (int) floor($diffInMinutes / $schedule->slot_duration_minutes) + 1;
    }
}
