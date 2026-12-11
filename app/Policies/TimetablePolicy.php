<?php

namespace App\Policies;

use App\Models\Timetable;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Feature 3 — صلاحيات جدول الحصص. الوضع والتعديل من صلاحيات المدير فقط؛ العرض للجميع.
 */
class TimetablePolicy
{
    use HandlesAuthorization;

    private function canMutate($user): bool
    {
        // صلاحية وضع وتعديل الجدول: المدير (web guard) فقط
        return $user instanceof User;
    }

    public function viewAny($user): bool { return true; }
    public function view($user, Timetable $t): bool { return true; }
    public function create($user): bool { return $this->canMutate($user); }
    public function update($user, Timetable $t): bool { return $this->canMutate($user); }
    public function delete($user, Timetable $t): bool { return $this->canMutate($user); }
}
