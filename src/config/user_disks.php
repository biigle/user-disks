<?php

return [
    /*
     | Available types for new storage disks. Supported are: s3, webdav, elements, aruna,
     | azure.
     */
    'types' => array_filter(explode(',', env('USER_DISKS_TYPES', 's3'))),

    /*
    | The default configuration arrays for filesystem disks that are filled differently
    | by each user disk. Each UserDisk type enum in the database must have an entry here
    | withthe same key as the type.
    */
    'templates' => [
        's3' => [
            // These options are fixed.
            'driver' => 's3',
            'stream_reads' => true,
            'http' => [
                'connect_timeout' => 5,
            ],
            'throw' => true,
            'bucket_endpoint' => true,
            // The region may or may not be provided. However, the S3 SDK requires at
            // least a placeholder.
            'region' => 'us-east-1',
            // These should be configured by the user.
            'bucket' => '',
            'key' => '',
            'secret' => '',
            'endpoint' => '',
        ],

        'webdav' => [
            'driver' => 'webdav',
            'baseUri' => '',
            'userName' => '',
            'password' => '',
            'pathPrefix' => '',
        ],

        'dcache' => [
            'driver' => 'dcache',
            'baseUri' => 'https://hifis-storage.desy.de',
            'pathPrefix' => '',
        ],

        'elements' => [
            'driver' => 'elements',
            'baseUri' => '',
            'token' => '',
        ],

        // Basically the same than S3 above.
        'aruna' => [
            'driver' => 's3',
            'stream_reads' => true,
            'http' => [
                'connect_timeout' => 5,
            ],
            'throw' => true,
            'bucket_endpoint' => true,
            'use_path_style_endpoint' => false,
            'region' => 'us-east-1',
            // These should be configured by the user.
            'bucket' => '',
            'key' => '',
            'secret' => '',
            'endpoint' => '',
        ],

        'azure' => [
            'driver' => 'azure-storage-blob',
            'connection_string' => '',
            'container' => '',
            'use_direct_public_url' => true,
        ],
    ],

    /*
     | Validation rules for options when a new UserDisk is created. Each type has it's
     | own rules.
     */
    'store_validation' => [
        's3' => [
            'bucket' => ['required','min:3', 'max:63', 's3_bucket_name'],
            'region' => 'nullable',
            'endpoint' => 'required|url',
            'key' => 'required',
            'secret' => 'required',
        ],

        'webdav' => [
            'baseUri' => 'required|url',
            'userName' => 'required_with:password',
            'password' => 'required_with:userName',
            'pathPrefix' => 'nullable',
        ],

        'dcache' => [
            'pathPrefix' => 'nullable',
        ],

        'elements' => [
            'baseUri' => 'required|url',
            'token' => 'required',
        ],

        'aruna' => [
            'bucket' => 'required',
            'endpoint' => 'required|url',
            'key' => 'required',
            'secret' => 'required',
        ],

        'azure' => [
            'connection_string' => 'required',
            'container' => 'required',
        ],
    ],

    /*
     | Validation rules for options when a UserDisk is updated. Each type has it's
     | own rules.
     */
    'update_validation' => [
        's3' => [
            'bucket' => ['filled', 'min:3', 'max:63', 's3_bucket_name'],
            'region' => 'nullable',
            'endpoint' => 'filled|url',
            'key' => 'filled',
            'secret' => 'filled',
        ],

        'webdav' => [
            'baseUri' => 'filled|url',
            'userName' => 'required_with:password',
            'password' => 'required_with:userName',
            'pathPrefix' => 'nullable',
        ],

        'dcache' => [
            'pathPrefix' => 'nullable',
        ],

        'elements' => [
            'baseUri' => 'filled|url',
            'token' => 'filled',
        ],

        'aruna' => [
            'bucket' => 'filled',
            'endpoint' => 'filled|url',
            'key' => 'filled',
            'secret' => 'filled',
        ],

        'azure' => [
            'connection_string' => 'filled',
            'container' => 'filled',
        ],
    ],

    /*
     | Credentials and endpoints for the dCache JWT Authorization Grant flow.
     */
    'dcache-token-exchange' => [
        'helmholtz_token_endpoint' => env('DCACHE_HELMHOLTZ_TOKEN_ENDPOINT', 'https://login.helmholtz.de/oauth2/token'),
        'helmholtz_introspection_endpoint' => env('DCACHE_HELMHOLTZ_INTROSPECTION_ENDPOINT', 'https://login.helmholtz.de/oauth2/introspect'),
        // Used as the HAAI refresh token lifetime if it can't be determined via
        // introspection.
        'haai_refresh_token_lifetime_days' => env('DCACHE_HAAI_REFRESH_TOKEN_LIFETIME_DAYS', 90),
        'token_endpoint' => env('DCACHE_TOKEN_ENDPOINT', 'https://keycloak.desy.de/auth/realms/production/protocol/openid-connect/token'),
        // Keycloak realm URL used as the audience claim in the intermediate Helmholtz token.
        'keycloak_audience' => env('DCACHE_KEYCLOAK_AUDIENCE', 'https://keycloak.desy.de/auth/realms/production'),
        // Keycloak client credentials for the JWT Authorization Grant.
        'client_id' => env('DCACHE_TOKEN_EXCHANGE_CLIENT_ID'),
        'client_secret' => env('DCACHE_TOKEN_EXCHANGE_CLIENT_SECRET'),
    ],

    /*
     | Number of months until a UserDisk expires after the last access.
     */
    'expires_months' => env('USER_DISKS_EXPIRES_MONTHS', 6),

    /*
    | Number of weeks before expiration when a UserDisk is classified as "about
    | to expire".
    */
    'about_to_expire_weeks' => env('USER_DISKS_ABOUT_TO_EXPIRE_WEEKS', 4),

    /*
    | Number of weeks to wait after expiration before a UserDisk is actually
    | deleted.
    */
    'delete_grace_period_weeks' => env('USER_DISKS_DELETE_GRACE_PERIOD_WEEKS', 1),

    'notifications' => [
        /*
        | Set the way notifications for user disks are sent by default.
        |
        | Available are: "email", "web"
        */
        'default_settings' => 'email',

        /*
        | Choose whether users are allowed to change their notification settings.
        | If set to false the default settings will be used for all users.
        */
        'allow_user_settings' => true,
    ],
];
