<?php

if (!function_exists('tenants')) {
    /**
     * نسخة من TenantManager service.
     * @return \App\Services\TenantManager
     */
    function tenants()
    {
        return app(\App\Services\TenantManager::class);
    }
}

if (!function_exists('tenant')) {
    /**
     * المدرسة (Tenant) الحالية أو null.
     * @return \App\Models\Tenant|null
     */
    function tenant()
    {
        return app(\App\Services\TenantManager::class)->current();
    }
}
