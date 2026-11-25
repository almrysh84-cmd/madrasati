<?php

namespace App\Policies;

use App\Models\ViolationType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Feature 2 — صلاحيات المخالفات. المعلم/المدير يسجّلون؛ العرض لكل المصادَق عليهم.
 */
class ViolationPolicy
{
    use HandlesAuthorization;

    private function canMutate($user): bool
    {
        // المدير (User) أو المعلم (Teacher) — كلاهما مخوّل تسجيل المخالفات
        return $user instanceof User || $user instanceof \App\Models\Teacher;
    }

    public function viewAny($user): bool { return true; }
    public function view($user, ViolationType $v): bool { return true; }
    public function create($user): bool { return $this->canMutate($user); }
    public function update($user, ViolationType $v): bool { return $this->canMutate($user); }
    public function delete($user, ViolationType $v): bool { return $user instanceof User; }
    public function record($user): bool { return $this->canMutate($user); }
}
