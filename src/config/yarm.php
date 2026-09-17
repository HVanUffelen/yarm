<?php

return [
    // System metadata
    'sys_name' => env('YARM_SYS_NAME', "yarm"),
    'sys_title' => env('YARM_SYS_TITLE', "yarm title"),
    'sys_version' => env('YARM_SYS_VERSION', "1.0"),
    'sys_organisation' => env('YARM_SYS_ORGANISATION', "yarm organisation"),
    'sys_administrator' => env('YARM_SYS_ADMINISTRATOR', "herbert.van-uffelen@univie.ac.at"),

    // Integration and infrastructure
    'db_connection' => env('YARM_DB_CONNECTION', env('DB_CONNECTION', 'mysql')),
    'mail_mailer' => env('YARM_MAIL_MAILER', env('MAIL_MAILER', env('MAIL_DRIVER', 'smtp'))),
    'mail_from_address' => env('YARM_MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
    'mail_from_name' => env('YARM_MAIL_FROM_NAME', env('MAIL_FROM_NAME', env('YARM_SYS_NAME', 'YARM'))),
    'storage_disk' => env('YARM_STORAGE_DISK', env('FILESYSTEM_DISK', 'local')),
    'uploads_disk' => env('YARM_UPLOADS_DISK', env('YARM_STORAGE_DISK', env('FILESYSTEM_DISK', 'local'))),
    'uploads_root' => env('YARM_UPLOADS_ROOT', 'YARMDBUploads'),
    'phaidra_api' => env('PHAIDRA_API', "https://removed-host.invalid/api/object/"),

    // Feature toggles
    'upload_files' => env('YARM_UPLOAD_FILES', true),
    'parents_children' => env('YARM_PARENTS_CHILDREN', true),
    'groups' => env('YARM_GROUPS', true),
    'viaf' => env('YARM_VIAF', true),
    'login_obligatory' => env('YARM_LOGIN_OBLIGATORY', true),
    'comments' => env('YARM_COMMENTS', true),
    'core' => env('YARM_CORE', false),
    'core_groups' => env('YARM_CORE_GROUPS', false),

    // Defaults and presentation
    'standard_group' => env('YARM_STANDARD_GROUP', 'YARM'),
    'standard_citation_format' => env('YARM_STANDARD_CITATION_FORMAT', env('YARM_SYS_NAME', 'YARM')),
    'standard_sort_order' => env('YARM_STANDARD_SORTORDER', "author,title,container,year,edition"),
    'show_modal_names' => env('YARM_SHOW_MODAL_NAMES', "False"),
    'special_views_etc_tieck' => "Tieck",

    // External services
    'voyant_url' => env('YARM_VOYANT_URL', "https://removed-host.invalid"),
    'voyant_input_url' => env('YARM_VOYANT_INPUT_URL', "http://localhost:8888/data_dlbt/YARMDBUploads"),

    // Limits and filtering
    'maximum_export' => env('YARM_MAXIMUM_EXPORT', 1000),
    'maximum_import' => env('YARM_MAXIMUM_IMPORT', 100),
    'maximum_fulltext' => env('YARM_MAXIMUM_FULLTEXT', 50),
    'maximum_add_remove_groups' => env('YARM_MAXIMUM_ADD_REMOVE_GROUPS', 250),
    'filterresults_by' => env('YARM_FILTERRESULTS_BY', "author,translator,refs.title,refs.container,refs.year,refs.place,refs.publisher"),

    // File and site handling
    'upload_filetypes' => env('YARM_UPLOAD_FILETYPES', "pdf,jpg,jpeg,png,docx,rtf,doc,txt,zip,xml,html,htm,mp3,mp4,mp2,wmv"),
    'websites' => env('YARM_WEBSITES', "typo3DLBT,typo3EXIL,typo3TIECK"),

    'yarm_adminnames_restricted' => env('YARM_ADMINNAMES_RESTRICTED', false),

    //'connect_to_xdebug' => env('connect_to_xdebug',xdebug_connect_to_client()),
];
