<?php

// The buyer's part of lang/ar/returns.php (docs/15-pre-launch.md, part 54).
return [
    'title' => 'Return request',
    'ask' => 'Request a return',
    'days_left' => '{1} The return period ends in 1 day.|[2,*] The return period ends in :n days.',
    'which' => 'Products you want to return',
    'why' => 'Reason for the return',
    'note' => 'Note (optional)',
    'send' => 'Send the return request',
    'cancel' => 'Cancel',
    'sent' => 'Your return request was sent. We will reply soon.',
    'waiting' => 'The return request for this shipment is under review. We will reply soon.',
    'rejected' => 'The previous return request was not accepted. Reason: :reason',
    'cannot' => 'A return cannot be requested for this shipment now. Refresh the page.',
    'stale' => 'The return request changed after you opened the page. Refresh the page.',
    'fields' => ['items' => 'products', 'reason' => 'reason', 'note' => 'note'],
    'reasons' => [
        'damaged' => 'It arrived damaged or broken',
        'not_as_described' => 'It is different from the description or photos',
        'wrong_choice' => 'I received a different color or size',
        'changed_mind' => 'I changed my mind',
        'other' => 'Another reason',
    ],
];
