<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Egyptian Arabic versions of Laravel's default validation messages.
    |
    */

    'accepted' => 'لازم توافق على :attribute.',
    'accepted_if' => 'لازم توافق على :attribute لما :other يكون :value.',
    'active_url' => ':attribute لازم يكون رابط شغال.',
    'after' => ':attribute لازم يكون بعد :date.',
    'after_or_equal' => ':attribute لازم يكون :date أو بعده.',
    'alpha' => ':attribute لازم يكون حروف بس.',
    'alpha_dash' => ':attribute لازم يكون حروف وأرقام وشرط بس.',
    'alpha_num' => ':attribute لازم يكون حروف وأرقام بس.',
    'any_of' => ':attribute مش صحيح.',
    'array' => ':attribute لازم يكون قائمة.',
    'array_keys' => ':attribute لازم يحتوي على المفاتيح دي: :values.',
    'ascii' => ':attribute لازم يكون حروف وأرقام إنجليزي بس.',
    'base64' => ':attribute لازم يكون base64 صحيح.',
    'before' => ':attribute لازم يكون قبل :date.',
    'before_or_equal' => ':attribute لازم يكون :date أو قبله.',
    'between' => [
        'array' => ':attribute لازم يكون فيه من :min لـ :max عناصر.',
        'file' => 'حجم :attribute لازم يكون من :min لـ :max كيلوبايت.',
        'numeric' => ':attribute لازم يكون من :min لـ :max.',
        'string' => ':attribute لازم يكون من :min لـ :max حرف.',
    ],
    'boolean' => ':attribute لازم يكون صح أو غلط.',
    'can' => ':attribute فيه قيمة مش مسموح بيها.',
    'confirmed' => 'تأكيد :attribute مش مطابق.',
    'contains' => ':attribute ناقصه قيمة مطلوبة.',
    'current_password' => 'كلمة المرور غلط.',
    'date' => ':attribute لازم يكون تاريخ صحيح.',
    'date_equals' => ':attribute لازم يكون نفس تاريخ :date.',
    'date_format' => ':attribute لازم يكون بالشكل ده: :format.',
    'decimal' => ':attribute لازم يكون فيه :decimal أرقام عشرية.',
    'declined' => 'لازم ترفض :attribute.',
    'declined_if' => 'لازم ترفض :attribute لما :other يكون :value.',
    'different' => ':attribute لازم يكون مختلف عن :other.',
    'digits' => ':attribute لازم يكون :digits أرقام.',
    'digits_between' => ':attribute لازم يكون من :min لـ :max أرقام.',
    'dimensions' => 'أبعاد صورة :attribute مش مناسبة.',
    'distinct' => ':attribute متكرر.',
    'doesnt_contain' => ':attribute مينفعش يحتوي على: :values.',
    'doesnt_end_with' => ':attribute مينفعش ينتهي بـ: :values.',
    'doesnt_start_with' => ':attribute مينفعش يبدأ بـ: :values.',
    'email' => ':attribute لازم يكون بريد إلكتروني صحيح.',
    'encoding' => ':attribute لازم يكون بترميز :encoding.',
    'ends_with' => ':attribute لازم ينتهي بـ: :values.',
    'enum' => ':attribute المختار مش صحيح.',
    'exists' => ':attribute المختار مش موجود.',
    'extensions' => ':attribute لازم يكون امتداده: :values.',
    'file' => ':attribute لازم يكون ملف.',
    'filled' => ':attribute لازم يكون فيه قيمة.',
    'gt' => [
        'array' => ':attribute لازم يكون فيه أكتر من :value عناصر.',
        'file' => 'حجم :attribute لازم يكون أكبر من :value كيلوبايت.',
        'numeric' => ':attribute لازم يكون أكبر من :value.',
        'string' => ':attribute لازم يكون أطول من :value حرف.',
    ],
    'gte' => [
        'array' => ':attribute لازم يكون فيه :value عناصر أو أكتر.',
        'file' => 'حجم :attribute لازم يكون :value كيلوبايت أو أكتر.',
        'numeric' => ':attribute لازم يكون :value أو أكتر.',
        'string' => ':attribute لازم يكون :value حرف أو أكتر.',
    ],
    'hex_color' => ':attribute لازم يكون لون hex صحيح.',
    'image' => ':attribute لازم يكون صورة.',
    'in' => ':attribute المختار مش صحيح.',
    'in_array' => ':attribute لازم يكون موجود في :other.',
    'in_array_keys' => ':attribute لازم يحتوي على مفتاح من دول: :values.',
    'integer' => ':attribute لازم يكون رقم صحيح.',
    'ip' => ':attribute لازم يكون عنوان IP صحيح.',
    'ipv4' => ':attribute لازم يكون عنوان IPv4 صحيح.',
    'ipv6' => ':attribute لازم يكون عنوان IPv6 صحيح.',
    'json' => ':attribute لازم يكون JSON صحيح.',
    'list' => ':attribute لازم يكون قائمة.',
    'lowercase' => ':attribute لازم يكون حروف صغيرة.',
    'lt' => [
        'array' => ':attribute لازم يكون فيه أقل من :value عناصر.',
        'file' => 'حجم :attribute لازم يكون أقل من :value كيلوبايت.',
        'numeric' => ':attribute لازم يكون أقل من :value.',
        'string' => ':attribute لازم يكون أقصر من :value حرف.',
    ],
    'lte' => [
        'array' => ':attribute ميزيدش عن :value عناصر.',
        'file' => 'حجم :attribute ميزيدش عن :value كيلوبايت.',
        'numeric' => ':attribute ميزيدش عن :value.',
        'string' => ':attribute ميزيدش عن :value حرف.',
    ],
    'mac_address' => ':attribute لازم يكون عنوان MAC صحيح.',
    'max' => [
        'array' => ':attribute ميزيدش عن :max عناصر.',
        'file' => 'حجم :attribute ميزيدش عن :max كيلوبايت.',
        'numeric' => ':attribute ميزيدش عن :max.',
        'string' => ':attribute ميزيدش عن :max حرف.',
    ],
    'max_digits' => ':attribute ميزيدش عن :max أرقام.',
    'mimes' => ':attribute لازم يكون ملف من نوع: :values.',
    'mimetypes' => ':attribute لازم يكون ملف من نوع: :values.',
    'min' => [
        'array' => ':attribute لازم يكون فيه :min عناصر على الأقل.',
        'file' => 'حجم :attribute لازم يكون :min كيلوبايت على الأقل.',
        'numeric' => ':attribute لازم يكون :min على الأقل.',
        'string' => ':attribute لازم يكون :min حرف على الأقل.',
    ],
    'min_digits' => ':attribute لازم يكون :min أرقام على الأقل.',
    'missing' => ':attribute لازم ميكونش موجود.',
    'missing_if' => ':attribute لازم ميكونش موجود لما :other يكون :value.',
    'missing_unless' => ':attribute لازم ميكونش موجود إلا لو :other يكون :value.',
    'missing_with' => ':attribute لازم ميكونش موجود لما :values يكون موجود.',
    'missing_with_all' => ':attribute لازم ميكونش موجود لما :values يكونوا موجودين.',
    'multiple_of' => ':attribute لازم يكون من مضاعفات :value.',
    'not_in' => ':attribute المختار مش صحيح.',
    'not_regex' => 'شكل :attribute مش صحيح.',
    'numeric' => ':attribute لازم يكون رقم.',
    'password' => [
        'letters' => ':attribute لازم يكون فيه حرف واحد على الأقل.',
        'mixed' => ':attribute لازم يكون فيه حرف كبير وحرف صغير على الأقل.',
        'numbers' => ':attribute لازم يكون فيه رقم واحد على الأقل.',
        'symbols' => ':attribute لازم يكون فيه رمز واحد على الأقل.',
        'uncompromised' => ':attribute ده ظهر في تسريب بيانات قبل كده. اختار :attribute تاني.',
    ],
    'present' => ':attribute لازم يكون موجود.',
    'present_if' => ':attribute لازم يكون موجود لما :other يكون :value.',
    'present_unless' => ':attribute لازم يكون موجود إلا لو :other يكون :value.',
    'present_with' => ':attribute لازم يكون موجود لما :values يكون موجود.',
    'present_with_all' => ':attribute لازم يكون موجود لما :values يكونوا موجودين.',
    'prohibited' => ':attribute مش مسموح.',
    'prohibited_if' => ':attribute مش مسموح لما :other يكون :value.',
    'prohibited_if_accepted' => ':attribute مش مسموح لما :other يكون متوافق عليه.',
    'prohibited_if_declined' => ':attribute مش مسموح لما :other يكون مرفوض.',
    'prohibited_unless' => ':attribute مش مسموح إلا لو :other من: :values.',
    'prohibits' => ':attribute بيمنع وجود :other.',
    'regex' => 'شكل :attribute مش صحيح.',
    'required' => ':attribute مطلوب.',
    'required_array_keys' => ':attribute لازم يحتوي على: :values.',
    'required_if' => ':attribute مطلوب لما :other يكون :value.',
    'required_if_accepted' => ':attribute مطلوب لما :other يكون متوافق عليه.',
    'required_if_declined' => ':attribute مطلوب لما :other يكون مرفوض.',
    'required_unless' => ':attribute مطلوب إلا لو :other من: :values.',
    'required_with' => ':attribute مطلوب لما :values يكون موجود.',
    'required_with_all' => ':attribute مطلوب لما :values يكونوا موجودين.',
    'required_without' => ':attribute مطلوب لما :values ميكونش موجود.',
    'required_without_all' => ':attribute مطلوب لما مفيش ولا واحد من :values.',
    'same' => ':attribute لازم يطابق :other.',
    'size' => [
        'array' => ':attribute لازم يكون فيه :size عناصر.',
        'file' => 'حجم :attribute لازم يكون :size كيلوبايت.',
        'numeric' => ':attribute لازم يكون :size.',
        'string' => ':attribute لازم يكون :size حرف.',
    ],
    'starts_with' => ':attribute لازم يبدأ بـ: :values.',
    'string' => ':attribute لازم يكون نص.',
    'timezone' => ':attribute لازم يكون منطقة زمنية صحيحة.',
    'unique' => ':attribute ده مسجل قبل كده.',
    'uploaded' => 'رفع :attribute فشل.',
    'uppercase' => ':attribute لازم يكون حروف كبيرة.',
    'url' => ':attribute لازم يكون رابط صحيح.',
    'ulid' => ':attribute لازم يكون ULID صحيح.',
    'uuid' => ':attribute لازم يكون UUID صحيح.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [],

];
