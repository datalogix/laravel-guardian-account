<?php

namespace Datalogix\GuardianAccount\Support\Auth;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The exports made in the queue, kept until they expire, downloaded or not: `guardian:prune` deletes them.
 * Each one lives in a folder named after its user, so a link only opens the file of whoever is signed in.
 */
class DataExportFiles
{
    public const FOLDER = 'guardian/exports';

    public function store(Model $user, array $data): string
    {
        $id = (string) Str::uuid();

        $this->disk()->put($this->path($user, $id), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $id;
    }

    public function find(Model $user, string $id): ?string
    {
        return Str::isUuid($id) && $this->disk()->exists($this->path($user, $id)) ? $this->path($user, $id) : null;
    }

    public function disk(): Filesystem
    {
        return Storage::disk(config('guardian-account.data_export.disk'));
    }

    public static function expireHours(): int
    {
        return max(1, (int) (config('guardian-account.data_export.expire') ?? 24));
    }

    public function prune(): int
    {
        $cutoff = now()->subHours(static::expireHours())->getTimestamp();
        $deleted = 0;

        foreach ($this->disk()->allFiles(static::FOLDER) as $file) {
            if ($this->disk()->lastModified($file) < $cutoff) {
                $this->disk()->delete($file);
                $deleted++;
            }
        }

        // A folder per user ever exported: left empty, they would pile up.
        foreach ($this->disk()->directories(static::FOLDER) as $folder) {
            if ($this->disk()->allFiles($folder) === []) {
                $this->disk()->deleteDirectory($folder);
            }
        }

        return $deleted;
    }

    public function forget(Model $user): void
    {
        $this->disk()->deleteDirectory($this->folder($user));
    }

    protected function path(Model $user, string $id): string
    {
        return $this->folder($user)."/{$id}.json";
    }

    protected function folder(Model $user): string
    {
        $owner = hash_hmac('sha256', $user->getMorphClass().'|'.$user->getAuthIdentifier(), (string) config('app.key'));

        return static::FOLDER."/{$owner}";
    }
}
