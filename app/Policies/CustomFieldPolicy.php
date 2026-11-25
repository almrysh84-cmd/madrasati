<?php

namespace App\Policies;

use App\Models\CustomField;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Feature 5 — صلاحيات الحقول المخصصة. المدير يُعرّف؛ الباقي عرض.
 */
class CustomFieldPolicy
{
    use HandlesAuthorization;

    public function viewAny($user): bool { return true; }
    public function view($user, CustomField $f): bool { return true; }
    public function create($user): bool { return $user instanceof User; }
    public function update($user, CustomField $f): bool { return $user instanceof User; }
    public function delete($user, CustomField $f): bool { return $user instanceof User; }
    public function reorder($user): bool { return $user instanceof User; }
}
