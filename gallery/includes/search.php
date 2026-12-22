<?php
// 作品检索：在作品名（中/英）、画家、画派、博物馆、简介与背景中做 LIKE 模糊匹配，按相关度排序。

function search_artworks($q, $limit = 50)
{
    $q = trim(preg_replace('/\s+/u', ' ', (string)$q));
    if ($q === '') {
        return [];
    }
    if (mb_len($q) > 50) {
        $q = function_exists('mb_substr') ? mb_substr($q, 0, 50, 'UTF-8') : substr($q, 0, 50);
    }
    $like = '%' . addcslashes($q, '\\%_') . '%';

    $sql = artwork_select_sql() . '
        WHERE w.title_cn LIKE :l1 OR w.title_en LIKE :l2 OR a.name_cn LIKE :l3 OR a.name_en LIKE :l4
           OR s.name_cn LIKE :l5 OR s.name_en LIKE :l6 OR w.museum LIKE :l7 OR w.year LIKE :l8
           OR w.summary LIKE :l9 OR w.background LIKE :l10
        ORDER BY
          (CASE WHEN w.title_cn LIKE :o1 OR w.title_en LIKE :o2 THEN 4
                WHEN a.name_cn LIKE :o3 OR a.name_en LIKE :o4 THEN 3
                WHEN s.name_cn LIKE :o5 OR s.name_en LIKE :o6 THEN 2
                ELSE 1 END) DESC,
          w.featured DESC, w.id
        LIMIT ' . (int)$limit;

    $params = [];
    foreach (['l1', 'l2', 'l3', 'l4', 'l5', 'l6', 'l7', 'l8', 'l9', 'l10', 'o1', 'o2', 'o3', 'o4', 'o5', 'o6'] as $k) {
        $params[':' . $k] = $like;
    }
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
