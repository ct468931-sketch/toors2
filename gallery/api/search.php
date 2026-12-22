<?php
// GET /api/search.php?q=关键词  ->  {"ok":true,"results":[...]}
require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';
require dirname(__DIR__) . '/includes/search.php';

$q = isset($_GET['q']) ? (string)$_GET['q'] : '';
$rows = search_artworks($q, 8);

$results = array_map(function ($w) {
    return [
        'title' => $w['title_cn'],
        'title_en' => $w['title_en'],
        'artist' => $w['artist_cn'],
        'school' => $w['school_cn'],
        'year' => $w['year'],
        'url' => base_url('artwork.php?slug=' . urlencode($w['slug'])),
        'thumb' => artwork_img($w, 200),
    ];
}, $rows);

json_out(['ok' => true, 'q' => $q, 'results' => $results]);
