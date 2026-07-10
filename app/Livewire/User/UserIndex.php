<?php

namespace App\Livewire\User;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class UserIndex extends Component
{
    public string $search = '';

    public string $filterRole = '';

    public bool $showForm = false;

    public ?int $editingUserId = null;

    public bool $showResetModal = false;

    public string $newPassword = '';

    public string $resetUserName = '';

    public ?int $resetUserId = null;

    /**
     * Membuka modal form untuk membuat pengguna baru.
     */
    public function openCreate(): void
    {
        $this->editingUserId = null;
        $this->showForm = true;
    }

    /**
     * Membuka modal form untuk mengedit pengguna.
     */
    public function openEdit(int $userId): void
    {
        $this->editingUserId = $userId;
        $this->showForm = true;
    }

    /**
     * Menutup modal form.
     */
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingUserId = null;
    }

    /**
     * Mengubah status aktif pengguna.
     */
    public function toggleActive(int $userId): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        if ($userId === auth()->id()) {
            return;
        }

        $user = User::findOrFail($userId);
        $user->update(['is_active' => ! $user->is_active]);
    }

    /**
     * Membuka modal untuk mereset password pengguna.
     */
    public function openResetModal(int $userId): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        if ($userId === auth()->id()) {
            return;
        }

        $user = User::findOrFail($userId);
        
        $this->resetUserId = $user->id;
        $this->resetUserName = $user->name;
        $this->newPassword = '';
        $this->showResetModal = true;
    }

    /**
     * Memperbarui password pengguna.
     */
    public function updatePassword(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $this->validate([
            'newPassword' => 'required|min:6',
        ]);

        if ($this->resetUserId) {
            $user = User::findOrFail($this->resetUserId);
            $user->update(['password' => bcrypt($this->newPassword)]);
        }

        $this->closeResetModal();
    }

    /**
     * Menutup modal hasil reset password.
     */
    public function closeResetModal(): void
    {
        $this->showResetModal = false;
        $this->newPassword = '';
        $this->resetUserName = '';
        $this->resetUserId = null;
        $this->resetValidation('newPassword');
    }

    /**
     * Menangani event 'user-saved' dari UserForm.
     */
    #[On('user-saved')]
    public function onUserSaved(): void
    {
        $this->closeForm();
    }

    public function render()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }

        $users = User::query()
            ->when($this->filterRole, fn ($q) => $q->where('role', $this->filterRole))
            ->when($this->search, function ($q) {
                $q->where(function ($inner) {
                    $inner->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name')
            ->get();

        return view('livewire.user.user-index', compact('users'))
            ->layout('layouts.app');
    }
}
