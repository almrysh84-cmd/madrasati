<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * تخزين محتوى الملفات المرفوعة داخل قاعدة البيانات (serverless-safe).
 *
 * على Vercel serverless، نظام الملفات مؤقت/للقراءة فقط، فالملفات المرفوعة
 * إلى قرص upload_attachments لا تستمر بين الاستدعاءات. هذا النموذج المركزي
 * يخزّن المحتوى (base64) مفتاحه المسار النسبي، فتخدم أي طلب تنزيل مباشرة من DB.
 *
 * الاستخدام:
 *   FileBlob::storeBlob('attachments/homework/123_x.pdf', $uploadedFile);
 *   return FileBlob::downloadResponse('attachments/homework/123_x.pdf', 'x.pdf');
 *
 * المطور: أحمد المريش
 */
class FileBlob extends Model
{
    protected $table = 'file_blobs';

    protected $fillable = ['path', 'file_data', 'mime_type', 'file_size'];

    public $timestamps = true;

    /**
     * تخزين/تحديث محتوى ملف مرفوع مقابل مسار نسبي معيّن.
     */
    public static function storeBlob(string $relativePath, $uploadedFile): void
    {
        if (!$uploadedFile) {
            return;
        }
        $realPath = is_string($uploadedFile) ? $uploadedFile : $uploadedFile->getRealPath();
        $mime = is_string($uploadedFile) ? null : $uploadedFile->getMimeType();
        $size = is_string($uploadedFile) ? filesize($realPath) : $uploadedFile->getSize();

        static::updateOrCreate(['path' => $relativePath], [
            'file_data' => base64_encode(file_get_contents($realPath)),
            'mime_type' => $mime,
            'file_size' => $size,
        ]);
    }

    /**
     * استجابة تنزيل من DB أولاً ثم القرص كـfallback.
     * يستخدمها كل مسارات تنزيل المكتبة/الواجبات/التسليمات.
     */
    public static function downloadResponse(string $relativePath, string $downloadName): Response
    {
        $downloadName = basename($downloadName);

        // 1) المخزّن في DB (المسار الموثوق على serverless).
        $blob = static::where('path', $relativePath)->first();
        if ($blob && !empty($blob->file_data)) {
            $raw = base64_decode($blob->file_data);
            return response($raw, 200, [
                'Content-Type'        => $blob->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
                'Content-Length'       => strlen($raw),
            ]);
        }

        // 2) fallback: القرص المحلي (للبيئات غير serverless أو الملفات القديمة).
        if (Storage::disk('upload_attachments')->exists($relativePath)) {
            return Storage::disk('upload_attachments')->download($relativePath, $downloadName);
        }

        abort(404, 'الملف غير موجود');
    }

    /**
     * حذف الـblob مقابل مسار (يستخدم عند حذف المرفق).
     */
    public static function deleteBlob(string $relativePath): void
    {
        static::where('path', $relativePath)->delete();
    }
}
