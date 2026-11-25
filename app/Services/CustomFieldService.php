<?php

namespace App\Services;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Feature 5 — خدمة الحقول المخصصة.
 *
 * المسؤوليات:
 *  - تحميل قيم كل الحقول لسجل في استعلام واحد (لا N+1).
 *  - حفظ قيم مع validation ديناميكي حسب نوع الحقل.
 *  - قواعد التحقق لكل حقل (required/number/date/select options).
 */
class CustomFieldService
{
    /** كل الحقول المفعَّلة لنموذج معيّن، مرتَّبة */
    public function fieldsFor(string $appliesTo): Collection
    {
        return CustomField::where('applies_to', $appliesTo)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * تحميل قيم الحقول لعدة سجلات في استعلام واحد (لا N+1).
     * يعيد [model_id => [key => value]].
     */
    public function loadValuesForMany(Collection $models, string $appliesTo): array
    {
        $ids = $models->modelKeys();
        if (empty($ids)) { return []; }
        $fieldIds = $this->fieldsFor($appliesTo)->modelKeys();
        $rows = CustomFieldValue::whereIn('model_id', $ids)
            ->whereIn('custom_field_id', $fieldIds)
            ->where('model_type', $models->first()::class)
            ->get(['model_id', 'custom_field_id', 'value']);
        $keyMap = CustomField::whereIn('id', $fieldIds)->pluck('key', 'id');
        $out = [];
        foreach ($rows as $r) {
            $out[$r->model_id][$keyMap[$r->custom_field_id] ?? $r->custom_field_id] = $r->value;
        }
        return $out;
    }

    /** قواعد التحقق الديناميكية لنموذج + قيم مُدخَلة */
    public function validationRules(string $appliesTo): array
    {
        $rules = [];
        foreach ($this->fieldsFor($appliesTo) as $f) {
            $rule = [];
            if ($f->is_required) { $rule[] = 'required'; } else { $rule[] = 'nullable'; }
            $rule[] = match ($f->type) {
                'number' => 'numeric',
                'date'   => 'date',
                'select' => 'in:' . implode(',', array_map(fn($o) => $o, $f->options ?? [])),
                default  => 'string|max:255',
            };
            $rules["custom.{$f->key}"] = implode('|', $rule);
        }
        return $rules;
    }

    /** حفظ قيم الحقول لسجل (transaction + upsert) */
    public function saveForModel(Model $model, array $customValues, string $appliesTo): void
    {
        $fields = $this->fieldsFor($appliesTo)->keyBy('key');
        DB::transaction(function () use ($model, $customValues, $fields) {
            foreach ($customValues as $key => $value) {
                if (!$fields->has($key)) { continue; }
                CustomFieldValue::updateOrCreate(
                    ['custom_field_id' => $fields[$key]->id, 'model_type' => $model::class, 'model_id' => $model->id],
                    ['value' => $value]
                );
            }
        });
    }
}
