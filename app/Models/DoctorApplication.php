<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorApplication extends Model
{
    protected $guarded = ['id', 'status', 'legacy', 'reviewer_id', 'reviewed_at', 'reason'];

    protected $hidden = ['documents'];

    protected $casts = ['documents' => 'array', 'legacy' => 'boolean', 'reviewed_at' => 'datetime'];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function decide(User $admin, string $decision, ?string $reason = null): void
    {
        abort_unless($admin->role === Role::ADMIN, 403);
        $reason = trim((string) $reason);
        validator(['decision' => $decision, 'reason' => $reason], [
            'decision' => 'required|in:approved,rejected',
            'reason' => 'required_if:decision,rejected|max:1500',
        ])->validate();

        DB::transaction(function () use ($admin, $decision, $reason) {
            $doctor = Doctor::lockForUpdate()->findOrFail($this->doctor_id);
            $current = $doctor->applications()->latest('id')->lockForUpdate()->firstOrFail();
            if (! $current->is($this) || $current->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => __('admin.already_reviewed')]);
            }

            if ($decision === 'approved' && ($current->name !== $doctor->user->name
                || $current->speciality !== $doctor->speciality || $current->qualification !== $doctor->qualification)) {
                throw ValidationException::withMessages(['decision' => __('admin.details_changed')]);
            }

            $current->forceFill([
                'status' => $decision, 'reviewer_id' => $admin->id, 'reviewed_at' => now(),
                'reason' => $decision === 'rejected' ? $reason : null,
            ])->save();
        });
    }
}
