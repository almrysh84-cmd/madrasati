<?php

namespace App\Policies;

use App\Models\FeeType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Feature 1 — سياسة صلاحيات أنواع الرسوم.
 * المدير (User) فقط يمكنه الإنشاء/التعديل/الحذف/توليد الاستحقاقات.
 * باقي الأدوار: عرض فقط.
 */
class FeeTypePolicy
{
    use HandlesAuthorization;

    private function isAdmin($user): bool
    {
        return $user instanceof User;
    }

    public function viewAny($user): bool
    {
        return true;
    }

    public function view($user, FeeType $feeType): bool
    {
        return true;
    }

    public function create($user): bool
    {
        return $this->isAdmin($user);
    }

    public function update($user, FeeType $feeType): bool
    {
        return $this->isAdmin($user);
    }

    public function delete($user, FeeType $feeType): bool
    {
        return $this->isAdmin($user);
    }

    /** توليد استحقاقات دفعةً واحدة — مدير فقط */
    public function generate($user): bool
    {
        return $this->isAdmin($user);
    }
}
