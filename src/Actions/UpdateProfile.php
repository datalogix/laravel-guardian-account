<?php

namespace Datalogix\GuardianAccount\Actions;

use Datalogix\Guardian\Actions\Concerns\HasRateLimiter;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Database\UserAttributes;
use Datalogix\GuardianAccount\AccountPlugin;
use Datalogix\GuardianAccount\Enums\AccountPageEvent;
use Datalogix\GuardianAccount\Exceptions\ProfileException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * The name, the language, the time zone and the photo the fortress offers, and the fields of the application
 * under `fields`: saved by `profileUsing`, or as attributes of the user without it. A new photo comes as
 * `avatar` (an uploaded file), and `remove_avatar` takes the current one away.
 */
class UpdateProfile
{
    use HasRateLimiter;

    /**
     * @param  array<string, mixed>  $data
     * @return bool Whether the language changed, so the page comes again in the new one.
     */
    public function __invoke(Model $user, array $data = []): bool
    {
        $plugin = AccountPlugin::get();

        $this->reserveAttempt(
            $this->throttleKey($this->userKey($user), includeIp: false),
            $plugin->getProfileFeature()->getMaxAttempts(),
            fn (int $seconds): never => throw ProfileException::rateLimited($seconds),
        );

        $attributes = ['name' => (string) ($data['name'] ?? '')];

        if ($plugin->getProfileLocales() !== []) {
            $attributes[$plugin->profileLocaleColumn()] = $data['locale'] ?? null;
        }

        if ($plugin->profileHasTimezone()) {
            $attributes[$plugin->profileTimezoneColumn()] = $data['timezone'] ?? null;
        }

        $previousAvatar = AccountPlugin::profileAvatarPathOf($user);
        $newAvatar = $plugin->profileHasAvatar() && ($data['avatar'] ?? null) instanceof UploadedFile
            ? $data['avatar']->store(AccountPlugin::profileAvatarDirectory(), AccountPlugin::profileAvatarDisk())
            : null;

        if ($newAvatar === false) {
            throw ProfileException::avatarNotStored();
        }

        if ($newAvatar !== null || ($plugin->profileHasAvatar() && (bool) ($data['remove_avatar'] ?? false))) {
            $attributes[AccountPlugin::profileAvatarColumn()] = $newAvatar;
        }

        $fields = array_intersect_key((array) ($data['fields'] ?? []), array_flip($plugin->getProfileFields($user)));
        $before = $this->current($user, [...array_keys($attributes), ...array_keys($fields)]);

        try {
            $this->save($user, $attributes, $fields);
        } catch (Throwable $exception) {
            // Nobody points to it.
            if ($newAvatar !== null) {
                Storage::disk(AccountPlugin::profileAvatarDisk())->delete($newAvatar);
            }

            throw $exception;
        }

        // Once nobody points to it any more.
        if ($previousAvatar !== null && array_key_exists(AccountPlugin::profileAvatarColumn(), $attributes)) {
            Storage::disk(AccountPlugin::profileAvatarDisk())->delete($previousAvatar);
        }

        $after = $this->current($user, array_keys($before));
        $changed = array_values(array_filter(array_keys($before), fn (string $key): bool => ! $this->isSame($before[$key], $after[$key])));

        if ($changed !== []) {
            Guardian::recordAccountEvent($user, AccountPageEvent::ProfileUpdated, ['fields' => $changed]);
        }

        $localeChanged = $plugin->getProfileLocales() !== [] && in_array($plugin->profileLocaleColumn(), $changed, true);

        // The message of the response goes out in the language just chosen.
        if ($localeChanged && ($locale = $plugin->getProfileLocaleOf($user)) !== null) {
            app()->setLocale($locale);
        }

        return $localeChanged;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $fields
     */
    protected function save(Model $user, array $attributes, array $fields): void
    {
        $plugin = AccountPlugin::get();

        Guardian::wrapInDatabaseTransaction(function () use ($user, $attributes, $fields, $plugin): void {
            $user->forceFill($attributes);

            $using = $plugin->getProfileUsing();

            if ($using instanceof \Closure) {
                $using($user, $fields, Guardian::getCurrentOrDefaultFortress());
            } else {
                $user->forceFill($fields);
            }

            $user->save();
        });
    }

    /**
     * The values may be cast, like to an enum, an array or a date.
     */
    protected function isSame(mixed $before, mixed $after): bool
    {
        return match (true) {
            is_object($before) && is_object($after) => $before == $after,
            is_scalar($before ?? '') && is_scalar($after ?? '') => (string) $before === (string) $after,
            default => $before === $after,
        };
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, mixed>
     */
    protected function current(Model $user, array $keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $values[$key] = UserAttributes::get($user, $key);
        }

        return $values;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $plugin = AccountPlugin::get();
        $user = Guardian::user();
        $rules = ['name' => ['required', 'string', 'max:255']];

        if ($plugin->getProfileLocales() !== []) {
            $rules['locale'] = ['nullable', 'string', Rule::in(array_keys($plugin->getProfileLocales()))];
        }

        if ($plugin->profileHasTimezone()) {
            $rules['timezone'] = ['nullable', 'string', 'timezone:all'];
        }

        if ($plugin->profileHasAvatar()) {
            // Not SVG: it can carry scripts.
            $rules['avatar'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.AccountPlugin::profileAvatarMaxSize()];
            $rules['remove_avatar'] = ['nullable', 'boolean'];
        }

        foreach ($user instanceof Model ? $plugin->getProfileRules($user) : [] as $field => $fieldRules) {
            $rules["fields.{$field}"] = $fieldRules;
        }

        return $rules;
    }
}
