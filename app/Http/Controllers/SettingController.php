<?php

namespace App\Http\Controllers;

use App\Http\Traits\AttachFilesTrait;
use App\Models\Setting;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    use AttachFilesTrait;

    public function index()
    {
        $tenantId = $this->currentTenantId();
        $this->ensureDefaults($tenantId);

        $collection = Setting::where('tenant_id', $tenantId)->get();
        $setting['setting'] = $collection->flatMap(fn ($s) => [$s->key => $s->value]);
        return view('pages.setting.index', $setting);
    }

    public function update(Request $request)
    {
        $tenantId = $this->currentTenantId();
        $this->ensureDefaults($tenantId);

        try {
            $info = $request->except('_token', '_method', 'logo');
            foreach ($info as $key => $value) {
                // حدّث صف هذا المدرسة فقط (لا كل المدارس — منع التسريب).
                Setting::where('key', $key)->where('tenant_id', $tenantId)->update(['value' => $value]);
            }

            if ($request->hasFile('logo')) {
                $prev_logo = Setting::where('key', 'logo')->where('tenant_id', $tenantId)->first()->value ?? null;
                $logo_name = $request->file('logo')->getClientOriginalName();
                Setting::where('key', 'logo')->where('tenant_id', $tenantId)->update(['value' => $logo_name]);
                if ($prev_logo) {
                    $this->deleteFile($prev_logo, 'logo');
                }
                $this->uploadFile($request, 'logo', 'logo');
            }

            toastr()->success(trans('messages.Update'));
            return back();
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => $e->getMessage()]);
        }
    }

    /** معرّف المدرسة الحالية (fallback إلى 1 = الافتراضية). */
    private function currentTenantId(): int
    {
        return app(TenantContext::class)->id() ?? 1;
    }

    /** يضمن وجود صفوف إعدادات افتراضية للمدرسة الحالية (يستنسخها من المدرسة الافتراضية). */
    private function ensureDefaults(int $tenantId): void
    {
        if (Setting::where('tenant_id', $tenantId)->exists()) {
            return;
        }
        // استنساخ إعدادات المدرسة الافتراضية إن وُجدت.
        $src = DB::table('settings')->where('tenant_id', 1)->get();
        if ($src->isEmpty()) {
            // لا مصدر — أنشئ الحد الأدنى بمفاتيح فارغة.
            $src = collect([
                (object) ['key' => 'current_session', 'value' => ''],
                (object) ['key' => 'school_title', 'value' => 'مد'],
                (object) ['key' => 'school_name', 'value' => ''],
                (object) ['key' => 'directorate', 'value' => ''],
                (object) ['key' => 'governorate', 'value' => ''],
                (object) ['key' => 'center', 'value' => ''],
                (object) ['key' => 'end_first_term', 'value' => ''],
                (object) ['key' => 'end_second_term', 'value' => ''],
                (object) ['key' => 'phone', 'value' => ''],
                (object) ['key' => 'address', 'value' => ''],
                (object) ['key' => 'school_email', 'value' => ''],
                (object) ['key' => 'logo', 'value' => 'logo-dark.png'],
            ]);
        }
        // اسم المدرسة الفعلي (من جدول tenants) لتفادي حمل اسم مدرسة أخرى.
        $tenantName = DB::table('tenants')->where('id', $tenantId)->value('name') ?: '';
        $year = (int) date('Y');
        $now = now();
        $rows = [];
        foreach ($src as $s) {
            $value = $s->value;
            // لا ننقل بيانات تعريفية لمدرسة أخرى؛ نضع قيماً محايدة.
            if (in_array($s->key, ['school_name', 'directorate', 'governorate', 'center', 'phone', 'address', 'school_email'], true)) {
                $value = $s->key === 'school_name' ? $tenantName : '';
            }
            if ($s->key === 'current_session' && !$value) {
                $value = $year . '-' . ($year + 1);
            }
            $rows[] = [
                'key' => $s->key,
                'value' => $value,
                'tenant_id' => $tenantId,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('settings')->insert($rows);
    }
}
