<?php

return [
    // System metadata
    'sys_name' => env('YARM_SYS_NAME', 'yarm'),
    'sys_title' => env('YARM_SYS_TITLE', 'YARM'),
    'sys_organisation' => env('YARM_SYS_ORGANISATION', ''),
    'sys_administrator' => env(
        'YARM_SYS_ADMINISTRATOR',
        env('YARM_MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS'))
    ),

    // Integration and infrastructure
    'db_connection' => env('YARM_DB_CONNECTION', env('DB_CONNECTION', 'mysql')),
    'mail_mailer' => env('YARM_MAIL_MAILER', env('MAIL_MAILER', env('MAIL_DRIVER', 'smtp'))),
    'mail_from_address' => env('YARM_MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
    'mail_from_name' => env('YARM_MAIL_FROM_NAME', env('MAIL_FROM_NAME', env('YARM_SYS_NAME', 'YARM'))),
    'storage_disk' => env('YARM_STORAGE_DISK', env('FILESYSTEM_DISK', 'local')),
    'uploads_disk' => env('YARM_UPLOADS_DISK', env('YARM_STORAGE_DISK', env('FILESYSTEM_DISK', 'local'))),
    'uploads_root' => env('YARM_UPLOADS_ROOT', 'YARMDBUploads'),

    // Feature toggles
    'upload_files' => env('YARM_UPLOAD_FILES', true),
    'parents_children' => env('YARM_PARENTS_CHILDREN', true),
    'groups' => env('YARM_GROUPS', true),
    'viaf' => env('YARM_VIAF', true),
    'login_obligatory' => env('YARM_LOGIN_OBLIGATORY', true),
    'comments' => env('YARM_COMMENTS', true),
    'core' => env('YARM_CORE', false),
    'core_groups' => env('YARM_CORE_GROUPS', false),
    'background_imports' => env('YARM_BACKGROUND_IMPORTS', false),

    // Defaults and presentation
    'standard_group' => env('YARM_STANDARD_GROUP', 'YARM'),
    'standard_citation_format' => env('YARM_STANDARD_CITATION_FORMAT', env('YARM_SYS_NAME', 'YARM')),
    'default_language' => env('YARM_DEFAULT_LANGUAGE', 'eng'),
    'default_target_language' => env('YARM_DEFAULT_TARGET_LANGUAGE', 'ger'),
    'default_export_format' => env('YARM_DEFAULT_EXPORT_FORMAT', 'PDF'),
    'default_view_style' => env('YARM_DEFAULT_VIEW_STYLE', 'YARM'),
    'default_license' => env('YARM_DEFAULT_LICENSE', 'All rights reserved'),
    'standard_sort_order' => env('YARM_STANDARD_SORTORDER', "author,title,container,year,edition"),
    'show_modal_names' => env('YARM_SHOW_MODAL_NAMES', "False"),

    // Limits and filtering
    'maximum_export' => env('YARM_MAXIMUM_EXPORT', 1000),
    'maximum_import' => env('YARM_MAXIMUM_IMPORT', 100),
    'maximum_fulltext' => env('YARM_MAXIMUM_FULLTEXT', 50),
    'maximum_add_remove_groups' => env('YARM_MAXIMUM_ADD_REMOVE_GROUPS', 250),
    'filterresults_by' => env('YARM_FILTERRESULTS_BY', "author,translator,refs.title,refs.container,refs.year,refs.place,refs.publisher"),

    // File and site handling
    'upload_filetypes' => env('YARM_UPLOAD_FILETYPES', "pdf,jpg,jpeg,png,docx,rtf,doc,txt,zip,xml,html,htm,mp3,mp4,mp2,wmv"),
    'yarm_adminnames_restricted' => env('YARM_ADMINNAMES_RESTRICTED', false),

    //'connect_to_xdebug' => env('connect_to_xdebug',xdebug_connect_to_client()),
];
