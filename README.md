# Laravel Guardian Account

> Account pages for [Laravel Guardian](https://github.com/datalogix/laravel-guardian): the account page, e-mail change, data export and account deletion.

## Installation

```bash
composer require datalogix/laravel-guardian-account
```

Add the plugin to each fortress that has the pages, turning on those you want:

```php
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Datalogix\GuardianAccount\AccountPlugin;

Guardian::registerFortress(Fortress::make()->product()->default()->plugin(AccountPlugin::make(
    page: true,
    emailChange: true,
    dataExport: true,
    accountDeletion: true,
)));
```

Its options are the named arguments of `make()`. An option of a page, like `dataExportQueue`, turns that page on too. `AccountPlugin::get()` is the plugin of the current fortress, and `AccountPlugin::for($fortress)` the one of a given fortress. `configure()` changes its options later, with the same arguments: only those passed change.

The e-mail change, data export and deletion pages ask for the password to be confirmed first, so the fortress needs `passwordConfirmation()`, which every preset has. They are listed among the pages of a signed-in user, and use the signed-in layout of Guardian.

## Account page

A page listing the pages of a signed-in user, at `/account` (`AccountPlugin::get()->accountUrl()`): those of Guardian, of this plugin and of the other plugins (`Guardian::getSignedInPages()`).

```php
AccountPlugin::make(page: true)
```

While it is on, each page it lists links back to it, above its title, for a signed-in user. Its route and layout are `pageRouteAction`, `pageRouteSlug`, `pageRouteName` and `pageLayout`.

## E-mail change

A page where signed-in users change their e-mail, at `/account/email` (`AccountPlugin::get()->emailChangeUrl()`).

A link goes to the new address, and the e-mail only changes once it is opened: then it counts as verified, the old address is told by a [security event](#security-events) and an `EmailChanged` event is dispatched (with `fortress`, `user` and `previousEmail`). The link dies after `auth.verification.expire` minutes, or once the e-mail changes another way. It is sent in the queue of what expires within minutes (`guardian.queues.codes`). The page is open to users whose e-mail isn't verified yet, so a typo made at sign-up can be fixed.

## Data export

A page where signed-in users download what your application keeps about them, as JSON, at `/account/export` (`AccountPlugin::get()->dataExportUrl()`).

The file has the account (name, e-mail, login, when it was verified and created), and the sections the plugins add with `CollectingUserData`, like the account activity when it is installed, never a secret like a password. Each export records the `data_exported` [security event](#security-events) (`AccountEventRecorded`), kept in the account activity when it is installed.

Add the data of your application with `dataExportUsing`, or with a listener of `CollectingUserData` (`Datalogix\GuardianPluginKit\Events\CollectingUserData`):

```php
AccountPlugin::make(dataExportUsing: fn ($user, $fortress) => ['orders' => $user->orders->toArray()])

Event::listen(CollectingUserData::class, fn ($event) => $event->add('invoices', $event->user->invoices->toArray()));
```

To collect it yourself, like for a command: `app(\Datalogix\GuardianAccount\Support\Auth\DataExport::class)->collect($fortress, $user)`.

When that takes long, make the file in the queue (`guardian.queues.mail`): users get an e-mail, in the language of the request, with a link that works for 24 hours, only for them. The job is dropped if the account was deleted meanwhile, soft deleted included, or can no longer access the fortress. `guardian:prune` deletes the expired files, and the folders they leave empty. The file is kept on the `guardian-account.data_export.disk` disk (the default one without it), and `guardian-account.data_export.expire` sets the hours (`GUARDIAN_DATA_EXPORT_DISK`, `GUARDIAN_DATA_EXPORT_EXPIRE`):

```php
AccountPlugin::make(dataExportQueue: true)
```

When a user is deleted, its data exports go too.

## Account deletion

A page where signed-in users delete their account, at `/account/delete` (`AccountPlugin::get()->accountDeletionUrl()`). It asks for the login of the account to be typed.

The user is signed out, of every fortress in this browser, the model deleted, what Guardian keeps about it forgotten, and the `account_deleted` [security event](#security-events) tells its e-mail. `AccountDeleting` and `AccountDeleted` are dispatched, to delete the data of your application too. `AccountDeleting` is dispatched in the transaction that deletes the user: if deleting fails, what its listeners deleted in the database comes back. To anonymize instead of deleting, or to delete it another way:

```php
AccountPlugin::make(accountDeletionUsing: fn ($user) => $user->anonymize())
```

When the user is still there afterwards, anonymized, its other browsers are signed out too: the password is replaced, the "remember me" token cleared, and the plugins end what they keep about its sessions (`RevokingAccess` with `everywhere`).

## Security events

The e-mail change, its request, the data export and the deletion record their account event (`AccountPageEvent`, dispatched with `AccountEventRecorded`), kept in the account activity when it is installed, the request and the deletion only when asked for (they are not recommended).

`email_changed`, `data_exported` and `account_deleted` are security events, ones that change the security of the account: a plugin sending security events tells the user of them, by e-mail to users with one. `email_changed` goes to the old address (its `mailTo`, with `previous_email` in its details; a first address is only kept, with `tellUser: false`), and `account_deleted` to the address the account had (its `mailTo`). `email_changed` and `account_deleted` ask to contact you instead of resetting the password: there is no password left to reset, or the reset link would go to the new address. Turn one off there, by its case or its value.

## Pages

| Option | Key | Livewire component | Inertia page |
| --- | --- | --- | --- |
| `page` | `account` | `Account` | `Guardian/Account` |
| `emailChange` | `change-email` | `ChangeEmail` | `Guardian/ChangeEmail` |
| `dataExport` | `data-export` | `DataExport` | `Guardian/DataExport` |
| `accountDeletion` | `delete-account` | `DeleteAccount` | `Guardian/DeleteAccount` |

Their route, response, limit and layout are the options with their prefix: `emailChangeRouteAction`, `emailChangeRouteSlug`, `emailChangeRouteName`, `emailChangeResponse`, `emailChangeMaxAttempts` and `emailChangeLayout`, and so on (`page` has only `pageRouteAction`, `pageRouteSlug`, `pageRouteName` and `pageLayout`, `accountDeletion` no `MaxAttempts`). The e-mail change has the cap per IP of the sign-up, 10 times its own limit.

## Notifications

Bind a subclass of your own, keeping the names of the parameters of the constructor:

| Notification | Constructor |
| --- | --- |
| `EmailChangeNotification` | `$url`, `$minutes` |
| `DataExportReadyNotification` | `$url`, `$hours` |

```php
use Datalogix\GuardianAccount\Notifications\EmailChangeNotification;

$this->app->bind(EmailChangeNotification::class, AcmeEmailChange::class);
```

## Publishing

The plugin publishes with the tags of Guardian, so publishing those of Guardian brings its files too: `guardian-views` (Livewire views), `guardian-inertia-vue` and `guardian-inertia-react` (Inertia pages, with the `BackToAccount` slot). Its config and translations have tags of their own:

```bash
php artisan vendor:publish --tag=guardian-account-config
php artisan vendor:publish --tag=guardian-account-lang
```

The translations go to `lang/vendor/guardian-account`. It ships a Brazilian Portuguese one.

## Testing

```bash
composer test
```

During development, the core is installed from `../laravel-guardian` through a path repository.
