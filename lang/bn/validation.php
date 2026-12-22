<?php

return [
    'required' => ':attribute দিতে হবে।',
    'required_if' => ':attribute দিতে হবে।',
    'unique' => 'এই :attribute আগেই ব্যবহার হয়েছে।',
    'regex' => ':attribute সঠিক নয়।',
    'exists' => ':attribute সঠিক নয়।',
    'in' => ':attribute সঠিক নয়।',
    'enum' => ':attribute সঠিক নয়।',
    'email' => 'সঠিক ইমেইল দিন।',
    'integer' => ':attribute পূর্ণ সংখ্যা হতে হবে।',
    'boolean' => ':attribute সঠিক নয়।',
    'date' => 'সঠিক তারিখ দিন।',
    'alpha_num' => ':attribute-এ শুধু অক্ষর ও সংখ্যা দিন।',
    'between' => ['numeric' => ':attribute :min থেকে :max-এর মধ্যে হতে হবে।'],
    'min' => ['string' => ':attribute কমপক্ষে :min অক্ষর হতে হবে।', 'numeric' => ':attribute কমপক্ষে :min হতে হবে।'],
    'max' => ['string' => ':attribute সর্বোচ্চ :max অক্ষর।', 'numeric' => ':attribute সর্বোচ্চ :max।'],
    'current_password' => 'বর্তমান পাসওয়ার্ড ভুল।',
    'confirmed' => ':attribute মিলছে না।',
    'attributes' => [
        'name' => 'নাম', 'phone' => 'মোবাইল নম্বর', 'password' => 'পাসওয়ার্ড', 'amount' => 'টাকা', 'trx_id' => 'TrxID',
        'subdomain' => 'কোম্পানি কোড', 'package_id' => 'প্যাকেজ', 'zone_id' => 'জোন', 'router_id' => 'রাউটার',
        'billing_day' => 'বিলের তারিখ', 'pppoe_username' => 'PPPoE ইউজার', 'login' => 'মোবাইল বা ইমেইল',
        'host' => 'IP', 'username' => 'ইউজার', 'message' => 'বার্তা', 'price' => 'বিল', 'category' => 'খাত',
        'speed_mbps' => 'স্পিড', 'spent_on' => 'তারিখ', 'admin_phone' => 'অ্যাডমিন মোবাইল', 'admin_password' => 'অ্যাডমিন পাসওয়ার্ড',
    ],
];
