@php
$paths = [
    'dashboard' => 'M4 4h7v7H4zM13 4h7v4h-7zM13 11h7v9h-7zM4 14h7v6H4z',
    'website' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
    'messages' => 'M4 5h16v14H4zM4 7l8 6 8-6',
    'projects' => 'M3 7h6l2 2h10v10H3z',
    'tasks' => 'M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2',
    'approvals' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.500-1-8-4-8-9V6zM9 12l2 2 4-4',
    'leave' => 'M5 5h14v15H5zM5 10h14M9 3v4M15 3v4',
    'expenses' => 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6',
    'people' => 'M9 11a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7M2.500 20c.500-4 3-6 6.500-6s6 2 6.500 6M16 5a3 3 0 0 1 0 6M18 14c2 .700 3.300 2.700 3.500 6',
    'departments' => 'M4 21V4h9v17M13 10h7v11M3 21h18M7 8h3M7 12h3M7 16h3',
    'users' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c.800-4.500 4-6 8-6s7.200 1.500 8 6',
    'roles' => 'M8 14a5 5 0 1 1 4.500-2.800L21 20v1h-4v-3h-3v-3l-1.500-1.500A5 5 0 0 1 8 14',
    'workflows' => 'M4 4h6v5H4zM14 15h6v5h-6zM7 9v8h7M17 15V7h-7',
    'settings' => 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
    'audit' => 'M6 3h9l4 4v14H6zM15 3v4h4M9 12h7M9 16h7',
];
@endphp
<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['dashboard'] }}"/></svg>
