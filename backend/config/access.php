<?php

/*
 | Permission catalogue: every ability the application checks. Which roles hold
 | which ability, and with what scope, lives in the database and is edited in
 | the UI. This list changes only when a developer adds a feature.
 */
return [
    'scopes' => [
        'own' => 'Own records',
        'team' => 'Direct reports',
        'department' => 'Own department',
        'project' => 'Own projects',
        'company' => 'Whole company',
    ],

    'permissions' => [
        'employees' => ['view', 'create', 'update', 'manage'],
        'departments' => ['view', 'manage'],
        'projects' => ['view', 'create', 'update', 'archive', 'export', 'portal'],
        'tasks' => ['view', 'create', 'update', 'assign', 'approve', 'manage', 'export'],
        'leave' => ['view', 'create', 'manage'],
        'expenses' => ['view', 'create', 'pay', 'export'],
        'approvals' => ['view', 'create', 'manage'],
        'users' => ['view', 'manage'],
        'roles' => ['view', 'manage'],
        'settings' => ['manage'],
        'website' => ['manage'],
        'messages' => ['view', 'manage'],
        'clients' => ['view', 'manage'],
        'audit' => ['view'],
    ],
];
