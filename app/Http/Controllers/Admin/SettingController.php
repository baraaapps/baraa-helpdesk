<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /** مفاتيح الإعدادات القابلة للتعديل من لوحة الإدارة مع عناوينها. */
    public static function editableKeys(): array
    {
        return [
            'company_name' => 'اسم الشركة',
            'support_email' => 'بريد الدعم',
            'sla_first_response_low' => 'أول استجابة — منخفضة (دقيقة)',
            'sla_first_response_normal' => 'أول استجابة — عادية (دقيقة)',
            'sla_first_response_high' => 'أول استجابة — عالية (دقيقة)',
            'sla_first_response_urgent' => 'أول استجابة — عاجلة (دقيقة)',
            'sla_resolution_low' => 'الحل — منخفضة (دقيقة)',
            'sla_resolution_normal' => 'الحل — عادية (دقيقة)',
            'sla_resolution_high' => 'الحل — عالية (دقيقة)',
            'sla_resolution_urgent' => 'الحل — عاجلة (دقيقة)',
            'working_hours_start' => 'بداية ساعات العمل',
            'working_hours_end' => 'نهاية ساعات العمل',
            'working_days' => 'أيام العمل',
            'csat_enabled' => 'تفعيل تقييم رضا العملاء (1 = مفعّل، 0 = معطّل)',
        ];
    }

    public function index()
    {
        $keys = static::editableKeys();
        $settings = Setting::whereIn('key', array_keys($keys))->pluck('value', 'key');

        return view('admin.settings.index', compact('keys', 'settings'));
    }

    public function update(Request $request)
    {
        $keys = array_keys(static::editableKeys());

        $data = $request->validate(
            collect($keys)->mapWithKeys(fn ($key) => [$key => ['nullable', 'string', 'max:255']])->all()
        );

        foreach ($data as $key => $value) {
            if ($value !== null) {
                Setting::set($key, $value);
            }
        }

        return back()->with('success', 'تم حفظ الإعدادات بنجاح.');
    }
}
