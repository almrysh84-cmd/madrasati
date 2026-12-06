<?php

namespace App\Services;

/**
 * TenantContext — حامل آمن لسياق المدرسة (tenant) الحالية للطلب/المهمة الحالية.
 *
 * يُضبطه وسيط SetCurrentTenant في طلبات الـweb من TenantManager قبل أي استرجاع
 * للمستخدم، ويُضبط صراحةً في المهام الخلفية/الاختبارات. يقرأه الـtrait
 * BelongsToTenant عبر resolveTenantId() → تجنّب قراءة Auth::user() (تكرار لانهائي).
 *
 * نظّف السياق بين الطلبات/المهام: الـsingleton يُعاد إنشاؤه لكل طلب في serverless،
 * وللمهام استدعِ clear() عند البدء و set() بعد التحقق.
 */
class TenantContext
{
    private ?int $id = null;
    private bool $bypassed = false;

    public function set(?int $id): void
    {
        $this->id = $id;
        $this->bypassed = false;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function clear(): void
    {
        $this->id = null;
        $this->bypassed = false;
    }

    /** لتعطيل الـscope تماماً في سياقات صريحة (سكربتات صيانة/ترحيل عبر نماذج). */
    public function bypass(bool $on = true): void
    {
        $this->bypassed = $on;
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }
}
