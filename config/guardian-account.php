<?php

return [

    /**
     * 📦 Data Export.
     *
     * Where `dataExportQueue: true` keeps the files it makes (`null` uses the default disk), and for how many
     * hours their link works. `guardian:prune` deletes them after that.
     */
    'data_export' => [
        'disk' => env('GUARDIAN_DATA_EXPORT_DISK'),
        'expire' => (int) env('GUARDIAN_DATA_EXPORT_EXPIRE', 24),
    ],

];
