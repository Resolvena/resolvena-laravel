# Security

## Reporting a vulnerability

Please **do not open a public issue** for a security problem.

Email **security@resolvena.com** with what you found, how to reproduce it, and what you think the impact is. You will get an acknowledgement within two working days and a fix or a plan within a week for anything confirmed.

## What is in scope

- This package: the tag it prints, how attribute values are escaped, and how the signed-in user is signed (JWT by default, HMAC when configured).

The messenger itself, the Resolvena API and resolvena.com are covered by the same address but are not in this repository.

## What the package holds and does

- It reads the workspace key and the identity secret from the app's config, and prints one `<script>` tag from the configured origin (resolvena.com unless set otherwise). With a secret, the default is an HS256 JWT of the signed-in user's id and profile (`data-user-token`); HMAC of the id remains available. Signing happens in PHP on the server. The secret itself never reaches the browser and is never printed.
- Every attribute value is HTML-escaped; a user's name cannot break out of the tag.
- It makes no HTTP requests of its own.

## Supported versions

The latest release receives security fixes.
