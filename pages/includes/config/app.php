<?php
/**
 * InternMatch API configuration
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'internmatch',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'InternMatch',
        'base_url' => '/project2',
        'upload_dir' => __DIR__ . '/../../../storage/uploads/cvs',
        'max_upload_bytes' => 5 * 1024 * 1024,
        'allowed_cv_types' => [
            'application/pdf',
            'text/plain',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ],
        'session_name' => 'internmatch_session',
        'cors_origin' => '*',
    ],
    'ml' => [
        'enabled' => true,
        'python' => 'python', // or full path e.g. C:\\Python310\\python.exe
        'script' => __DIR__ . '/../../../ml/engine.py',
        'timeout' => 30,
    ],
];
