<?php

return [

    /**
     * 🗂️ Columns.
     *
     * The columns of the users table that keep the language, the time zone and the photo of the profile, and
     * until when the last change of the e-mail can be undone (until then, the e-mail cannot change again), added
     * by the migration of the plugin. Don't rename them after migrating: the rollback reads these names.
     */
    'columns' => [
        'locale' => 'locale',
        'timezone' => 'timezone',
        'avatar_path' => 'avatar_path',
        'email_change_undo_until' => 'email_change_undo_until',
    ],

    /**
     * 🙂 Profile.
     *
     * The photos go to `avatar_directory` of `avatar_disk` (`null` uses the `public` disk), which must give them
     * a public URL, up to `avatar_max_size` KB.
     */
    'profile' => [
        'avatar_disk' => env('GUARDIAN_AVATAR_DISK'),
        'avatar_directory' => 'avatars',
        'avatar_max_size' => (int) env('GUARDIAN_AVATAR_MAX_SIZE', 1024),
    ],

];
