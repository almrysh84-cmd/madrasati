<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Student;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentPolicy
{
    use HandlesAuthorization;

    /** super_admin يتجاوز كل الفحوص (إدارة مركزية). */
    public function before(User $user, $ability): ?bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }
        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Student $student): bool
    {
        // عزل المدرسة: لا يمكن الوصول لطالب مدرسة أخرى.
        return $student->tenant_id === $user->tenant_id;
    }

    public function create(User $user): bool
    {
        // admin (مدير) + school_deputy (نائب) + editor: صلاحيات تشغيلية.
        return in_array($user->role, ['admin', 'school_deputy', 'editor']);
    }

    public function update(User $user, Student $student): bool
    {
        return in_array($user->role, ['admin', 'school_deputy', 'editor'])
            && $student->tenant_id === $user->tenant_id;
    }

    public function delete(User $user, Student $student): bool
    {
        // النائب لا يحذف افتراضياً (صلاحية محدودة)؛ الحذف للمدير فقط.
        return $user->role === 'admin'
            && $student->tenant_id === $user->tenant_id;
    }
}
