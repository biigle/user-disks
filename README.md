# BIIGLE User Disks Module

[![Test status](https://github.com/biigle/user-disks/workflows/Tests/badge.svg)](https://github.com/biigle/user-disks/actions?query=workflow%3ATests)

This is a BIIGLE module that offers private storage disks for users.

## Configuration

This module supports `s3`, `azure`, `webdav`, [`elements`](https://elements.tv), [`dcache`](https://hifis-storage.desy.de) and [`aruna`](https://aruna-engine.org) storage disks but by default only S3 is enabled. Configure the enabled storage disk types as a comma-separated list with the `USER_DISKS_TYPES` environment variable (e.g. `s3,webdav`).

### Required Configuration by Disk Type

Different storage disk types require additional packages to be installed:

- **S3**: No additional packages required (included by default)
- **Azure**: Requires `biigle/laravel-azure-storage`
   ```bash
  composer require biigle/laravel-azure-storage
  ```
- **WebDAV**: Requires `biigle/laravel-webdav`
  ```bash
  composer require biigle/laravel-webdav
  ```
- **Elements**: Requires `biigle/laravel-elements-storage`
  ```bash
  composer require biigle/laravel-elements-storage
  ```
- **dCache**: Requires both `biigle/laravel-dcache` and `biigle/laravel-socialite-haai`
  ```bash
  composer require biigle/laravel-dcache biigle/laravel-socialite-haai
  ```
  Follow the installation instructions of [`biigle/laravel-socialite-haai`](https://github.com/biigle/laravel-socialite-haai) in case it wasn't set up already (e.g via `biigle/auth-haai`). In addition, you have to add the `DCACHE_TOKEN_EXCHANGE_CLIENT_ID` and `DCACHE_TOKEN_EXCHANGE_CLIENT_SECRET` variables to the `.env` file. These are the OIDC credentials for the dCache Keycloak.

  A dCache token is obtained in two steps: first the HAAI access token of the user is exchanged for a token addressed to the dCache Keycloak at the Helmholtz AAI token endpoint (using the HAAI client credentials of `services.haai`, i.e. the ones configured for `biigle/laravel-socialite-haai`), then this token is presented to the dCache Keycloak in a JWT authorization grant to obtain the actual dCache access token (using the credentials mentioned above). The JWT authorization grant issues no refresh token, so BIIGLE stores the HAAI refresh token of the user (requested with the `offline_access` scope) and runs both steps again whenever a new dCache access token is required. The HAAI refresh token has a fixed lifetime (determined via token introspection) which is used as the expiration date of the storage disk. When users extend the disk, they are asked to re-authenticate with HAAI to get a new refresh token for the disk. The endpoints of this flow have sensible defaults but can be overridden with these optional environment variables:

  - `DCACHE_HELMHOLTZ_TOKEN_ENDPOINT`: Token endpoint of the Helmholtz AAI used for the first step and for HAAI token refreshes.
  - `DCACHE_HELMHOLTZ_INTROSPECTION_ENDPOINT`: Introspection endpoint of the Helmholtz AAI used to determine the expiration date of the HAAI refresh token.
  - `DCACHE_HAAI_REFRESH_TOKEN_LIFETIME_DAYS`: Fallback lifetime of the HAAI refresh token in days if the introspection fails (default: 90).
  - `DCACHE_TOKEN_ENDPOINT`: Token endpoint of the dCache Keycloak used for the second step.
  - `DCACHE_KEYCLOAK_AUDIENCE`: Audience requested in the first step. This must match the dCache Keycloak realm URL, otherwise Keycloak rejects the token in the second step.
- **Aruna**: No additional packages required (included by default but disabled)

Install only the packages for the disk types you plan to enable.

## Installation

1. Run `composer require biigle/user-disks`.
2. Add `Biigle\Modules\UserDisks\UserDisksServiceProvider::class` to the `providers` array in `config/app.php`.
3. Run `php artisan vendor:publish --tag=public` to refresh the public assets of the modules. Do this for every update of this module.
4. Run `php artisan migrate` to create the new database tables.

## Developing

Take a look at the [development guide](https://github.com/biigle/core/blob/master/DEVELOPING.md) of the core repository to get started with the development setup.

Want to develop a new module? Head over to the [biigle/module](https://github.com/biigle/module) template repository.

## Contributions and bug reports

Contributions to BIIGLE are always welcome. Check out the [contribution guide](https://github.com/biigle/core/blob/master/CONTRIBUTING.md) to get started.
