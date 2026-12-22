<?php

return [

    /*
    |--------------------------------------------------------------------------
    | On or off
    |--------------------------------------------------------------------------
    |
    | The tag is printed only when this is true and a key is set. Turn it off
    | for local and testing environments, or leave it on and let the key
    | decide: no key, no tag.
    |
    */

    'enabled' => (bool) env('RESOLVENA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | The workspace
    |--------------------------------------------------------------------------
    |
    | Both come from Settings → Install in your resolvena workspace. The key is
    | public — it is on every page. The identity secret is not: it signs the
    | signed-in user on this server, and must never reach a browser. Keep it
    | in .env, not in this file.
    |
    */

    'key' => env('RESOLVENA_KEY'),

    'secret' => env('RESOLVENA_IDENTITY_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | The messenger
    |--------------------------------------------------------------------------
    |
    | locale:    'fa' or 'en'. Null follows the app's locale — Persian for
    |            a locale starting with "fa", English for anything else.
    | theme:     'light' or 'dark'. Null lets the messenger match the page.
    | alignment: 'right' or 'left' — which bottom corner the launcher sits in.
    |
    */

    'locale' => env('RESOLVENA_LOCALE'),

    'theme' => env('RESOLVENA_THEME'),

    'alignment' => env('RESOLVENA_ALIGNMENT', 'right'),

    /*
    |--------------------------------------------------------------------------
    | Signed-in users
    |--------------------------------------------------------------------------
    |
    | When on, the tag carries the authenticated user's identity. With a
    | secret, the default is an HS256 JWT (`data-user-token`) that proves
    | the id and the profile fields inside it. Set signature to `hmac` to
    | keep the older handoff, which signs only the id. `token_ttl` is how
    | long a JWT lives, in seconds: 3600 by default, never more than 86400.
    | `guard` picks which guard to ask; null is the default one.
    | Resolvena::identifyUsing() in a service provider changes what is sent.
    |
    */

    'identify' => (bool) env('RESOLVENA_IDENTIFY', true),

    'guard' => env('RESOLVENA_GUARD'),

    'signature' => env('RESOLVENA_SIGNATURE', 'jwt'),

    'token_ttl' => (int) env('RESOLVENA_TOKEN_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | The service
    |--------------------------------------------------------------------------
    |
    | Only for a self-hosted resolvena. The messenger is loaded from here and
    | talks to the API under it.
    |
    */

    'origin' => env('RESOLVENA_ORIGIN', 'https://resolvena.com'),

];
