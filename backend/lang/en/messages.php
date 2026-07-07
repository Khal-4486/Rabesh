<?php

/**
 * Shared English strings for the Rabesh API (auth, orders, bids, notifications,
 * validation). Arabic mirror lives in resources/lang/ar/messages.php.
 */

return [
    'auth' => [
        'registered_pending' => 'Registration received. Your account is pending administrator approval.',
        'invalid_credentials' => 'The provided credentials are incorrect.',
        'account_pending' => 'Your account is pending administrator approval.',
        'account_banned' => 'Your account has been suspended. Please contact support.',
        'account_rejected' => 'Your account registration was rejected.',
        'account_inactive' => 'Your account is not active.',
        'logged_out' => 'You have been logged out.',
        'reset_link_sent' => 'If the email exists, a password reset link has been sent.',
        'fcm_registered' => 'Device registered for notifications.',
    ],

    'validation' => [
        'name_required' => 'Please enter your name.',
        'phone_required' => 'Please enter your phone number.',
        'phone_unique' => 'This phone number is already registered.',
        'phone_invalid' => 'Please enter a valid phone number.',
        'email_required' => 'Please enter your email address.',
        'email_invalid' => 'Please enter a valid email address.',
        'email_unique' => 'This email address is already registered.',
        'password_required' => 'Please enter a password.',
        'password_confirmed' => 'The password confirmation does not match.',
        'password_min' => 'The password must be at least 8 characters and include upper- and lower-case letters and a number.',
        'role_required' => 'Please choose an account type.',
        'role_invalid' => 'The selected account type is not allowed.',
        'locale_invalid' => 'The selected language is not supported.',
        'login_required' => 'Please enter your email or phone number.',
    ],

    'orders' => [
        'cart_empty' => 'Your cart is empty.',
        'item_unavailable' => 'The item ":item" is no longer available.',
        'insufficient_stock' => 'Not enough stock for ":item".',
        'illegal_transition' => 'Cannot change the order from :from to :to.',
        'bid_request_missing' => 'The part request for this bid could not be found.',
        'placed' => 'Order placed.',
        'from_bid' => 'Order created from an accepted bid.',
        'address_required' => 'Please provide a delivery address.',
        'city_required' => 'Please provide a delivery city.',
        'lat_invalid' => 'The delivery latitude is invalid.',
        'lng_invalid' => 'The delivery longitude is invalid.',
    ],

    'cart' => [
        'part_required' => 'Please choose a part to add to the cart.',
        'part_missing' => 'The selected part could not be found.',
        'not_purchasable' => 'This part is not currently available for purchase.',
        'insufficient_stock' => 'The requested quantity exceeds the available stock.',
        'quantity_required' => 'Please specify a quantity.',
        'quantity_min' => 'The quantity must be at least 1.',
    ],

    'part_requests' => [
        'name_required' => 'Please describe the part you need.',
        'category_missing' => 'The selected category could not be found.',
        'vehicle_missing' => 'The selected vehicle could not be found.',
        'vin_length' => 'The VIN must be exactly 17 characters.',
        'photo_invalid' => 'The attached photo must be a valid image.',
        'photo_too_large' => 'The attached photo may not be larger than 5 MB.',
        'notify_title' => 'New part request',
        'notify_body' => 'A customer is looking for ":part". Submit a competitive bid.',
    ],

    'returns' => [
        'not_delivered' => 'A return can only be requested after the order is delivered.',
        'window_closed' => 'The buyer-protection window for this order has expired.',
        'already_open' => 'A return request for this order is already under review.',
        'reason_required' => 'Please provide a reason for the return.',
        'images_max' => 'You may attach up to :max photos.',
        'image_invalid' => 'Each attachment must be a valid image.',
        'image_too_large' => 'Each attachment may not be larger than 5 MB.',
        'opened' => 'Return request submitted and sent for review.',
    ],

    'reviews' => [
        'not_completed' => 'You can only review an order once it is completed.',
        'already_reviewed' => 'You have already reviewed this order.',
        'rating_required' => 'Please provide a rating.',
        'rating_range' => 'The rating must be between 1 and 5 stars.',
        'notify_title' => 'New review received',
        'notify_body' => 'Your order :code received a :rating-star review.',
    ],

    'consultations' => [
        'subject_required' => 'Please provide a subject for the conversation.',
        'recipient_required' => 'Please choose who you want to consult.',
        'recipient_invalid' => 'The selected recipient is not valid.',
        'merchant_missing' => 'The selected merchant could not be found.',
        'specialist_missing' => 'The selected specialist could not be found.',
        'part_missing' => 'The referenced part could not be found.',
        'message_empty' => 'Please enter a message or attach an image.',
        'image_invalid' => 'The attachment must be a valid image.',
        'image_too_large' => 'The attachment may not be larger than 5 MB.',
    ],

    'vin' => [
        'no_match' => 'No compatible parts were found for this vehicle. You can post a part request instead.',
    ],

    'bids' => [
        'request_closed' => 'This part request is no longer accepting bids.',
        'request_expired' => 'This part request has expired.',
        'request_missing' => 'The related part request could not be found.',
        'already_resolved' => 'This bid has already been accepted or rejected.',
    ],

    'notifications' => [
        'not_found' => 'Notification not found.',
        'order_status' => [
            'title' => 'Order :code updated',
            'body' => 'Order :code is now :status.',
        ],
        'new_bid' => [
            'title' => 'New bid received',
            'body' => 'You received a :price :currency bid on ":part".',
        ],
        'new_message' => [
            'title' => 'New message from :sender',
            'default_sender' => 'a user',
            'image' => 'Sent an image.',
        ],
        'dispute_decision' => [
            'title' => 'Dispute resolved',
            'body' => 'Your return request has been :status.',
        ],
        'account_approved' => [
            'title' => 'Account approved',
            'body' => 'Your :role account has been approved. You can now sign in.',
        ],
        'listing_moderated' => [
            'approved_title' => 'Listing approved',
            'rejected_title' => 'Listing rejected',
            'approved_body' => 'Your listing ":title" is now live.',
            'rejected_body' => 'Your listing ":title" was rejected: :reason',
            'no_reason' => 'No reason provided.',
        ],
        'part_request_expired' => [
            'title' => 'Part request expired',
            'body' => 'Your request for ":part" has expired without a matching bid.',
        ],
    ],
];
