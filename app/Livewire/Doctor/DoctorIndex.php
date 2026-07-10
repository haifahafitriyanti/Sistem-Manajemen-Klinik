<?php

namespace App\Livewire\Doctor;

use App\Models\Doctor;
use Livewire\Attributes\On;
use Livewire\Component;

class DoctorIndex extends Component
{
    public string $search = '';

    public bool $showForm = false;

    public ?int $editingDoctorId = null;

    /**
     * Membuka modal form untuk membuat data dokter baru.
     */
    public function openCreate(): void
    {
        $this->editingDoctorId = null;
        $this->showForm = true;
    }

    /**
     * Membuka modal form untuk mengedit data dokter.
     */
    public function openEdit(int $doctorId): void
    {
        $this->editingDoctorId = $doctorId;
        $this->showForm = true;
    }

    /**
     * Menutup modal form.
     */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingDoctorId = null;
    }

    /**
     * Mengubah status aktif seorang dokter.
     */
    public function toggleActive(int $doctorId): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $doctor = Doctor::findOrFail($doctorId);
        $doctor->update(['is_active' => ! $doctor->is_active]);
    }

    /**
     * Menghapus data dokter.
     */
    public function delete(int $doctorId): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        Doctor::findOrFail($doctorId)->delete();
    }

    /**
     * Menangani event 'doctor-saved' dari DoctorForm.
     */
    #[On('doctor-saved')]
    public function onDoctorSaved(): void
    {
        $this->closeForm();
    }

    /**
     * Merender komponen.
     */
    public function render()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $doctors = Doctor::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('specialization', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        return view('livewire.doctor.doctor-index', compact('doctors'))
            ->layout('layouts.app');
    }
}
