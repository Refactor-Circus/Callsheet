<?php

declare(strict_types=1);

return [

    'required' => 'The :field is required for :country addresses.',
    'unused' => 'The :field is not used in :country addresses.',
    'invalid' => 'The :field is not valid for :country.',
    'postal_code' => 'The :field does not match the format for :country.',
    'country' => 'The country must be an ISO 3166-1 alpha-2 code the address book allows.',
    'duplicate_point' => 'This contact already has that :kind.',
    'handle_invalid' => 'Give the handle, with or without its @.',
    'duplicate_address' => 'This contact already has that address.',
    'contact_not_in_book' => 'That contact is not in your address book.',
    'address_not_in_book' => 'That address is not in your address book.',
    'default_purpose' => 'That address is not marked for :purpose.',
    'phone_invalid' => 'That is not a valid phone number.',
    'phone_region' => 'Phone numbers from that country are not accepted.',
    'email_invalid' => 'That is not a valid email address.',
    'url_invalid' => 'A URL must start with http:// or https://.',
    'handle_service' => 'That service is not one the address book accepts.',
    'purpose' => 'The purpose :purpose is not configured.',
    'owner_required' => 'Name the owner with owner_type and owner_id, or sign in.',
    'not_same_book' => 'Contacts can only be merged within one address book.',
    'merge_survivor' => 'The surviving contact cannot also be merged away.',
    'no_suggestion' => 'This address has no suggestion to apply.',
    'too_many_cards' => 'The file has more than :max cards.',
    'unreadable_vcard' => 'The file is not a readable vCard.',
    'self_delete' => 'The self card cannot be deleted; erase the owner\'s data instead.',

];
