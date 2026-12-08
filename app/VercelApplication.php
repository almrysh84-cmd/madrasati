<?php

namespace App;

use Illuminate\Foundation\Application;

/**
 * Application subclass for Vercel serverless.
 *
 * ملاحظة هامة: لا نُعيد توجيه bootstrapPath إلى /tmp. ملفات bootstrap/cache
 * (config.php / routes.php / events.php / compiled views) تُبنى وقت النشر عبر
 * artisan config:cache وroute:cache وview:cache، وتُشحن مع الـartifact وتُقرأ
 * وقت التشغيل من المسار الحقيقي (للقراءة فقط — وهذا مسموح على Vercel).
 * إعادة توجيهها إلى /tmp كانت تكسر أوامر الكاش (التي تحتاج bootstrap/app.php
 * الحقيقي) وتكتب الكاش إلى /tmp المؤقت للبناء الذي يُمحى قبل التشغيل.
 *
 * ما زلنا نُعيد توجيه storage إلى /tmp (في bootstrap/app.php) لأنه يُكتب وقت
 * التشغيل (views/sessions/logs/cache data).
 */
class VercelApplication extends Application
{
    public function bootstrapPath($path = '')
    {
        return parent::bootstrapPath($path);
    }
}
