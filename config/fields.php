<?php

/*
|--------------------------------------------------------------------------
| Custom fields + Inquiry forms (change per client, no migration needed)
|--------------------------------------------------------------------------
|
| Field definition (same for 'posts' and 'inquiry' fields):
|   'key' => [
|       'label'       => 'Price',
|       'type'        => 'text',  // text, textarea, number, email, url, tel, date, select, checkbox
|       'required'    => false,
|       'options'     => ['a' => 'A'],  // select only
|       'placeholder' => '',
|       'help'        => '',          // small text under the field
|       'max'         => 250,         // text length limit (default: text 250, textarea 5000)
|       'min'         => 0,           // number only
|       'col'         => 6,           // admin/frontend grid width (12 = full row)
|   ],
|
*/

return [

    /*
    | Extra data of posts table rows, saved in post_extras (type=2, name=key, description=value).
    | Groups: page (posts.type 0), post (1).
    | Theme package content types have their own fields: packages/<name>/package.php 'types' => [id => ['fields' => [...]]]
    | Read in views: $post->meta('subtitle')
    */
    'posts' => [

        'page' => [],

        'post' => [],
    ],

    /*
    | Inquiry / booking forms (inquiries table). One table for every form of the site.
    | Each type: label, extra fields (saved in inquiries.data as json), message_required.
    | Basic has Contact (0). Theme packages add more: package.php 'inquiries' => [1 => ['label' => 'Booking', ...]]
    | Frontend: @include('frontend.inquiryForm', ['type' => 1, 'post' => $tour])
    */
    'inquiry' => [

        'types' => [
            0 => [
                'label' => 'Contact',
                'message_required' => true,
                'fields' => [],
            ],
        ],

        // admin workflow
        'statuses' => [
            'new' => 'New',
            'contacted' => 'Contacted',
            'confirmed' => 'Confirmed',
            'closed' => 'Closed',
            'spam' => 'Spam',
        ],

        // mail to admin on new inquiry (Mail Setting must be active)
        'notify_admin' => true,

        // "we received your request" mail to the customer (needs email)
        'auto_reply' => false,
    ],
];
