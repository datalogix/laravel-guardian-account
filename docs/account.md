# Account pages

Account pages for Laravel Guardian: the account page, profile, password update and e-mail change. The data export and the account deletion come with the [privacy plugin](https://github.com/datalogix/laravel-guardian-privacy/blob/main/docs/privacy.md).

## Installation

```bash
composer require datalogix/laravel-guardian-account
```

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;

Guardian::registerFortress(Fortress::make()->product()->default()->plugin(AccountPlugin::make(
    account: true,
    profile: true,
    changeEmail: true,
)));
```

Only the password update is on by default. Run `php artisan migrate` once the e-mail change, or the language, time zone or photo of the profile, is on: they add columns to the users table. The e-mail change needs `passwordConfirmation()`, which every preset has.

## Account page

`account: true` adds `/account`, a page listing the pages of a logged-in user, those of the other plugins too. Each of them then links back to it.

## Profile

`profile: true` adds `/account/profile`, where users change their name. These options add more, and turn the page on too:

```php
AccountPlugin::make(
    profileLocales: ['en' => 'English', 'pt_BR' => 'Português'],
    profileTimezone: true,
    profileAvatar: true,
)
```

- **Language**: applied on the routes of the fortress. Add `AccountPlugin::get()->getProfileLocaleMiddleware()` to your own routes. For the e-mails to follow it, implement Laravel's `HasLocalePreference` on the model, returning `$this->locale`. A language no longer in `profileLocales` falls back to the default.
- **Time zone**: the times Guardian and its plugins show follow it. Read it with `AccountPlugin::get()->getProfileTimezoneOf($user)`.
- **Photo**: PNG, JPEG or WebP, up to 1 MB. Its disk must give it a public URL: run `php artisan storage:link` for the default one. Show it with `AccountPlugin::get()->getProfileAvatarUrl($user)`. Replacing or removing it deletes the file, and so does deleting the user, but not soft deleting it.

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

Show the inputs in the `profile.fields` slot, under `fields.{name}`. With Livewire:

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

`/account/password` asks for the current password and the new one. It logs the other sessions out and dispatches `PasswordChanged` of Guardian.

The current password isn't asked for within 10 minutes of confirming another way, like with a passkey (`Guardian::markPasswordConfirmed(method: 'passkey')`), and for one change. That is how users who never had a password choose one.

## E-mail change

`changeEmail: true` adds `/account/email`. It asks for the password first, then sends a link to the new address. The e-mail changes, verified, only once the link is opened by the logged-in user. The link works for `auth.verification.expire` minutes (60). Users whose e-mail isn't verified yet can use the page too, to fix a typo.

The old address is told of the change by a [security event](#account-events), when a plugin sends them, like the [notifications plugin](https://github.com/datalogix/laravel-guardian-notifications/blob/main/docs/notifications.md). The alert has a link that undoes the change for 7 days:

- It opens a page that asks before undoing. Undoing gives the account its old e-mail back, verified, logs every session out, and sends the user to choose a new password.
- **While the link works, the e-mail can't be changed again**, so an attacker can't disable it with a second change.
- An old address that was never verified gets the alert without the link: it may belong to someone else. This is for models implementing `MustVerifyEmail`; without it, every old address gets the link.
- `changeEmailUndoDays: false` turns undoing off.

## Options

| Option                | Default | Description                                                     |
| --------------------- | ------- | --------------------------------------------------------------- |
| `account`             | off     | The page listing the others                                     |
| `profile`             | off     | The profile. Any `profile*` option turns it on, even as `false` |
| `profileLocales`      | none    | The languages offered, by code                                  |
| `profileTimezone`     | `false` | Offers the time zone                                            |
| `profileAvatar`       | `false` | Offers the photo                                                |
| `profileRules`        | none    | The rules of your own fields                                    |
| `profileUsing`        | none    | Saves your own fields                                           |
| `updatePassword`      | `true`  | The password update                                             |
| `changeEmail`         | off     | The e-mail change                                               |
| `changeEmailUndoDays` | `7`     | How long it can be undone, or `false`. Doesn't turn the page on |

The pages also take `accountRouteSlug`, `profileLayout`...: see [the options of a page](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#the-options-of-a-page). `account` has no `Response` nor `MaxAttempts`, and the undo page has no options. `MaxAttempts` is per user:

- `profileMaxAttempts`: 10 a minute.
- `updatePasswordMaxAttempts`: 5 a minute.
- `changeEmailMaxAttempts`: 5 an hour, and 10 times that per IP address.

| Config (`guardian-account`)       | Default                   | Description                                                      |
| --------------------------------- | ------------------------- | ---------------------------------------------------------------- |
| `columns.locale`                  | `locale`                  | Column of the language. Don't rename the columns after migrating |
| `columns.timezone`                | `timezone`                | Column of the time zone                                          |
| `columns.avatar_path`             | `avatar_path`             | Column of the path of the photo                                  |
| `columns.email_change_undo_until` | `email_change_undo_until` | Column of until when the e-mail change can be undone             |
| `profile.avatar_disk`             | `null`                    | Disk of the photos, `public` if `null` (`GUARDIAN_AVATAR_DISK`)  |
| `profile.avatar_directory`        | `avatars`                 | Their directory. Only files under it are read or deleted         |
| `profile.avatar_max_size`         | `1024`                    | The largest photo, in KB (`GUARDIAN_AVATAR_MAX_SIZE`)            |

## Pages

| Key                 | Livewire component | Inertia page               |
| ------------------- | ------------------ | -------------------------- |
| `account`           | `Account`          | `Guardian/Account`         |
| `profile`           | `Profile`          | `Guardian/Profile`         |
| `update-password`   | `UpdatePassword`   | `Guardian/UpdatePassword`  |
| `change-email`      | `ChangeEmail`      | `Guardian/ChangeEmail`     |
| `undo-email-change` | `UndoEmailChange`  | `Guardian/UndoEmailChange` |

`AccountPlugin::get()` gives their URLs: `getAccountUrl()`, `getProfileUrl()`, `getUpdatePasswordUrl()` and `getChangeEmailUrl()`.

## Events

`EmailChanged` is dispatched when the e-mail changes and when the change is undone, with the `fortress`, the `user` and the `previousEmail`.

### Account events

| `AccountPageEvent`       | Security event | Details                                                                               |
| ------------------------ | -------------- | ------------------------------------------------------------------------------------- |
| `email_change_requested` | No             | Kept in the activity only when asked for                                              |
| `email_changed`          | Yes            | `previous_email` and `undo_url`. Goes to the old address. A first e-mail is only kept |
| `email_change_undone`    | Yes            | `changed_to`. Goes to the address given back                                          |
| `profile_updated`        | No             | `fields`, the names of those that changed                                             |

## Notifications

| Notification              | Constructor        | Queue                   |
| ------------------------- | ------------------ | ----------------------- |
| `EmailChangeNotification` | `$url`, `$minutes` | `guardian.queues.codes` |

See [changing a notification](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#changing-a-notification).

## Documentation

- [Using a plugin](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#using-a-plugin)
- [Publishing](https://github.com/datalogix/laravel-guardian/blob/main/docs/plugins.md#publishing): the tags of this plugin are `guardian-account-config` and `guardian-account-lang`.
