<?php
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');

$action = isset($_GET['action']) ? $_GET['action'] : 'home';
$today = date('Y-m-d');

if (session_id() == '') {
    @session_start();
}
if (!isset($_SESSION['cn_visited'])) {
    $_SESSION['cn_visited'] = true;
    @cn_query("INSERT INTO movie_views (movie_id, view_type, view_date) VALUES (0, 'site_visit', '$today')");
}

function fetch_rows($sql) {
    $res = cn_query($sql);
    $rows = array();
    if ($res) {
        while ($r = cn_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

if ($action === 'home') {
    // 1. Today's Releases (Year >= 2020)
    $todays = fetch_rows("SELECT * FROM movies WHERE release_year >= 2020 AND (theater_release_date = '$today' OR ott_release_date = '$today') ORDER BY rating DESC, id DESC LIMIT 8");

    // 2. 3D Curved Stage Carousel -> ONLY Watched movies & series (8 items)
    $stage = fetch_rows("SELECT * FROM movies WHERE LOWER(TRIM(Upcoming_or_Notwatch)) = 'watched' ORDER BY release_year DESC, id DESC LIMIT 8");
    if (count($stage) === 0) {
        $stage = fetch_rows("SELECT * FROM movies WHERE LOWER(TRIM(Upcoming_or_Notwatch)) != 'upcoming' ORDER BY id DESC LIMIT 8");
    }

    // 3. Latest Releases (8 items)
    $latest = fetch_rows("SELECT * FROM movies WHERE LOWER(TRIM(Upcoming_or_Notwatch)) != 'upcoming' ORDER BY release_year DESC, id DESC LIMIT 8");

    // 4. Top Rated Movies (8 items)
    $top_movies = fetch_rows("SELECT * FROM movies WHERE movie_or_series = 'movie' AND rating IS NOT NULL AND rating > 0 ORDER BY rating DESC, release_year DESC LIMIT 8");

    // 5. Top Rated Series (8 items)
    $top_series = fetch_rows("SELECT * FROM movies WHERE movie_or_series = 'series' AND rating IS NOT NULL AND rating > 0 ORDER BY rating DESC, release_year DESC LIMIT 8");

    // 6A. Upcoming Part 1: Upcoming in Theaters (Year >= 2020, 8 items)
    $upcoming_theater = fetch_rows("SELECT * FROM movies WHERE release_year >= 2020 AND (
        (theater_release_date IS NOT NULL AND theater_release_date > '$today')
        OR (LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming' AND (theater_release_date IS NULL OR theater_release_date = '' OR theater_release_date > '$today') AND movie_or_series = 'movie')
    ) ORDER BY CASE WHEN theater_release_date IS NULL OR theater_release_date = '' THEN 1 ELSE 0 END, theater_release_date ASC, id DESC LIMIT 8");

    // 6B. Upcoming Part 2: Coming Soon on OTT (Year >= 2020, 8 items)
    $upcoming_ott = fetch_rows("SELECT * FROM movies WHERE release_year >= 2020 AND (
        (ott_release_date IS NOT NULL AND ott_release_date > '$today')
        OR (
            (ott_release_date IS NULL OR ott_release_date = '')
            AND (
                (theater_release_date IS NOT NULL AND theater_release_date != '' AND theater_release_date <= '$today')
                OR (movie_or_series = 'series' AND LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming')
            )
        )
    ) ORDER BY CASE WHEN ott_release_date IS NULL OR ott_release_date = '' THEN 1 ELSE 0 END, ott_release_date ASC, id DESC LIMIT 8");

    echo cn_json(array(
        'status' => 'ok',
        'today_date' => $today,
        'todays_releases' => $todays,
        'stage_items' => $stage,
        'latest' => $latest,
        'top_movies' => $top_movies,
        'top_series' => $top_series,
        'upcoming_theater' => $upcoming_theater,
        'upcoming_ott' => $upcoming_ott
    ));
    exit;
}

if ($action === 'search') {
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $type = isset($_GET['type']) ? trim($_GET['type']) : 'all';
    $genre = isset($_GET['genre']) ? trim($_GET['genre']) : '';
    $ott = isset($_GET['ott']) ? trim($_GET['ott']) : '';
    $mood = isset($_GET['mood']) ? trim($_GET['mood']) : '';
    $person = isset($_GET['person']) ? trim($_GET['person']) : '';
    $role = isset($_GET['role']) ? trim($_GET['role']) : '';
    $sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'id_desc';
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 24;
    $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;

    $where = array("1=1");

    if ($type === 'movie') {
        $where[] = "movie_or_series = 'movie'";
    } elseif ($type === 'series') {
        $where[] = "movie_or_series = 'series'";
    } elseif ($type === 'upcoming') {
        $where[] = "release_year >= 2020 AND (LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming' OR theater_release_date > '$today' OR ott_release_date > '$today' OR (theater_release_date IS NOT NULL AND theater_release_date <= '$today' AND (ott_release_date IS NULL OR ott_release_date = '')))";
    } elseif ($type === 'upcoming_theater') {
        $where[] = "release_year >= 2020 AND ((theater_release_date IS NOT NULL AND theater_release_date > '$today') OR (LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming' AND (theater_release_date IS NULL OR theater_release_date = '' OR theater_release_date > '$today') AND movie_or_series = 'movie'))";
    } elseif ($type === 'upcoming_ott') {
        $where[] = "release_year >= 2020 AND ((ott_release_date IS NOT NULL AND ott_release_date > '$today') OR ((ott_release_date IS NULL OR ott_release_date = '') AND ((theater_release_date IS NOT NULL AND theater_release_date != '' AND theater_release_date <= '$today') OR (movie_or_series = 'series' AND LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming'))))";
    }

    if ($genre !== '') {
        $g_esc = cn_escape($genre);
        $where[] = "genre LIKE '%$g_esc%'";
    }
    if ($ott !== '') {
        $o_esc = cn_escape($ott);
        if (strtolower($ott) === 'hotstar') {
            $where[] = "(ott_platform_available LIKE '%Hotstar%' OR ott_platform_available LIKE '%Disney%')";
        } elseif (strtolower($ott) === 'prime video') {
            $where[] = "(ott_platform_available LIKE '%Prime%' OR ott_platform_available LIKE '%Amazon%')";
        } else {
            $where[] = "ott_platform_available LIKE '%$o_esc%'";
        }
    }
    if ($mood !== '') {
        if ($mood === 'action') $where[] = "(genre LIKE '%Action%' OR genre LIKE '%Thriller%')";
        elseif ($mood === 'scifi') $where[] = "(genre LIKE '%Sci-Fi%' OR genre LIKE '%Fantasy%' OR genre LIKE '%Mystery%')";
        elseif ($mood === 'comedy') $where[] = "(genre LIKE '%Comedy%' OR genre LIKE '%Romance%' OR genre LIKE '%Family%')";
        elseif ($mood === 'blockbuster') $where[] = "(rating >= 7.8 OR box_office_result LIKE '%Hit%' OR box_office_result LIKE '%Blockbuster%')";
        elseif ($mood === 'binge') $where[] = "movie_or_series = 'series'";
    }
    if ($person !== '') {
        $p_esc = cn_escape($person);
        if ($role === 'director') {
            $where[] = "director LIKE '%$p_esc%'";
        } elseif ($role === 'actor') {
            $where[] = "cast LIKE '%$p_esc%'";
        } else {
            $where[] = "(cast LIKE '%$p_esc%' OR director LIKE '%$p_esc%')";
        }
    }

    $order_sql = "ORDER BY id DESC";
    if ($sort === 'id_asc') $order_sql = "ORDER BY id ASC";
    elseif ($sort === 'top_rated') $order_sql = "ORDER BY rating DESC, release_year DESC, id DESC";
    elseif ($sort === 'latest_year') $order_sql = "ORDER BY release_year DESC, id DESC";

    if ($q !== '') {
        $q_esc = cn_escape($q);
        $where[] = "(movie_name LIKE '%$q_esc%' OR cast LIKE '%$q_esc%' OR director LIKE '%$q_esc%' OR genre LIKE '%$q_esc%' OR release_year LIKE '%$q_esc%' OR ott_platform_available LIKE '%$q_esc%')";
        $order_sql = "ORDER BY 
            CASE 
                WHEN LOWER(TRIM(movie_name)) = LOWER('$q_esc') THEN 1
                WHEN LOWER(movie_name) LIKE LOWER('$q_esc %') OR LOWER(movie_name) LIKE LOWER('$q_esc:%') OR LOWER(movie_name) LIKE LOWER('$q_esc%') THEN 2
                WHEN LOWER(movie_name) LIKE LOWER('% $q_esc %') OR LOWER(movie_name) LIKE LOWER('% $q_esc') THEN 3
                WHEN LOWER(movie_name) LIKE LOWER('%$q_esc%') THEN 4
                ELSE 5
            END ASC, release_year ASC, rating DESC, id DESC";
    }

    $where_sql = implode(" AND ", $where);
    $count_res = cn_query("SELECT COUNT(*) AS cnt FROM movies WHERE $where_sql");
    $count_row = cn_fetch_assoc($count_res);
    $total = $count_row ? intval($count_row['cnt']) : 0;

    $items = fetch_rows("SELECT * FROM movies WHERE $where_sql $order_sql LIMIT $offset, $limit");

    echo cn_json(array(
        'status' => 'ok',
        'total' => $total,
        'items' => $items
    ));
    exit;
}

if ($action === 'related') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $res = cn_query("SELECT * FROM movies WHERE id = $id LIMIT 1");
    $m = cn_fetch_assoc($res);
    if (!$m) {
        echo cn_json(array('status' => 'ok', 'items' => array()));
        exit;
    }

    $base_title = trim(preg_replace('/\s*[:\-]?\s*(\d+|Part\s*\d+|Chapter\s*\d+|Vol\.?\s*\d+)$/i', '', $m['movie_name']));
    $conds = array();
    if (strlen($base_title) >= 3) {
        $bt_esc = cn_escape($base_title);
        $conds[] = "movie_name LIKE '$bt_esc%'";
    }
    if (!empty($m['director'])) {
        $d_parts = explode(',', $m['director']);
        $d1 = trim($d_parts[0]);
        if (strlen($d1) >= 3) {
            $d_esc = cn_escape($d1);
            $conds[] = "director LIKE '%$d_esc%'";
        }
    }
    if (!empty($m['cast'])) {
        $c_parts = explode(',', $m['cast']);
        $c1 = trim($c_parts[0]);
        if (strlen($c1) >= 3) {
            $c_esc = cn_escape($c1);
            $conds[] = "cast LIKE '%$c_esc%'";
        }
    }

    $items = array();
    if (count($conds) > 0) {
        $or_sql = implode(" OR ", $conds);
        $items = fetch_rows("SELECT * FROM movies WHERE id != $id AND ($or_sql) ORDER BY release_year DESC, rating DESC LIMIT 6");
    }
    echo cn_json(array('status' => 'ok', 'items' => $items));
    exit;
}

if ($action === 'people') {
    $res = cn_query("SELECT cast, director FROM movies");
    $actors = array();
    $directors = array();

    if ($res) {
        while ($row = cn_fetch_assoc($res)) {
            if (!empty($row['cast'])) {
                foreach (explode(',', $row['cast']) as $p) {
                    $name = trim($p);
                    if ($name !== '' && strtolower($name) !== 'null') {
                        if (!isset($actors[$name])) $actors[$name] = 0;
                        $actors[$name]++;
                    }
                }
            }
            if (!empty($row['director'])) {
                foreach (explode(',', $row['director']) as $dp) {
                    $dname = trim($dp);
                    if ($dname !== '' && strtolower($dname) !== 'null') {
                        if (!isset($directors[$dname])) $directors[$dname] = 0;
                        $directors[$dname]++;
                    }
                }
            }
        }
    }

    arsort($actors);
    arsort($directors);

    $actor_list = array();
    foreach ($actors as $name => $cnt) {
        $actor_list[] = array('name' => $name, 'count' => $cnt);
    }
    $director_list = array();
    foreach ($directors as $name => $cnt) {
        $director_list[] = array('name' => $name, 'count' => $cnt);
    }

    echo cn_json(array(
        'status' => 'ok',
        'actors' => $actor_list,
        'directors' => $director_list
    ));
    exit;
}

if ($action === 'filters') {
    $genres_raw = fetch_rows("SELECT genre FROM movies WHERE genre IS NOT NULL AND genre != ''");
    $genre_map = array();
    foreach ($genres_raw as $gr) {
        $parts = preg_split('/[\/,]+/', $gr['genre']);
        foreach ($parts as $p) {
            $g = trim($p);
            if ($g !== '') $genre_map[$g] = true;
        }
    }
    $genres = array_keys($genre_map);
    sort($genres);

    echo cn_json(array(
        'status' => 'ok',
        'genres' => $genres
    ));
    exit;
}

if ($action === 'log_view') {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id > 0) {
        @cn_query("INSERT INTO movie_views (movie_id, view_type, view_date) VALUES ($id, 'detail', '$today')");
    }
    echo cn_json(array('status' => 'ok'));
    exit;
}
?>