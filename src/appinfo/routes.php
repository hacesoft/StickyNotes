<?php
/* 2026-12-17 / 2.0.40 – Rozhraní počtů. Legenda: o objekt, a pole, n číslo, s text, b příznak. */
/* 2026-12-16 / 2.0.38 – Rozhraní dávek a importu, bez proměnných. */
/* 2026-12-16 / 2.0.37 – Rozhraní historie a uchování koše. Legenda: o objekt, s text, n číslo, a pole. */
/* 2026-12-16 / 2.0.36 – Rozhraní archivu a koše. Legenda: o objekt, s text, n číslo, a pole, b příznak. */

return [
    'routes' => [
        ['name' => 'note#counts', 'url' => '/api/counts', 'verb' => 'GET'],
        ['name' => 'transfer#batch', 'url' => '/api/batch', 'verb' => 'POST'],
        ['name' => 'transfer#ingest', 'url' => '/api/import', 'verb' => 'POST'],
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'page#shell', 'url' => '/shell', 'verb' => 'GET'],
        ['name' => 'note#history', 'url' => '/api/notes/{id}/history', 'verb' => 'GET'],
        ['name' => 'note#restoreVersion', 'url' => '/api/notes/{id}/history/restore', 'verb' => 'POST'],
        ['name' => 'settings#retention', 'url' => '/api/settings/retention', 'verb' => 'PUT'],
        ['name' => 'note#stored', 'url' => '/api/stored', 'verb' => 'GET'],
        ['name' => 'note#move', 'url' => '/api/notes/{id}/move', 'verb' => 'POST'],
        ['name' => 'note#list', 'url' => '/api/notes', 'verb' => 'GET'],
        ['name' => 'editor#list', 'url' => '/api/editor', 'verb' => 'GET'],
        ['name' => 'editor#save', 'url' => '/api/notes/{id}/editor', 'verb' => 'PUT'],
        ['name' => 'editor#delete', 'url' => '/api/notes/{id}/editor', 'verb' => 'DELETE'],
        ['name' => 'note#create', 'url' => '/api/notes', 'verb' => 'POST'],
        ['name' => 'note#update', 'url' => '/api/notes/{id}', 'verb' => 'PUT'],
        ['name' => 'note#delete', 'url' => '/api/notes/{id}', 'verb' => 'DELETE'],
        ['name' => 'note#complete', 'url' => '/api/notes/{id}/complete', 'verb' => 'POST'],
        ['name' => 'note#share', 'url' => '/api/notes/{id}/shares', 'verb' => 'POST'],
        ['name' => 'note#unshare', 'url' => '/api/notes/{id}/shares/{shareId}', 'verb' => 'DELETE'],
        ['name' => 'user#search', 'url' => '/api/users', 'verb' => 'GET'],
        ['name' => 'category#list', 'url' => '/api/categories', 'verb' => 'GET'],
        ['name' => 'category#create', 'url' => '/api/categories', 'verb' => 'POST'],
        ['name' => 'category#update', 'url' => '/api/categories/{id}', 'verb' => 'PUT'],
        ['name' => 'category#delete', 'url' => '/api/categories/{id}', 'verb' => 'DELETE'],
        ['name' => 'settings#get', 'url' => '/api/settings', 'verb' => 'GET'],
        ['name' => 'settings#save', 'url' => '/api/settings', 'verb' => 'PUT'],
        ['name' => 'settings#saveWidget', 'url' => '/api/settings/widget', 'verb' => 'PUT'],
        ['name' => 'settings#saveVisibility', 'url' => '/api/settings/visibility', 'verb' => 'PUT'],
        ['name' => 'settings#saveSidebar', 'url' => '/api/settings/sidebar', 'verb' => 'PUT'],
        ['name' => 'settings#saveLayout', 'url' => '/api/layout', 'verb' => 'PUT'],
        ['name' => 'settings#testNtfy', 'url' => '/api/settings/ntfy/test', 'verb' => 'POST'],
    ],
];
