<?php

/**
 * Shared Arabic strings for the Rabesh API. Arabic is the default RTL locale
 * (ARCHITECTURE.md "Localization"). Mirrors resources/lang/en/messages.php.
 */

return [
    'auth' => [
        'registered_pending' => 'تم استلام طلب التسجيل. حسابك بانتظار موافقة المسؤول.',
        'invalid_credentials' => 'بيانات الدخول غير صحيحة.',
        'account_pending' => 'حسابك بانتظار موافقة المسؤول.',
        'account_banned' => 'تم إيقاف حسابك. يرجى التواصل مع الدعم.',
        'account_rejected' => 'تم رفض تسجيل حسابك.',
        'account_inactive' => 'حسابك غير مفعّل.',
        'logged_out' => 'تم تسجيل خروجك.',
        'reset_link_sent' => 'إذا كان البريد الإلكتروني موجودًا، فقد تم إرسال رابط إعادة تعيين كلمة المرور.',
        'fcm_registered' => 'تم تسجيل الجهاز لاستقبال الإشعارات.',
    ],

    'validation' => [
        'name_required' => 'يرجى إدخال الاسم.',
        'phone_required' => 'يرجى إدخال رقم الهاتف.',
        'phone_unique' => 'رقم الهاتف مسجّل مسبقًا.',
        'phone_invalid' => 'يرجى إدخال رقم هاتف صحيح.',
        'email_required' => 'يرجى إدخال البريد الإلكتروني.',
        'email_invalid' => 'يرجى إدخال بريد إلكتروني صحيح.',
        'email_unique' => 'البريد الإلكتروني مسجّل مسبقًا.',
        'password_required' => 'يرجى إدخال كلمة المرور.',
        'password_confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        'password_min' => 'يجب أن تتكوّن كلمة المرور من 8 أحرف على الأقل وتحتوي على أحرف كبيرة وصغيرة ورقم.',
        'role_required' => 'يرجى اختيار نوع الحساب.',
        'role_invalid' => 'نوع الحساب المحدد غير مسموح به.',
        'locale_invalid' => 'اللغة المحددة غير مدعومة.',
        'login_required' => 'يرجى إدخال البريد الإلكتروني أو رقم الهاتف.',
    ],

    'orders' => [
        'cart_empty' => 'سلة التسوق فارغة.',
        'item_unavailable' => 'المنتج ":item" لم يعد متوفرًا.',
        'insufficient_stock' => 'الكمية غير كافية للمنتج ":item".',
        'illegal_transition' => 'لا يمكن تغيير حالة الطلب من :from إلى :to.',
        'bid_request_missing' => 'تعذّر العثور على طلب القطعة المرتبط بهذا العرض.',
        'placed' => 'تم إنشاء الطلب.',
        'from_bid' => 'تم إنشاء الطلب من عرض مقبول.',
        'address_required' => 'يرجى إدخال عنوان التوصيل.',
        'city_required' => 'يرجى إدخال مدينة التوصيل.',
        'lat_invalid' => 'خط عرض التوصيل غير صحيح.',
        'lng_invalid' => 'خط طول التوصيل غير صحيح.',
    ],

    'cart' => [
        'part_required' => 'يرجى اختيار قطعة لإضافتها إلى السلة.',
        'part_missing' => 'تعذّر العثور على القطعة المحددة.',
        'not_purchasable' => 'هذه القطعة غير متاحة للشراء حاليًا.',
        'insufficient_stock' => 'الكمية المطلوبة تتجاوز المتوفر في المخزون.',
        'quantity_required' => 'يرجى تحديد الكمية.',
        'quantity_min' => 'يجب أن تكون الكمية 1 على الأقل.',
    ],

    'part_requests' => [
        'name_required' => 'يرجى وصف القطعة التي تحتاجها.',
        'category_missing' => 'تعذّر العثور على الفئة المحددة.',
        'vehicle_missing' => 'تعذّر العثور على المركبة المحددة.',
        'vin_length' => 'يجب أن يتكوّن رقم الهيكل (VIN) من 17 خانة بالضبط.',
        'photo_invalid' => 'يجب أن يكون المرفق صورة صحيحة.',
        'photo_too_large' => 'يجب ألا يتجاوز حجم الصورة المرفقة 5 ميغابايت.',
        'notify_title' => 'طلب قطعة جديد',
        'notify_body' => 'أحد العملاء يبحث عن ":part". قدّم عرضًا تنافسيًا.',
    ],

    'returns' => [
        'not_delivered' => 'لا يمكن طلب الإرجاع إلا بعد تسليم الطلب.',
        'window_closed' => 'انتهت فترة حماية المشتري لهذا الطلب.',
        'already_open' => 'يوجد بالفعل طلب إرجاع قيد المراجعة لهذا الطلب.',
        'reason_required' => 'يرجى إدخال سبب الإرجاع.',
        'images_max' => 'يمكنك إرفاق حتى :max صور.',
        'image_invalid' => 'يجب أن يكون كل مرفق صورة صحيحة.',
        'image_too_large' => 'يجب ألا يتجاوز حجم كل مرفق 5 ميغابايت.',
        'opened' => 'تم إرسال طلب الإرجاع وهو قيد المراجعة.',
    ],

    'reviews' => [
        'not_completed' => 'يمكنك تقييم الطلب فقط بعد اكتماله.',
        'already_reviewed' => 'لقد قمت بتقييم هذا الطلب مسبقًا.',
        'rating_required' => 'يرجى إدخال التقييم.',
        'rating_range' => 'يجب أن يكون التقييم بين 1 و5 نجوم.',
        'notify_title' => 'تم استلام تقييم جديد',
        'notify_body' => 'حصل طلبك :code على تقييم بـ :rating نجوم.',
    ],

    'consultations' => [
        'subject_required' => 'يرجى إدخال موضوع للمحادثة.',
        'recipient_required' => 'يرجى اختيار الجهة التي تريد استشارتها.',
        'recipient_invalid' => 'المستلم المحدد غير صالح.',
        'merchant_missing' => 'تعذّر العثور على التاجر المحدد.',
        'specialist_missing' => 'تعذّر العثور على الأخصائي المحدد.',
        'part_missing' => 'تعذّر العثور على القطعة المشار إليها.',
        'message_empty' => 'يرجى إدخال رسالة أو إرفاق صورة.',
        'image_invalid' => 'يجب أن يكون المرفق صورة صحيحة.',
        'image_too_large' => 'يجب ألا يتجاوز حجم المرفق 5 ميغابايت.',
    ],

    'vin' => [
        'no_match' => 'لم يتم العثور على قطع متوافقة لهذه المركبة. يمكنك نشر طلب قطعة بدلاً من ذلك.',
    ],

    'bids' => [
        'request_closed' => 'لم يعد طلب القطعة يقبل العروض.',
        'request_expired' => 'انتهت صلاحية طلب القطعة.',
        'request_missing' => 'تعذّر العثور على طلب القطعة المرتبط.',
        'already_resolved' => 'تمت معالجة هذا العرض مسبقًا (قبول أو رفض).',
    ],

    'notifications' => [
        'not_found' => 'الإشعار غير موجود.',
        'order_status' => [
            'title' => 'تحديث الطلب :code',
            'body' => 'أصبحت حالة الطلب :code الآن :status.',
        ],
        'new_bid' => [
            'title' => 'تم استلام عرض جديد',
            'body' => 'تلقيت عرضًا بقيمة :price :currency على ":part".',
        ],
        'new_message' => [
            'title' => 'رسالة جديدة من :sender',
            'default_sender' => 'مستخدم',
            'image' => 'أرسل صورة.',
        ],
        'dispute_decision' => [
            'title' => 'تمت معالجة النزاع',
            'body' => 'تمت معالجة طلب الإرجاع الخاص بك: :status.',
        ],
        'account_approved' => [
            'title' => 'تمت الموافقة على الحساب',
            'body' => 'تمت الموافقة على حساب :role الخاص بك. يمكنك الآن تسجيل الدخول.',
        ],
        'listing_moderated' => [
            'approved_title' => 'تمت الموافقة على الإعلان',
            'rejected_title' => 'تم رفض الإعلان',
            'approved_body' => 'أصبح إعلانك ":title" منشورًا الآن.',
            'rejected_body' => 'تم رفض إعلانك ":title": :reason',
            'no_reason' => 'لم يُذكر سبب.',
        ],
        'part_request_expired' => [
            'title' => 'انتهت صلاحية طلب القطعة',
            'body' => 'انتهت صلاحية طلبك للقطعة ":part" دون عرض مطابق.',
        ],
    ],
];
