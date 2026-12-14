<?php

namespace App\Models;

use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'specialization',
        'license_number',
        'phone',
        'consultation_fee',
        'photo',
        'bio',
        'years_experience',
        'doctor_category_id',
        'is_active',
    ];

    /**
     * Dapatkan konversi tipe data (casts) untuk model ini.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consultation_fee' => 'float',
            'is_active' => 'boolean',
            'years_experience' => 'integer',
        ];
    }

    /**
     * Dapatkan kategori dokter ini.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DoctorCategory::class, 'doctor_category_id');
    }

    /**
     * Dapatkan jadwal untuk dokter ini.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    /**
     * Dapatkan appointment (janji temu) untuk dokter ini.
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Scope query untuk hanya menyertakan dokter yang aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
