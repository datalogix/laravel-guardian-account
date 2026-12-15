## Laravel Guardian Account

`datalogix/laravel-guardian-account` adds account pages to a Guardian fortress: the account page, profile, password update and e-mail change (data export and account deletion are in `laravel-guardian-privacy`).

- Add it per fortress with `->plugin(AccountPlugin::make(...))`. The password update (`/account/password`) is on unless `updatePassword: false`; `account`, `profile` and `changeEmail` are off until turned on, and an option of a page (like `profileTimezone`) turns that page on too.
- Profile options: `profileLocales`, `profileTimezone`, `profileAvatar`, `profileRules` and `profileUsing` for fields of the application. The profile options and the e-mail change add columns to the users table: run `php artisan migrate` once they are on.
- The language chosen in the profile applies on the fortress's routes; add `AccountPlugin::get()->getProfileLocaleMiddleware()` to the application's own routes.
- The fortress needs `passwordConfirmation()` (every preset has it) for the e-mail change.
- URLs: `AccountPlugin::get()->getAccountUrl()`, `getProfileUrl()`, `getUpdatePasswordUrl()`, `getChangeEmailUrl()`. Options of each page are prefixed by its key (`profileRouteSlug`, `updatePasswordMaxAttempts`...); see https://github.com/datalogix/laravel-guardian-account/blob/main/docs/account.md.

@verbatim
```php
use Datalogix\GuardianAccount\AccountPlugin;

Fortress::make()->product()->default()->plugin(AccountPlugin::make(account: true, profile: true, changeEmail: true));
```
@endverbatim
