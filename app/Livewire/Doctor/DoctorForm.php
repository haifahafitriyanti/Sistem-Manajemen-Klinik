<?php

namespace App\Livewire\Doctor;

use App\Models\Doctor;
use App\Models\DoctorCategory;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class DoctorForm extends Component
{
    use WithFileUploads;

    public ?int $doctorId = null;

    public string $name = '';

    public string $specialization = '';

    public ?string $license_number = null;

    public ?string $phone = null;

    public float $consultation_fee = 0;

    public bool $is_active = true;

    /**
     * Menerima file baru yang dipilih oleh pengguna melalui wire:model.live.
     * Akan bernilai TemporaryUploadedFile saat file dipilih, dan null jika tidak.
     */
    public $newPhoto = null;

    /**
     * Menyimpan path string foto yang sudah ada dari database.
     * Hanya digunakan untuk pratinjau — tidak pernah ditimpa oleh unggahan file.
     */
    public ?string $existingPhotoPath = null;

    /**
     * Mendapatkan aturan validasi.
     */
    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'specialization' => 'required|string|max:100',
            'license_number' => 'nullable|string|max:50|unique:doctors,license_number,'.($this->doctorId ?? 'NULL').',id',
            'phone' => 'nullable|string|max:20',
            'consultation_fee' => 'required|numeric|min:0',
            'is_active' => 'required|boolean',
            'newPhoto' => 'nullable|image|max:2048',
        ];
    }

    /**
     * Menginisialisasi komponen.
     */
    public function mount(?int $doctorId = null): void
    {
        if ($doctorId) {
            $this->doctorId = $doctorId;
            $doctor = Doctor::findOrFail($doctorId);
            $this->name = $doctor->name;
            $this->specialization = $doctor->specialization;
            $this->license_number = $doctor->license_number;
            $this->phone = $doctor->phone;
            $this->consultation_fee = (float) $doctor->consultation_fee;
            $this->is_active = (bool) $doctor->is_active;
            $this->existingPhotoPath = $doctor->photo;
        }
    }

    /**
     * Menyimpan data dokter.
     */
    public function save(): void
    {
        $this->validate();

        $category = DoctorCategory::where('name', $this->specialization)->first();

        $data = [
            'name' => $this->name,
            'specialization' => $this->specialization,
            'doctor_category_id' => $category ? $category->id : null,
            'license_number' => $this->license_number,
            'phone' => $this->phone,
            'consultation_fee' => $this->consultation_fee,
            'is_active' => $this->is_active,
        ];

        $disk = config('filesystems.doctor_photo_disk', 'public');
        $oldPhotoPath = $this->existingPhotoPath;
        $uploadedNewPath = null;

        if ($this->newPhoto) {
            // File baru dipilih — simpan ke disk aktif (Supabase Storage di prod/lokal, public di test).
            $uploadedNewPath = $this->newPhoto->store('doctors', $disk);
            $data['photo'] = $uploadedNewPath;
        }
        // Jika $newPhoto adalah null, key 'photo' sengaja dihilangkan dari $data
        // agar path yang ada di database tetap dipertahankan (tidak berubah).

        try {
            if ($this->doctorId) {
                $doctor = Doctor::findOrFail($this->doctorId);
                $doctor->update($data);
            } else {
                Doctor::create($data);
            }
        } catch (\Throwable $e) {
            // Jika simpan DB gagal, bersihkan file baru yang sempat terunggah agar tidak orphan.
            if ($uploadedNewPath) {
                Storage::disk($disk)->delete($uploadedNewPath);
            }
            throw $e;
        }

        // Hapus foto lama HANYA setelah upload baru dan penyimpanan database berhasil.
        if ($uploadedNewPath && $oldPhotoPath && $oldPhotoPath !== $uploadedNewPath) {
            Storage::disk($disk)->delete($oldPhotoPath);
        }

        $this->dispatch('doctor-saved');
        $this->reset(['newPhoto']);
    }

    /**
     * Merender komponen.
     */
    public function render()
    {
        return view('livewire.doctor.doctor-form');
    }
}
