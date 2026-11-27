<?php

declare(strict_types=1);

return [
    'database' => [
        // Type of the generated primary keys of lara-well tables and of the keys that reference them
        // (for example users): 'ulid', 'uuid' or 'id' (auto-increment big integer).
        // Laravel has no such setting, so this is the single place to change it.
        'key_type' => env('DB_KEY_TYPE', 'ulid'),
    ],

    'errors' => [
        // Translation groups searched for the message of an error code, in this order.
        // Put the group of your application first to give the messages your own wording,
        // e.g. ['app::errors', 'base::errors']; codes it does not have fall through to the package.
        'translations' => ['base::errors'],
    ],
];
