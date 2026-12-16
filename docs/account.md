# Account pages

> Account pages for [Laravel Guardian](https://github.com/datalogix/laravel-guardian): the account page, profile, password update and e-mail change. The data export and the account deletion come with the [privacy plugin](https://github.com/datalogix/laravel-guardian-privacy/blob/main/docs/privacy.md).

## Installation

```bash
composer require datalogix/laravel-guardian-account
```

```php
use Datalogix\GuardianAccount\AccountPlugin;

Fortress::make()->product()->default()->plugin(AccountPlugin::make());
```

Only the password update is on by default. Run `php artisan migrate` once the e-mail change (unless `changeEmailUndoDays: false`), or the language, time zone or photo of the profile, is on: they add columns to the users table.

- The e-mail change needs `passwordConfirmation()` on the fortress, which every preset has. Without it, validating the fortresses throws a `PasswordConfirmationConfigurationException`.
- It also needs something sending the `email_changed` [account event](#account-events) to the old address, like the [notifications plugin](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md). With no listener of `AccountEventRecorded` at all, validating the fortresses throws an `AccountConfigurationException`. Any listener counts, a plugin only keeping the events too: check that the one you have sends `email_changed`.
- Undoing it needs `passwordReset()` on the fortress, which every preset has too, as [undoing](#e-mail-change) replaces the password. Without it, validating the fortresses throws an `AccountConfigurationException`, unless `changeEmailUndoDays: false`.

## Account page

`account: true` adds a page listing the pages of a logged-in user, those of the other plugins too. Each of them then links back to it.

## Profile

`profile: true` adds a page where users change their name. These options add more, and turn the page on too:

```php
AccountPlugin::make(
    profileLocales: ['en' => 'English', 'pt_BR' => 'Português'],
    profileTimezone: true,
    profileAvatar: true,
)
```

- **Language**: applied on the routes of the fortress. Add `AccountPlugin::get()->getProfileLocaleMiddleware()` to your own routes. For the e-mails to follow it, implement Laravel's `HasLocalePreference` on the model, returning `$this->locale`. A language no longer in `profileLocales` falls back to the default.
- **Time zone**: the times Guardian and its plugins show follow it. Read it with `AccountPlugin::get()->getProfileTimezoneOf($user)`.
- **Photo**: PNG, JPEG or WebP, up to `profile.avatar_max_size` KB (1024). Its disk must give it a public URL: run `php artisan storage:link` for the default one. Show it with `AccountPlugin::get()->getProfileAvatarUrl($user)`. Replacing or removing it deletes the file, and so does [deleting the user](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#deleted-users).

Saving the profile doesn't ask for the password. The data export of the privacy plugin includes the profile.

### Fields of your own

`profileRules` gives the rules of your fields, by name. They are saved as attributes of the user, or by `profileUsing`, called before the user is saved:

```php
AccountPlugin::make(
    profileRules: fn ($user, $fortress) => ['phone' => ['nullable', 'string', 'max:20']],
    profileUsing: fn ($user, array $fields, $fortress) => $user->forceFill(['phone' => $fields['phone']]),
)
```

The attributes may be cast, like to an enum or an array. Rules may also be of what is inside a field, like `tags.*` or `address.city`. The whole field is then saved with what was validated, so give a rule to each key you want to keep.

Show the inputs in the `profile.fields` [slot](https://github.com/datalogix/laravel-guardian/blob/main/docs/writing-plugins.md#features-and-pages), under `fields.{name}`. With Livewire:

```php
$fortress->slot('profile.fields', 'phone', livewire: 'profile.phone');
```

```blade
<tk:input wire:model="fields.phone" label="Phone" name="fields.phone" />
```

With Inertia, a component of the `slots` folder uses the form of the page, with `inject(profileFormKey)` in Vue or `useProfileForm()` in React, both from `../components/profileForm`:

```vue
<script setup lang="ts">
import { inject } from "vue";
import { profileFormKey } from "../components/profileForm";

const form = inject(profileFormKey)!;
</script>

<template>
    <input v-model="form.fields.phone" name="phone" />
</template>
```

## Password update

The page asks for the current password and the new one. It logs the other sessions out, dispatches `PasswordChanged` of Guardian and records its `password_changed` [security event](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#security-events).

Users who registered another way, like with a provider, never knew their password: with a password reset on the fortress, they choose one with "Forgot your password?". The page always asks for the current password then, even right after confirming another way, as nothing tells whether the user ever chose one, and a provider whose session is still open in the browser must not stand for it.

In a fortress without a password reset, the current password isn't asked for within 10 minutes of confirming another way, like with a passkey (`Guardian::markPasswordConfirmed(method: 'passkey')`), and for one change. That is how users who never had a password choose one there, but also lets whoever confirms that way, on an unlocked computer, replace a password the user has.

## E-mail change

`changeEmail: true` adds a page that asks for the password first, then sends a link to the new address. The e-mail changes, verified, only once the link is opened by the logged-in user. The link works for `auth.verification.expire` minutes (60). Users whose e-mail isn't verified yet can use the page too, to fix a typo.

The old address is told of the change by the `email_changed` [account event](#account-events), sent by a plugin like the notifications plugin (see [installation](#installation)), with a link that undoes the change for `changeEmailUndoDays` (3):

- It opens a page that asks before undoing, without the password. Undoing gives the account its old e-mail back, verified, logs it out everywhere (`logged_out_everywhere`), replaces the password with a random one nobody knows, and sends the user to the forgot-password page to choose a new one. Whoever changed the e-mail may know the password: they can't log in with it again. The new password is stored with the `savingPassword()` hooks of the plugins (reason `undo-email-change`), but without the rules of a new password, nor `PasswordChanged` or `password_changed`: `email_change_undone` tells it.
- **While the link works, the e-mail can't be changed again**, so an attacker can't disable it with a second change. Once undone, it can't be changed again for another `changeEmailUndoDays`, even after a password reset, in case the attacker still logs in another way.
- An old address that was never verified gets the alert without the link: it may belong to someone else. This is for models implementing `MustVerifyEmail`; without it, every old address gets the link.
- `changeEmailUndoDays: false` turns undoing off.

## Options

| Option                | Default | Description                                                                         |
| --------------------- | ------- | ----------------------------------------------------------------------------------- |
| `account`             | `false` | The [account page](#account-page)                                                   |
| `profile`             | `false` | The [profile](#profile). Any of the five options below turns it on, even as `false` |
| `profileLocales`      | none    | The languages offered, by code                                                      |
| `profileTimezone`     | `false` | Offers the time zone                                                                |
| `profileAvatar`       | `false` | Offers the photo                                                                    |
| `profileRules`        | none    | The rules of [your own fields](#fields-of-your-own)                                 |
| `profileUsing`        | none    | Saves your own fields                                                               |
| `updatePassword`      | `true`  | The [password update](#password-update)                                             |
| `changeEmail`         | `false` | The [e-mail change](#e-mail-change)                                                 |
| `changeEmailUndoDays` | `3`     | How long it can be undone, or `false`. Doesn't turn the page on                     |

The pages also take the options starting with `account`, `profile`, `updatePassword` and `changeEmail`: see [the options of a page](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#the-options-of-a-page). `account` has no `Response` nor `MaxAttempts`, and the undo page has no options. `MaxAttempts` is per user:

- `profileMaxAttempts`: `10` a minute.
- `updatePasswordMaxAttempts`: `5` a minute.
- `changeEmailMaxAttempts`: `5` an hour, and 10 times that per IP address.

## Pages

Each page is listed in the [pages of a logged-in user](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#pages-of-a-logged-in-user), but the account page and the undo page:

| Key                 | Path                  | Route name                | Menu                  | URL                                     |
| ------------------- | --------------------- | ------------------------- | --------------------- | --------------------------------------- |
| `account`           | `/account`            | `auth.account`            | none                  | `AccountPlugin::get()->getAccountUrl()` |
| `profile`           | `/account/profile`    | `auth.account.profile`    | "Profile", 5          | `getProfileUrl()`                       |
| `update-password`   | `/account/password`   | `auth.account.password`   | "Update password", 10 | `getUpdatePasswordUrl()`                |
| `change-email`      | `/account/email`      | `auth.account.email`      | "Change e-mail", 20   | `getChangeEmailUrl()`                   |
| `undo-email-change` | `/account/email/undo` | `auth.account.email.undo` | none                  | the link of the alert                   |

- The link sent to the new address opens `/account/email/verify` (`auth.account.email.verify`).
- The undo page is open to whoever has the link, logged in or not.
- With the account page on, the `account` slot of `*.top` shows a link back to it on the pages it lists (the `guardian::back-to-account` view, or the `BackToAccount` component of the `slots` folder with Inertia). The pages also get the `accountUrl` prop.
- The profile has the `profile.fields` slot, for [your own fields](#fields-of-your-own).

The Livewire components are `Account`, `Profile`, `UpdatePassword`, `ChangeEmail` and `UndoEmailChange`; the Inertia pages, `Guardian/` and the same name.

## Events

`EmailChanged` is dispatched when the e-mail changes and when the change is undone, with the `fortress`, the `user` and the `previousEmail`.

## Account events

| Value                    | Case                                     | Security event | Details                                                             |
| ------------------------ | ---------------------------------------- | -------------- | ------------------------------------------------------------------- |
| `email_change_requested` | `AccountPageEvent::EmailChangeRequested` | No             |                                                                     |
| `email_changed`          | `AccountPageEvent::EmailChanged`         | Yes            | `previous_email` and `undo_url`. Goes to the old address (`mailTo`) |
| `email_change_undone`    | `AccountPageEvent::EmailChangeUndone`    | Yes            | `changed_to`. Goes to the address given back                        |
| `profile_updated`        | `AccountPageEvent::ProfileUpdated`       | No             | `fields`, the names of those that changed                           |

All are [kept by default](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#account-events) but `email_change_requested`, and both [security events](https://github.com/datalogix/laravel-guardian/blob/main/docs/users.md#security-events) are sent by default. When the account had no e-mail before, `email_changed` is recorded with `notifyUser: false`. The [notifications plugin](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md) sends them to the user.

## Notifications

| Notification              | Sent when                                         | Constructor        | Queue                   |
| ------------------------- | ------------------------------------------------- | ------------------ | ----------------------- |
| `EmailChangeNotification` | An e-mail change is asked for, to the new address | `$url`, `$minutes` | `guardian.queues.codes` |

The queues are in [the configuration of Guardian](https://github.com/datalogix/laravel-guardian/blob/main/docs/fortresses.md#configuration). See [changing a notification](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#changing-a-notification).

## Configuration

| Key                               | Default                   |                                                                 |
| --------------------------------- | ------------------------- | --------------------------------------------------------------- |
| `columns.locale`                  | `locale`                  | Column of the language                                          |
| `columns.timezone`                | `timezone`                | Column of the time zone                                         |
| `columns.avatar_path`             | `avatar_path`             | Column of the path of the photo                                 |
| `columns.email_change_undo_until` | `email_change_undo_until` | Column of until when the e-mail can't change again              |
| `profile.avatar_disk`             | `null`                    | Disk of the photos, `public` if `null` (`GUARDIAN_AVATAR_DISK`) |
| `profile.avatar_directory`        | `avatars`                 | Their directory. Only files under it are read or deleted        |
| `profile.avatar_max_size`         | `1024`                    | The largest photo, in KB (`GUARDIAN_AVATAR_MAX_SIZE`)           |

Don't rename the columns after migrating: the rollback reads these names.

## Publishing

It publishes with [the tags of Guardian](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#publishing), plus `guardian-account-config` and `guardian-account-lang`.
