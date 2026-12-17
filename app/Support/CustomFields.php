<?php

namespace App\Support;

// Config driven fields (config/fields.php): validation rules + clean values.
// Used by post meta (post_extras type 2) and inquiry forms (inquiries.data).
class CustomFields
{
    const TYPES = ['text', 'textarea', 'number', 'email', 'url', 'tel', 'date', 'time', 'select', 'checkbox', 'file'];

    // posts.type => config group (package content types: packages/<name>/package.php 'types')
    const POST_GROUPS = [0 => 'page', 1 => 'post'];

    public static function forPost($postType)
    {
        if ($type = Package::type($postType)) {
            return self::normalize($type['fields']);
        }
        $group = self::POST_GROUPS[$postType] ?? null;
        return $group ? self::normalize(config('fields.posts.'.$group, [])) : [];
    }

    public static function inquiryTypes()
    {
        return config('fields.inquiry.types', []);
    }

    public static function forInquiry($type)
    {
        return self::normalize(config('fields.inquiry.types.'.$type.'.fields', []));
    }

    public static function normalize(array $fields)
    {
        $out = [];
        foreach ($fields as $key => $f) {
            if (!is_array($f) || !preg_match('/^[a-z0-9_]{1,100}$/', $key)) continue;
            $f['type'] = in_array($f['type'] ?? 'text', self::TYPES) ? ($f['type'] ?? 'text') : 'text';
            $f['label'] = $f['label'] ?? ucwords(str_replace('_', ' ', $key));
            $f['required'] = !empty($f['required']);
            $f['col'] = (int)($f['col'] ?? 12) ?: 12;
            // 'options' => 'posts:11' => active posts of that type (value = label = name)
            if ($f['type'] == 'select' && is_string($f['options'] ?? null) && str_starts_with($f['options'], 'posts:')) {
                $names = \App\Models\Post::where('type', (int)substr($f['options'], 6))->where('status', 'active')->orderBy('name')->pluck('name')->all();
                $f['options'] = array_combine($names, $names) ?: [];
            }
            $out[$key] = $f;
        }
        return $out;
    }

    // ['meta.price' => ['nullable', 'numeric', 'min:0'], ...]
    public static function rules(array $fields, $prefix)
    {
        $rules = [];
        foreach ($fields as $key => $f) {
            $r = [$f['required'] ? 'required' : 'nullable'];
            switch ($f['type']) {
                case 'number':
                    $r[] = 'numeric';
                    if (isset($f['min'])) $r[] = 'min:'.$f['min'];
                    $r[] = 'max:'.($f['max'] ?? 999999999999); // value limit (also keeps it a sane number)
                    break;
                case 'email':
                    $r[] = 'email';
                    $r[] = 'max:200';
                    break;
                case 'url':
                    $r[] = 'url';
                    $r[] = 'max:'.($f['max'] ?? 500);
                    break;
                case 'date':
                    $r[] = 'date';
                    if (!empty($f['future'])) $r[] = 'after_or_equal:today'; // e.g. travel date
                    break;
                case 'time':
                    $r[] = 'date_format:H:i';
                    break;
                case 'file':
                    // saved as a link in public/medies/files (see Controller::saveMeta)
                    $r = ['nullable', 'file', 'mimes:'.($f['mimes'] ?? 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,jpg,jpeg,png'), 'max:'.($f['max'] ?? 10240)];
                    break;
                case 'select':
                    $r[] = \Illuminate\Validation\Rule::in(array_map('strval', array_keys($f['options'] ?? []))); // safe with commas in options
                    break;
                case 'checkbox':
                    $r = ['nullable'];
                    if ($f['required']) $r = ['accepted'];
                    break;
                case 'textarea':
                    $r[] = 'string';
                    $r[] = 'max:'.($f['max'] ?? 5000);
                    break;
                default:
                    $r[] = 'string';
                    $r[] = 'max:'.($f['max'] ?? 250);
            }
            $rules[$prefix.'.'.$key] = $r;
        }
        $rules[$prefix] = 'nullable|array';
        return $rules;
    }

    // nice names in validation messages: "The Price field ..." instead of "The meta.price field ..."
    public static function attributes(array $fields, $prefix)
    {
        $names = [];
        foreach ($fields as $key => $f) {
            $names[$prefix.'.'.$key] = $f['label'];
        }
        return $names;
    }

    // only configured keys, trimmed, empty => null
    public static function clean(array $fields, $input)
    {
        $input = is_array($input) ? $input : [];
        $values = [];
        foreach ($fields as $key => $f) {
            $v = $input[$key] ?? null;
            if ($f['type'] == 'checkbox') {
                $values[$key] = $v ? '1' : null;
                continue;
            }
            if ($f['type'] == 'file') {
                continue; // uploaded separately
            }
            $v = is_scalar($v) ? trim((string)$v) : null;
            $values[$key] = $v === '' ? null : $v;
        }
        return $values;
    }

    // value for showing (select => option label, checkbox => Yes)
    public static function display(array $f, $value)
    {
        if ($value === null || $value === '') return null;
        if ($f['type'] == 'select') return $f['options'][$value] ?? $value;
        if ($f['type'] == 'checkbox') return $value ? 'Yes' : null;
        return $value;
    }
}
