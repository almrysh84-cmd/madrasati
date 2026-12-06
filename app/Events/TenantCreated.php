<?php

namespace App\Events;

use App\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Feature 14 — يُطلق عند إنشاء مدرسة جديدة ليُطبَّق عليها القالب المنهجي.
 * يجب أن يُطلق داخل DB::transaction لضمان التراجع الكامل عند فشل أي جزء.
 */
class TenantCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Tenant $tenant) {}
}
