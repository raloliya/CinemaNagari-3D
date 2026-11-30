<?php
require_once 'db.php';
if (session_id() == '') {
    @session_start();
}

// One-Click Database .sql Backup Download
if (isset($_GET['export_sql']) && isset($_SESSION['cn_admin_auth']) && $_SESSION['cn_admin_auth'] === true) {
    $filename = 'cinemanagari_backup_' . date('Y-m-d_His') . '.sql';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    echo "-- CinemaNagari MySQL Backup (" . date('Y-m-d H:i:s') . ")\n\n";
    $tables = array('movies', 'movie_views', 'cn_settings');
    foreach ($tables as $tbl) {
        $c_res = cn_query("SHOW CREATE TABLE `$tbl`");
        if ($c_res && ($crow = cn_fetch_row($c_res))) {
            echo "DROP TABLE IF EXISTS `$tbl`;\n" . $crow[1] . ";\n\n";
        }
        $d_res = cn_query("SELECT * FROM `$tbl`");
        if ($d_res) {
            while ($r = cn_fetch_assoc($d_res)) {
                $cols = array();
                $vals = array();
                foreach ($r as $k => $v) {
                    $cols[] = "`$k`";
                    $vals[] = is_null($v) ? "NULL" : "'" . cn_escape($v) . "'";
                }
                echo "INSERT INTO `$tbl` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            echo "\n";
        }
    }
    exit;
}

// AJAX Live Duplicate Check
if (isset($_GET['ajax_check_dup'])) {
    header('Content-Type: application/json; charset=utf-8');
    $q = trim($_GET['ajax_check_dup']);
    $out = array('exists' => false);
    if ($q !== '') {
        $esc = cn_escape($q);
        $res = cn_query("SELECT id, movie_name, release_year FROM movies WHERE LOWER(TRIM(movie_name)) = LOWER('$esc') OR movie_name LIKE '%$esc%' LIMIT 3");
        $matches = array();
        if ($res) {
            while ($r = cn_fetch_assoc($res)) {
                $matches[] = $r;
            }
        }
        if (count($matches) > 0) {
            $out = array('exists' => true, 'matches' => $matches);
        }
    }
    echo cn_json($out);
    exit;
}

if (isset($_GET['logout'])) {
    unset($_SESSION['cn_admin_auth']);
    header('Location: admin.php');
    exit;
}

$current_pin = cn_get_pin();
$login_err = '';
if (isset($_POST['admin_pin'])) {
    if (trim($_POST['admin_pin']) === $current_pin) {
        $_SESSION['cn_admin_auth'] = true;
    } else {
        $login_err = 'Invalid Security PIN!';
    }
}

if (!isset($_SESSION['cn_admin_auth']) || $_SESSION['cn_admin_auth'] !== true) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CinemaNagari | Admin Login</title>
    <style>
        body { background:#06070b; color:#fff; font-family:system-ui,sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; margin:0; padding:16px; }
        .box { background:#10131d; border:1px solid #ef4444; padding:28px 22px; border-radius:18px; width:100%; max-width:340px; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,0.9); }
        input { width:100%; padding:13px; margin:14px 0; border-radius:10px; border:1px solid #333; background:#06070b; color:#fff; font-size:1.3rem; text-align:center; letter-spacing:6px; box-sizing:border-box; }
        button { width:100%; padding:13px; background:#ef4444; color:#fff; font-weight:800; border:none; border-radius:10px; cursor:pointer; font-size:1rem; }
    </style>
</head>
<body>
    <div class="box">
        <h2>&#128274; CinemaNagari Admin</h2>
        <p style="color:#9ca3af;font-size:0.85rem;margin-top:4px;">Enter PIN (Default: 3333)</p>
        <?php if ($login_err) echo "<p style='color:#f87171;margin-top:8px;'>$login_err</p>"; ?>
        <form method="POST">
            <input type="password" name="admin_pin" placeholder="••••" autofocus required>
            <button type="submit">Unlock Control Center</button>
        </form>
        <p style="margin-top:16px;"><a href="index.php" style="color:#fca5a5;text-decoration:none;font-size:0.85rem;">&larr; Back to Cinema Hall</a></p>
    </div>
</body>
</html>
<?php
    exit;
}

$view = isset($_GET['view']) ? $_GET['view'] : 'dashboard';
$flash_msg = '';
$flash_type = 'success';

function php_yt_thumb($url) {
    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', (string)$url, $m)) {
        return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
    }
    return '';
}

function php_fallback_svg($title) {
    $clean = htmlspecialchars(substr(trim((string)$title), 0, 18), ENT_QUOTES, 'UTF-8');
    if ($clean === '') $clean = 'CN 16:9';
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="180" viewBox="0 0 320 180">'
         . '<rect width="320" height="180" fill="#121624"/>'
         . '<rect x="6" y="6" width="308" height="168" rx="10" fill="none" stroke="#ef4444" stroke-width="2" stroke-opacity="0.5"/>'
         . '<text x="160" y="88" fill="#ffffff" font-family="sans-serif" font-size="18" font-weight="bold" text-anchor="middle">' . $clean . '</text>'
         . '<text x="160" y="114" fill="#fca5a5" font-family="sans-serif" font-size="11" letter-spacing="2" text-anchor="middle">CINEMANAGARI</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

function php_poster_img($url, $title, $class = 'thumb-16x9', $style = '') {
    $th = php_yt_thumb($url);
    $fb = php_fallback_svg($title);
    $src = $th !== '' ? $th : $fb;
    $st_attr = $style !== '' ? " style=\"$style\"" : "";
    return "<img src=\"$src\" class=\"$class\"$st_attr onerror=\"this.onerror=null;this.src='$fb';\" alt=\"Poster\">";
}

function status_border_class($status) {
    $s = strtolower(trim((string)$status));
    if ($s === 'watched') return 'st-watched';
    if ($s === 'upcoming') return 'st-upcoming';
    return 'st-notwatch';
}

// ==========================================
// HANDLE ACTIONS
// ==========================================
if (isset($_GET['mark_watched_id'])) {
    $mw_id = intval($_GET['mark_watched_id']);
    if ($mw_id > 0) {
        cn_query("UPDATE movies SET Upcoming_or_Notwatch = 'Watched' WHERE id = $mw_id");
        $flash_msg = "ID #$mw_id marked as Watched (Green)!";
    }
}

if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    if ($del_id > 0) {
        cn_query("DELETE FROM movies WHERE id = $del_id");
        $flash_msg = "Deleted ID #$del_id.";
    }
}

if (isset($_POST['action_add_movie'])) {
    $m_name = cn_escape(trim($_POST['movie_name']));
    $r_year = intval($_POST['release_year']);
    $rating = $_POST['rating'] !== '' ? "'" . floatval($_POST['rating']) . "'" : "NULL";
    $genre = cn_escape(trim($_POST['genre']));
    $director = cn_escape(trim($_POST['director']));
    $cast = cn_escape(trim($_POST['cast']));
    $t_date = $_POST['theater_release_date'] !== '' ? "'" . cn_escape($_POST['theater_release_date']) . "'" : "NULL";
    $o_date = $_POST['ott_release_date'] !== '' ? "'" . cn_escape($_POST['ott_release_date']) . "'" : "NULL";
    $lang = cn_escape(trim($_POST['language']));
    $budget = cn_escape(trim($_POST['budget']));
    $coll = cn_escape(trim($_POST['collection']));
    $type = ($_POST['movie_or_series'] === 'series') ? 'series' : 'movie';
    $runtime = cn_escape(trim($_POST['runtime_or_total_episode']));
    $verdict = cn_escape(trim($_POST['box_office_result']));
    $trailer = cn_escape(trim($_POST['trailer_link']));
    $ott = cn_escape(trim($_POST['ott_platform_available']));
    $status = cn_escape(trim($_POST['Upcoming_or_Notwatch']));

    $ins = "INSERT INTO movies (movie_name, release_year, rating, genre, director, cast, theater_release_date, ott_release_date, language, budget, collection, movie_or_series, runtime_or_total_episode, box_office_result, trailer_link, ott_platform_available, Upcoming_or_Notwatch)
            VALUES ('$m_name', $r_year, $rating, '$genre', '$director', '$cast', $t_date, $o_date, '$lang', '$budget', '$coll', '$type', '$runtime', '$verdict', '$trailer', '$ott', '$status')";
    if (cn_query($ins)) {
        $flash_msg = "Added '$m_name' successfully!";
    } else {
        $flash_msg = "Error: " . cn_error();
        $flash_type = 'error';
    }
    $view = 'add';
}

if (isset($_POST['action_single_col_save'])) {
    $eid = intval($_POST['edit_id']);
    $col = $_POST['target_col'];
    $allowed_cols = array('movie_name','release_year','rating','genre','director','cast','theater_release_date','ott_release_date','language','budget','collection','movie_or_series','runtime_or_total_episode','box_office_result','trailer_link','ott_platform_available','Upcoming_or_Notwatch');
    if ($eid > 0 && in_array($col, $allowed_cols)) {
        $val = trim($_POST['col_value']);
        $sql_val = ($val === '' && in_array($col, array('rating','theater_release_date','ott_release_date'))) ? "NULL" : "'" . cn_escape($val) . "'";
        if (cn_query("UPDATE movies SET `$col` = $sql_val WHERE id = $eid")) {
            $flash_msg = "Updated [$col] for ID #$eid!";
        }
    }
    $view = 'quick';
}

if (isset($_POST['action_full_edit_save'])) {
    $edit_id = intval($_POST['edit_id']);
    $m_name = cn_escape(trim($_POST['movie_name']));
    $r_year = intval($_POST['release_year']);
    $rating = $_POST['rating'] !== '' ? "'" . floatval($_POST['rating']) . "'" : "NULL";
    $genre = cn_escape(trim($_POST['genre']));
    $director = cn_escape(trim($_POST['director']));
    $cast = cn_escape(trim($_POST['cast']));
    $t_date = $_POST['theater_release_date'] !== '' ? "'" . cn_escape($_POST['theater_release_date']) . "'" : "NULL";
    $o_date = $_POST['ott_release_date'] !== '' ? "'" . cn_escape($_POST['ott_release_date']) . "'" : "NULL";
    $lang = cn_escape(trim($_POST['language']));
    $budget = cn_escape(trim($_POST['budget']));
    $coll = cn_escape(trim($_POST['collection']));
    $type = ($_POST['movie_or_series'] === 'series') ? 'series' : 'movie';
    $runtime = cn_escape(trim($_POST['runtime_or_total_episode']));
    $verdict = cn_escape(trim($_POST['box_office_result']));
    $trailer = cn_escape(trim($_POST['trailer_link']));
    $ott = cn_escape(trim($_POST['ott_platform_available']));
    $status = cn_escape(trim($_POST['Upcoming_or_Notwatch']));

    $upd = "UPDATE movies SET
        movie_name='$m_name', release_year=$r_year, rating=$rating, genre='$genre',
        director='$director', cast='$cast', theater_release_date=$t_date, ott_release_date=$o_date,
        language='$lang', budget='$budget', collection='$coll', movie_or_series='$type',
        runtime_or_total_episode='$runtime', box_office_result='$verdict', trailer_link='$trailer',
        ott_platform_available='$ott', Upcoming_or_Notwatch='$status'
        WHERE id=$edit_id";

    if (cn_query($upd)) {
        $flash_msg = "Saved changes for #$edit_id ($m_name)!";
    }
}

if (isset($_POST['action_update_radar_date'])) {
    $rid = intval($_POST['radar_id']);
    $dtype = ($_POST['date_field'] === 'ott_release_date') ? 'ott_release_date' : 'theater_release_date';
    $new_date = trim($_POST['new_date']);
    $shift_days = isset($_POST['shift_days']) ? intval($_POST['shift_days']) : 0;

    if ($shift_days > 0 && $new_date !== '') {
        $new_date = date('Y-m-d', strtotime($new_date . " +$shift_days days"));
    }
    if (isset($_POST['clear_tba'])) {
        $new_date = '';
    }

    $sql_d = ($new_date === '') ? "NULL" : "'" . cn_escape($new_date) . "'";
    if (cn_query("UPDATE movies SET `$dtype` = $sql_d WHERE id = $rid")) {
        $flash_msg = "Updated date for ID #$rid!";
    }
    $view = 'radar';
}

if (isset($_POST['action_fix_person'])) {
    $p_role = ($_POST['person_role'] === 'director') ? 'director' : 'cast';
    $old_name = trim($_POST['old_name']);
    $new_name = trim($_POST['new_name']);

    if ($old_name !== '' && $new_name !== '' && $old_name !== $new_name) {
        $esc_old = cn_escape($old_name);
        $res = cn_query("SELECT id, $p_role FROM movies WHERE $p_role LIKE '%$esc_old%'");
        $updated_count = 0;
        if ($res) {
            while ($r = cn_fetch_assoc($res)) {
                $parts = explode(',', $r[$p_role]);
                $new_parts = array();
                $changed = false;
                foreach ($parts as $pt) {
                    $trimmed = trim($pt);
                    if ($trimmed === $old_name) { $trimmed = $new_name; $changed = true; }
                    if ($trimmed !== '' && !in_array($trimmed, $new_parts)) $new_parts[] = $trimmed;
                }
                if ($changed) {
                    $final_str = cn_escape(implode(', ', $new_parts));
                    cn_query("UPDATE movies SET $p_role = '$final_str' WHERE id = " . intval($r['id']));
                    $updated_count++;
                }
            }
        }
        $flash_msg = "Renamed '$old_name' -> '$new_name' in $updated_count titles!";
    }
    $view = 'tools';
}

if (isset($_POST['action_change_pin'])) {
    $np = trim($_POST['new_admin_pin']);
    if (strlen($np) >= 4) {
        $esc_p = cn_escape($np);
        cn_query("UPDATE cn_settings SET setting_val = '$esc_p' WHERE setting_key = 'admin_pin'");
        $flash_msg = "Admin PIN updated!";
    }
    $view = 'tools';
}

$sql_result_rows = null;
$sql_executed = '';
if (isset($_POST['action_run_sql'])) {
    $sql_executed = trim($_POST['custom_sql']);
    $upper = strtoupper($sql_executed);
    if (strpos($upper, 'DROP ') !== false || strpos($upper, 'TRUNCATE ') !== false) {
        $flash_msg = "DROP / TRUNCATE commands are blocked for safety.";
        $flash_type = 'error';
    } elseif ($sql_executed !== '') {
        $res = cn_query($sql_executed);
        if ($res === false) {
            $flash_msg = "SQL Error: " . cn_error();
            $flash_type = 'error';
        } elseif ($res === true) {
            $flash_msg = "Query done! Affected rows: " . cn_affected_rows();
        } else {
            $sql_result_rows = array();
            while ($r = cn_fetch_assoc($res)) $sql_result_rows[] = $r;
            $flash_msg = "Found " . count($sql_result_rows) . " rows.";
        }
    }
    $view = 'tools';
}

function scalar_val($sql) {
    $r = cn_query($sql);
    if ($r && ($row = cn_fetch_assoc($r))) {
        $vals = array_values($row);
        return $vals[0];
    }
    return 0;
}

$full_edit_row = null;
if (isset($_GET['full_edit_id'])) {
    $fe_id = intval($_GET['full_edit_id']);
    $fe_res = cn_query("SELECT * FROM movies WHERE id = $fe_id LIMIT 1");
    if ($fe_res) $full_edit_row = cn_fetch_assoc($fe_res);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>CinemaNagari | Admin Studio</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%230b0d14' stroke='%23ef4444' stroke-width='4'/%3E%3Ccircle cx='32' cy='32' r='20' fill='none' stroke='%23f5b942' stroke-width='2.5' stroke-dasharray='6 4'/%3E%3Cpolygon points='27,22 43,32 27,42' fill='%23ef4444'/%3E%3C/svg%3E">
    <style>
        :root { --bg:#07080d; --card:#111521; --red:#ef4444; --gold:#f5b942; --cyan:#38bdf8; --green:#10b981; --text:#f3f4f6; --muted:#9ca3af; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { background:var(--bg); color:var(--text); font-family:system-ui,-apple-system,sans-serif; padding-bottom:40px; }
        
        .studio-header { background:#0c0f18; border-bottom:1px solid rgba(239,68,68,0.35); padding:10px 14px; position:sticky; top:0; z-index:999; }
        .header-row1 { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px; }
        .studio-brand { font-size:1.15rem; font-weight:800; color:#fff; display:flex; align-items:center; gap:8px; }
        .studio-brand span { color:var(--red); }
        .header-actions { display:flex; gap:6px; }

        .pill-nav { display:flex; gap:6px; overflow-x:auto; scrollbar-width:none; padding-bottom:2px; }
        .pill-nav::-webkit-scrollbar { display:none; }
        .pill-nav a {
            text-decoration:none; color:var(--muted); background:rgba(255,255,255,0.06);
            padding:8px 13px; border-radius:999px; font-size:0.8rem; font-weight:700; white-space:nowrap; transition:0.2s;
        }
        .pill-nav a.active { background:var(--red); color:#fff; }

        .wrap { max-width:1280px; margin:0 auto; padding:14px 12px; }
        .alert { padding:11px 14px; border-radius:10px; margin-bottom:14px; font-size:0.85rem; font-weight:600; }
        .alert.success { background:rgba(16,185,129,0.16); border:1px solid var(--green); color:#6ee7b7; }
        .alert.error { background:rgba(239,68,68,0.16); border:1px solid var(--red); color:#fca5a5; }

        .card { background:var(--card); border:1px solid rgba(255,255,255,0.09); border-radius:14px; padding:15px; margin-bottom:16px; }
        .card h3 { font-size:1.05rem; margin-bottom:10px; }

        .st-watched { border-left: 5px solid var(--green) !important; }
        .st-notwatch { border-left: 5px solid var(--red) !important; }
        .st-upcoming { border-left: 5px solid var(--cyan) !important; }

        .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(145px,1fr)); gap:10px; margin-bottom:16px; }
        .kpi { background:var(--card); border:1px solid rgba(255,255,255,0.08); padding:13px; border-radius:12px; }
        .kpi small { color:var(--muted); font-size:0.74rem; display:block; }
        .kpi strong { font-size:1.4rem; color:var(--gold); display:block; margin-top:2px; }

        .dash-two-col { display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:14px; margin-bottom:16px; }

        .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:11px; }
        label { display:block; font-size:0.75rem; color:var(--muted); margin-bottom:4px; font-weight:700; }
        input[type=text], input[type=number], input[type=date], select, textarea {
            width:100%; background:#07090f; border:1px solid rgba(255,255,255,0.18); color:#fff; padding:10px 11px; border-radius:9px; font-size:0.88rem;
        }
        input:focus, select:focus, textarea:focus { border-color:var(--red); outline:none; }

        .btn { padding:9px 14px; border-radius:9px; border:none; font-weight:700; cursor:pointer; font-size:0.82rem; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; gap:5px; }
        .btn-xs { padding:6px 9px; font-size:0.74rem; border-radius:7px; }
        .btn-gold { background:var(--gold); color:#000; }
        .btn-cyan { background:var(--cyan); color:#000; }
        .btn-green { background:var(--green); color:#000; }
        .btn-red { background:var(--red); color:#fff; }
        .btn-dark { background:rgba(255,255,255,0.1); color:#fff; border:1px solid rgba(255,255,255,0.16); }

        .media-list { display:flex; flex-direction:column; gap:10px; }
        .media-item-row {
            background:#0a0d14; border:1px solid rgba(255,255,255,0.08); border-radius:12px; padding:10px;
            display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;
        }
        .media-item-left { display:flex; align-items:center; gap:10px; flex:1; min-width:220px; }
        .thumb-16x9 { width:92px; aspect-ratio:16/9; object-fit:cover; border-radius:7px; background:#000; flex-shrink:0; }
        .item-meta h4 { font-size:0.92rem; color:#fff; line-height:1.25; }
        .item-meta p { font-size:0.75rem; color:var(--muted); margin-top:3px; }
        .item-actions { display:flex; gap:6px; flex-wrap:wrap; }

        .table-scroll { overflow-x:auto; -webkit-overflow-scrolling:touch; }
        table { width:100%; border-collapse:collapse; font-size:0.8rem; min-width:480px; }
        th, td { padding:8px 9px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.08); }
        th { color:var(--gold); background:#07090f; }

        .bar-track { background:#07090f; height:12px; border-radius:999px; overflow:hidden; margin:5px 0 10px; }
        .bar-fill { height:100%; border-radius:999px; }
        .col-pills { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0 12px; }
        .col-pills label { display:inline-flex; align-items:center; gap:4px; background:#07090f; border:1px solid #222; padding:5px 9px; border-radius:7px; color:#fff; margin:0; cursor:pointer; }

        .traffic-bars { display:flex; align-items:flex-end; justify-content:space-between; gap:8px; height:115px; padding-top:16px; border-bottom:1px solid rgba(255,255,255,0.12); margin-bottom:8px; }
        .t-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; height:100%; justify-content:flex-end; }
        .t-bar-fill { width:100%; max-width:34px; background:linear-gradient(180deg, #ef4444, #991b1b); border-radius:6px 6px 0 0; min-height:4px; transition:height 0.4s; }
        .t-bar-val { font-size:0.7rem; font-weight:800; color:#fca5a5; }
        .t-bar-lbl { font-size:0.68rem; color:var(--muted); }
    </style>
</head>
<body>
    <header class="studio-header">
        <div class="header-row1">
            <div class="studio-brand">
                <svg viewBox="0 0 64 64" width="30" height="30" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;">
                    <rect x="3" y="3" width="58" height="58" rx="15" fill="#0d1018" stroke="#ef4444" stroke-width="4"/>
                    <circle cx="32" cy="32" r="20" fill="none" stroke="#f5b942" stroke-width="2.5" stroke-dasharray="6 4"/>
                    <polygon points="27,22 43,32 27,42" fill="#ef4444"/>
                </svg>
                Cinema<span>Nagari</span> Admin
            </div>
            <div class="header-actions">
                <a href="admin.php?export_sql=1" class="btn btn-green btn-xs">&#128190; .SQL</a>
                <a href="index.php" class="btn btn-dark btn-xs">Live Site</a>
                <a href="admin.php?logout=1" class="btn btn-red btn-xs">Exit</a>
            </div>
        </div>
        <nav class="pill-nav">
            <a href="admin.php?view=dashboard" class="<?php echo $view==='dashboard'?'active':''; ?>">&#128202; Dashboard &amp; Traffic</a>
            <a href="admin.php?view=search" class="<?php echo $view==='search'?'active':''; ?>">&#128269; Search &amp; Columns</a>
            <a href="admin.php?view=add" class="<?php echo $view==='add'?'active':''; ?>">&#10133; Add Title</a>
            <a href="admin.php?view=quick" class="<?php echo $view==='quick'?'active':''; ?>">&#9889; Quick Edit</a>
            <a href="admin.php?view=status" class="<?php echo $view==='status'?'active':''; ?>">&#128203; Lists &amp; Posters</a>
            <a href="admin.php?view=radar" class="<?php echo $view==='radar'?'active':''; ?>">&#128240; Release Radar</a>
            <a href="admin.php?view=tools" class="<?php echo $view==='tools'?'active':''; ?>">&#128295; SQL &amp; PIN</a>
        </nav>
    </header>

    <div class="wrap">
        <?php if ($flash_msg !== ''): ?>
            <div class="alert <?php echo $flash_type; ?>"><?php echo htmlspecialchars($flash_msg); ?></div>
        <?php endif; ?>

        <?php
        // ==========================================
        // FULL EDIT PANEL
        // ==========================================
        if ($full_edit_row):
            $f_bcls = status_border_class($full_edit_row['Upcoming_or_Notwatch']);
        ?>
            <div class="card <?php echo $f_bcls; ?>" style="border-color:var(--gold);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <h3>&#9998; Edit #<?php echo $full_edit_row['id']; ?>: <?php echo htmlspecialchars($full_edit_row['movie_name']); ?></h3>
                    <a href="admin.php?view=<?php echo $view; ?>" class="btn btn-dark btn-xs">&times; Close</a>
                </div>

                <div style="margin-bottom:12px;">
                    <?php echo php_poster_img($full_edit_row['trailer_link'], $full_edit_row['movie_name'], '', 'width:240px;max-width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:10px;border:1px solid var(--gold);'); ?>
                </div>

                <form method="POST">
                    <input type="hidden" name="action_full_edit_save" value="1">
                    <input type="hidden" name="edit_id" value="<?php echo $full_edit_row['id']; ?>">
                    <div class="form-grid">
                        <div><label>Name</label><input type="text" id="feName" name="movie_name" value="<?php echo htmlspecialchars($full_edit_row['movie_name']); ?>" required></div>
                        <div><label>Type</label>
                            <select name="movie_or_series">
                                <option value="movie" <?php if($full_edit_row['movie_or_series']==='movie') echo 'selected'; ?>>Movie</option>
                                <option value="series" <?php if($full_edit_row['movie_or_series']==='series') echo 'selected'; ?>>Series</option>
                            </select>
                        </div>
                        <div><label>Year</label><input type="number" id="feYear" name="release_year" value="<?php echo htmlspecialchars($full_edit_row['release_year']); ?>"></div>
                        <div><label>Watch Status</label>
                            <select name="Upcoming_or_Notwatch">
                                <option value="Watched" <?php if(strtolower($full_edit_row['Upcoming_or_Notwatch'])==='watched') echo 'selected'; ?>>Watched (Green)</option>
                                <option value="Notwatch" <?php if(strtolower($full_edit_row['Upcoming_or_Notwatch'])!=='watched' && strtolower($full_edit_row['Upcoming_or_Notwatch'])!=='upcoming') echo 'selected'; ?>>Notwatch (Red)</option>
                                <option value="Upcoming" <?php if(strtolower($full_edit_row['Upcoming_or_Notwatch'])==='upcoming') echo 'selected'; ?>>Upcoming (Blue)</option>
                            </select>
                        </div>
                        <div><label>Rating</label><input type="text" name="rating" value="<?php echo htmlspecialchars($full_edit_row['rating']); ?>"></div>
                        <div><label>Genre</label><input type="text" name="genre" value="<?php echo htmlspecialchars($full_edit_row['genre']); ?>"></div>
                        <div><label>Language</label><input type="text" name="language" value="<?php echo htmlspecialchars($full_edit_row['language']); ?>"></div>
                        <div><label>Director</label><input type="text" name="director" value="<?php echo htmlspecialchars($full_edit_row['director']); ?>"></div>
                        <div><label>Theater Date</label><input type="date" name="theater_release_date" value="<?php echo htmlspecialchars($full_edit_row['theater_release_date']); ?>"></div>
                        <div><label>OTT Date</label><input type="date" name="ott_release_date" value="<?php echo htmlspecialchars($full_edit_row['ott_release_date']); ?>"></div>
                        <div><label>OTT Platform</label><input type="text" name="ott_platform_available" value="<?php echo htmlspecialchars($full_edit_row['ott_platform_available']); ?>"></div>
                        <div><label>Runtime / Episodes</label><input type="text" name="runtime_or_total_episode" value="<?php echo htmlspecialchars($full_edit_row['runtime_or_total_episode']); ?>"></div>
                        <div><label>Budget</label><input type="text" name="budget" value="<?php echo htmlspecialchars($full_edit_row['budget']); ?>"></div>
                        <div><label>Collection</label><input type="text" name="collection" value="<?php echo htmlspecialchars($full_edit_row['collection']); ?>"></div>
                        <div><label>Box Office Result</label><input type="text" name="box_office_result" value="<?php echo htmlspecialchars($full_edit_row['box_office_result']); ?>"></div>
                        <div style="grid-column:1/-1;"><label>Cast</label><textarea name="cast" rows="2"><?php echo htmlspecialchars($full_edit_row['cast']); ?></textarea></div>
                        <div style="grid-column:1/-1;">
                            <label>YouTube Trailer Link</label>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <input type="text" id="feTrailer" name="trailer_link" value="<?php echo htmlspecialchars($full_edit_row['trailer_link']); ?>" style="flex:1;">
                                <button type="button" class="btn btn-cyan btn-xs" onclick="searchYouTubeTrailer('feName', 'feYear')">&#128269; YouTube</button>
                                <button type="button" class="btn btn-dark btn-xs" onclick="pasteTrailerLink('feTrailer')">&#128203; Paste</button>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top:14px;">
                        <button type="submit" class="btn btn-gold">&#128190; Save Changes</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php
        // ==========================================
        // VIEW 1: DASHBOARD, CHARTS & TRAFFIC ANALYSIS
        // ==========================================
        if ($view === 'dashboard'):
            $today = date('Y-m-d');
            $total_media = intval(scalar_val("SELECT COUNT(*) FROM movies"));
            $total_movies = intval(scalar_val("SELECT COUNT(*) FROM movies WHERE movie_or_series='movie'"));
            $total_series = intval(scalar_val("SELECT COUNT(*) FROM movies WHERE movie_or_series='series'"));
            $watched_cnt = intval(scalar_val("SELECT COUNT(*) FROM movies WHERE LOWER(TRIM(Upcoming_or_Notwatch))='watched'"));
            $upcoming_cnt = intval(scalar_val("SELECT COUNT(*) FROM movies WHERE LOWER(TRIM(Upcoming_or_Notwatch))='upcoming'"));
            $notwatch_cnt = max(0, $total_media - $watched_cnt - $upcoming_cnt);

            $today_views = intval(scalar_val("SELECT COUNT(*) FROM movie_views WHERE view_date='$today'"));
            $total_views = intval(scalar_val("SELECT COUNT(*) FROM movie_views"));
            $unique_sessions = intval(scalar_val("SELECT COUNT(*) FROM movie_views WHERE view_type='site_visit'"));
            $detail_opens = intval(scalar_val("SELECT COUNT(*) FROM movie_views WHERE view_type='detail'"));

            $w_pct = $total_media > 0 ? round(($watched_cnt / $total_media) * 100, 1) : 0;
            $nw_pct = $total_media > 0 ? round(($notwatch_cnt / $total_media) * 100, 1) : 0;
            $up_pct = $total_media > 0 ? round(($upcoming_cnt / $total_media) * 100, 1) : 0;

            $days_data = array();
            $max_day_hits = 1;
            for ($d = 6; $d >= 0; $d--) {
                $dt = date('Y-m-d', strtotime("-$d days"));
                $lbl = date('d M', strtotime("-$d days"));
                $hits = intval(scalar_val("SELECT COUNT(*) FROM movie_views WHERE view_date='$dt'"));
                if ($hits > $max_day_hits) $max_day_hits = $hits;
                $days_data[] = array('label' => $lbl, 'hits' => $hits);
            }
        ?>
            <div class="kpi-grid">
                <div class="kpi"><small>Total Titles</small><strong><?php echo $total_media; ?></strong></div>
                <div class="kpi"><small>Movies / Series</small><strong><?php echo $total_movies; ?> / <?php echo $total_series; ?></strong></div>
                <div class="kpi st-watched"><small>Watched (Green)</small><strong style="color:var(--green);"><?php echo $watched_cnt; ?></strong></div>
                <div class="kpi st-notwatch"><small>Not Watched (Red)</small><strong style="color:var(--red);"><?php echo $notwatch_cnt; ?></strong></div>
                <div class="kpi st-upcoming"><small>Upcoming (Blue)</small><strong style="color:var(--cyan);"><?php echo $upcoming_cnt; ?></strong></div>
                <div class="kpi"><small>Today / Total Hits</small><strong style="color:var(--red);"><?php echo $today_views; ?> / <?php echo $total_views; ?></strong></div>
            </div>

            <div class="dash-two-col">
                <div class="card" style="margin-bottom:0;">
                    <h3 style="color:var(--gold);">Watch Status Distribution</h3>
                    <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
                        <div style="width:110px;height:110px;border-radius:50%;background:conic-gradient(#10b981 0% <?php echo $w_pct; ?>%, #ef4444 <?php echo $w_pct; ?>% <?php echo ($w_pct+$nw_pct); ?>%, #38bdf8 <?php echo ($w_pct+$nw_pct); ?>% 100%);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <div style="width:64px;height:64px;border-radius:50%;background:var(--card);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem;"><?php echo $total_media; ?></div>
                        </div>
                        <div style="flex:1;min-width:175px;">
                            <div style="display:flex;justify-content:space-between;font-size:0.8rem;"><span>&#128994; Watched</span><strong><?php echo $watched_cnt; ?> (<?php echo $w_pct; ?>%)</strong></div>
                            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $w_pct; ?>%;background:#10b981;"></div></div>

                            <div style="display:flex;justify-content:space-between;font-size:0.8rem;"><span>&#128308; Not Watched</span><strong><?php echo $notwatch_cnt; ?> (<?php echo $nw_pct; ?>%)</strong></div>
                            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $nw_pct; ?>%;background:#ef4444;"></div></div>

                            <div style="display:flex;justify-content:space-between;font-size:0.8rem;"><span>&#128309; Upcoming</span><strong><?php echo $upcoming_cnt; ?> (<?php echo $up_pct; ?>%)</strong></div>
                            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $up_pct; ?>%;background:#38bdf8;"></div></div>
                        </div>
                    </div>
                </div>

                <div class="card" style="margin-bottom:0;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <h3 style="color:var(--red);margin:0;">&#128200; Traffic &amp; Viewer Analysis</h3>
                        <span style="font-size:0.75rem;color:var(--muted);">Visits: <strong style="color:#fff;"><?php echo $unique_sessions; ?></strong> &bull; Opens: <strong style="color:#fff;"><?php echo $detail_opens; ?></strong></span>
                    </div>
                    <div class="traffic-bars">
                        <?php foreach ($days_data as $dd):
                            $h_pct = max(6, round(($dd['hits'] / $max_day_hits) * 100));
                        ?>
                            <div class="t-bar-col">
                                <span class="t-bar-val"><?php echo $dd['hits']; ?></span>
                                <div class="t-bar-fill" style="height:<?php echo $h_pct; ?>%;"></div>
                                <span class="t-bar-lbl"><?php echo $dd['label']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 style="color:var(--cyan);">&#128065; Top Most Viewed Movies &amp; Series (Audience Interest)</h3>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr><th>Rank</th><th>Title</th><th>Type</th><th>Year</th><th>OTT Platform</th><th>Total Views</th></tr>
                        </thead>
                        <tbody>
                        <?php
                        $top_v = cn_query("SELECT m.id, m.movie_name, m.movie_or_series, m.release_year, m.ott_platform_available, COUNT(v.id) AS views
                                           FROM movie_views v JOIN movies m ON v.movie_id = m.id
                                           WHERE v.movie_id > 0 GROUP BY v.movie_id ORDER BY views DESC LIMIT 8");
                        $rk = 1;
                        if ($top_v && cn_num_rows($top_v) > 0) {
                            while ($tv = cn_fetch_assoc($top_v)) {
                                echo "<tr>
                                    <td><strong>#$rk</strong></td>
                                    <td>" . htmlspecialchars($tv['movie_name']) . "</td>
                                    <td>" . strtoupper($tv['movie_or_series']) . "</td>
                                    <td>{$tv['release_year']}</td>
                                    <td>" . htmlspecialchars($tv['ott_platform_available'] ? $tv['ott_platform_available'] : 'N/A') . "</td>
                                    <td><strong style='color:#6ee7b7;'>{$tv['views']} views</strong></td>
                                </tr>";
                                $rk++;
                            }
                        } else {
                            echo "<tr><td colspan='6' style='color:var(--muted);'>No movie detail views recorded yet. Click any movie on the live site to track audience views!</td></tr>";
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3 style="color:var(--gold);">Recently Added Titles</h3>
                <div class="media-list">
                <?php
                $rec = cn_query("SELECT * FROM movies ORDER BY id DESC LIMIT 10");
                if ($rec) {
                    while ($r = cn_fetch_assoc($rec)) {
                        $bcls = status_border_class($r['Upcoming_or_Notwatch']);
                        $img = php_poster_img($r['trailer_link'], $r['movie_name']);
                        echo "<div class='media-item-row $bcls'>
                            <div class='media-item-left'>
                                $img
                                <div class='item-meta'>
                                    <h4>#{$r['id']} &bull; " . htmlspecialchars($r['movie_name']) . "</h4>
                                    <p>" . strtoupper($r['movie_or_series']) . " ({$r['release_year']}) &bull; " . htmlspecialchars($r['ott_platform_available'] ? $r['ott_platform_available'] : 'No OTT') . "</p>
                                </div>
                            </div>
                            <div class='item-actions'>
                                <a href='admin.php?view=dashboard&full_edit_id={$r['id']}' class='btn btn-gold btn-xs'>Edit</a>
                                <a href='admin.php?view=dashboard&mark_watched_id={$r['id']}' class='btn btn-green btn-xs'>&#10004;</a>
                                <a href='admin.php?view=dashboard&delete_id={$r['id']}' class='btn btn-red btn-xs' onclick=\"return confirm('Delete?')\">Del</a>
                            </div>
                        </div>";
                    }
                }
                ?>
                </div>
            </div>

        <?php
        // ==========================================
        // VIEW 2: SEARCH & MULTI-COLUMN VIEWER
        // ==========================================
        elseif ($view === 'search'):
            $sq = isset($_GET['sq']) ? trim($_GET['sq']) : '';
            $all_cols = array('id','movie_name','release_year','rating','genre','director','cast','theater_release_date','ott_release_date','language','budget','collection','movie_or_series','runtime_or_total_episode','box_office_result','ott_platform_available','Upcoming_or_Notwatch');
            $sel_cols = isset($_GET['cols']) && is_array($_GET['cols']) ? $_GET['cols'] : array('id','movie_name','release_year','ott_platform_available','Upcoming_or_Notwatch');

            $w_sql = "1=1";
            $ord_sql = "ORDER BY id DESC";
            if ($sq !== '') {
                $esc = cn_escape($sq);
                $w_sql = "(movie_name LIKE '%$esc%' OR cast LIKE '%$esc%' OR director LIKE '%$esc%' OR id = " . intval($sq) . ")";
                $ord_sql = "ORDER BY CASE WHEN LOWER(TRIM(movie_name)) = LOWER('$esc') THEN 1 WHEN LOWER(movie_name) LIKE LOWER('$esc%') THEN 2 ELSE 3 END ASC, id DESC";
            }
            $s_res = cn_query("SELECT * FROM movies WHERE $w_sql $ord_sql LIMIT 40");
        ?>
            <div class="card">
                <h3>Search &amp; Custom Column Display</h3>
                <form method="GET">
                    <input type="hidden" name="view" value="search">
                    <div style="display:flex;gap:8px;margin-bottom:10px;">
                        <input type="text" name="sq" value="<?php echo htmlspecialchars($sq); ?>" placeholder="Search title, ID, actor..." style="flex:1;">
                        <button type="submit" class="btn btn-gold">Search</button>
                    </div>
                    <details style="margin-bottom:10px;">
                        <summary style="cursor:pointer;color:var(--cyan);font-size:0.82rem;font-weight:700;">&#9881; Select Columns to Display (<?php echo count($sel_cols); ?> selected)</summary>
                        <div class="col-pills">
                            <?php foreach ($all_cols as $c): ?>
                                <label><input type="checkbox" name="cols[]" value="<?php echo $c; ?>" <?php if(in_array($c, $sel_cols)) echo 'checked'; ?>> <?php echo $c; ?></label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="btn btn-cyan btn-xs">Apply Columns</button>
                    </details>
                </form>

                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Poster</th>
                                <?php foreach ($sel_cols as $sc) echo "<th>" . htmlspecialchars($sc) . "</th>"; ?>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        if ($s_res && cn_num_rows($s_res) > 0) {
                            while ($row = cn_fetch_assoc($s_res)) {
                                $bcls = status_border_class($row['Upcoming_or_Notwatch']);
                                $img = php_poster_img($row['trailer_link'], $row['movie_name'], 'thumb-16x9', 'width:72px;');
                                echo "<tr class='$bcls'><td>$img</td>";
                                foreach ($sel_cols as $sc) echo "<td>" . htmlspecialchars((string)$row[$sc]) . "</td>";
                                echo "<td style='white-space:nowrap;'>
                                    <a href='admin.php?view=search&sq=" . urlencode($sq) . "&full_edit_id={$row['id']}' class='btn btn-gold btn-xs'>Edit</a>
                                    <a href='admin.php?view=search&sq=" . urlencode($sq) . "&delete_id={$row['id']}' class='btn btn-red btn-xs' onclick=\"return confirm('Delete?')\">Del</a>
                                </td></tr>";
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php
        // ==========================================
        // VIEW 3: ADD MOVIE / SERIES FORM
        // ==========================================
        elseif ($view === 'add'):
        ?>
            <div class="card">
                <h3>Add New Movie or Web Series</h3>
                <div id="dupAlertBox" style="display:none;background:rgba(239,68,68,0.18);border:1px solid var(--red);padding:10px;border-radius:9px;margin-bottom:12px;font-size:0.82rem;"></div>

                <div id="addPosterBox" style="display:none;margin-bottom:12px;">
                    <label>Live 16:9 Poster Preview:</label>
                    <img id="addPosterImg" src="" style="width:240px;max-width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:10px;border:2px solid var(--gold);">
                </div>

                <form method="POST">
                    <input type="hidden" name="action_add_movie" value="1">
                    <div class="form-grid">
                        <div style="grid-column:1/-1;">
                            <label>Movie / Series Name *</label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <input type="text" id="addName" name="movie_name" placeholder="Enter title..." oninput="checkDuplicateLive(this.value)" required style="flex:1;min-width:180px;">
                                <button type="button" class="btn btn-cyan" onclick="autoFillMovieZeroApi()">&#9889; Auto-Fill</button>
                            </div>
                            <small id="autoFillStatus" style="color:#9ca3af;display:block;margin-top:4px;"></small>
                        </div>
                        <div><label>Type</label>
                            <select id="addType" name="movie_or_series">
                                <option value="movie">Movie</option>
                                <option value="series">Web Series</option>
                            </select>
                        </div>
                        <div><label>Year</label><input type="number" id="addYear" name="release_year" value="<?php echo date('Y'); ?>"></div>
                        <div><label>Watch Status (3 Options)</label>
                            <select id="addStatus" name="Upcoming_or_Notwatch">
                                <option value="Watched">Watched (Green)</option>
                                <option value="Notwatch">Notwatch (Red)</option>
                                <option value="Upcoming">Upcoming (Blue)</option>
                            </select>
                        </div>
                        <div><label>Rating</label><input type="text" id="addRating" name="rating" placeholder="8.2"></div>
                        <div><label>Genre</label><input type="text" id="addGenre" name="genre" placeholder="Action/Thriller"></div>
                        <div><label>Language</label><input type="text" id="addLang" name="language" placeholder="Hindi"></div>
                        <div><label>Director</label><input type="text" id="addDirector" name="director"></div>
                        <div><label>Runtime / Episodes</label><input type="text" id="addRuntime" name="runtime_or_total_episode"></div>
                        <div><label>Theater Date</label><input type="date" id="addTheaterDate" name="theater_release_date"></div>
                        <div><label>OTT Date</label><input type="date" id="addOttDate" name="ott_release_date"></div>
                        <div><label>OTT Platform</label><input type="text" id="addOttPlatform" name="ott_platform_available"></div>
                        <div><label>Budget</label><input type="text" id="addBudget" name="budget"></div>
                        <div><label>Collection</label><input type="text" id="addCollection" name="collection"></div>
                        <div><label>Box Office Result</label><input type="text" id="addVerdict" name="box_office_result"></div>
                        <div style="grid-column:1/-1;"><label>Cast (Large Box)</label><textarea id="addCast" name="cast" rows="3"></textarea></div>
                        <div style="grid-column:1/-1;">
                            <label>YouTube Trailer Link</label>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <input type="text" id="addTrailer" name="trailer_link" placeholder="https://www.youtube.com/watch?v=..." oninput="updatePreviewImg(this.value, 'addPosterImg', 'addPosterBox')" style="flex:1;min-width:180px;">
                                <button type="button" class="btn btn-cyan btn-xs" onclick="searchYouTubeTrailer('addName', 'addYear')">&#128269; Search YouTube</button>
                                <button type="button" class="btn btn-dark btn-xs" onclick="pasteTrailerLink('addTrailer', 'addPosterImg', 'addPosterBox')">&#128203; Paste</button>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top:16px;">
                        <button type="submit" class="btn btn-gold" style="width:100%;">&#10133; Save to Database</button>
                    </div>
                </form>
            </div>

        <?php
        // ==========================================
        // VIEW 4: SINGLE-COLUMN QUICK EDIT
        // ==========================================
        elseif ($view === 'quick'):
            $editable_cols = array(
                'ott_platform_available' => 'OTT Platform Available',
                'trailer_link' => 'Trailer Link (YouTube)',
                'Upcoming_or_Notwatch' => 'Watch Status',
                'rating' => 'Rating',
                'ott_release_date' => 'OTT Release Date',
                'theater_release_date' => 'Theater Release Date',
                'box_office_result' => 'Box Office Result',
                'budget' => 'Budget',
                'collection' => 'Collection',
                'runtime_or_total_episode' => 'Runtime / Episodes',
                'genre' => 'Genre',
                'director' => 'Director',
                'cast' => 'Cast'
            );
            $sel_col = isset($_REQUEST['target_col']) && array_key_exists($_REQUEST['target_col'], $editable_cols) ? $_REQUEST['target_col'] : 'ott_platform_available';
            $q_lookup = isset($_GET['lookup']) ? trim($_GET['lookup']) : '';
            $cur_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

            if (isset($_POST['save_and_next']) && isset($_POST['next_id']) && intval($_POST['next_id']) > 0) {
                $cur_id = intval($_POST['next_id']);
            }

            if ($q_lookup !== '') {
                $esc_l = cn_escape($q_lookup);
                $r_find = cn_query("SELECT * FROM movies WHERE id = " . intval($q_lookup) . " OR movie_name LIKE '%$esc_l%' ORDER BY id ASC LIMIT 1");
                $qrow = cn_fetch_assoc($r_find);
                if ($qrow) $cur_id = intval($qrow['id']);
            } elseif ($cur_id > 0) {
                $r_find = cn_query("SELECT * FROM movies WHERE id = $cur_id LIMIT 1");
                $qrow = cn_fetch_assoc($r_find);
            } else {
                $r_find = cn_query("SELECT * FROM movies ORDER BY id ASC LIMIT 1");
                $qrow = cn_fetch_assoc($r_find);
                if ($qrow) $cur_id = intval($qrow['id']);
            }

            $prev_id = 0; $next_id = 0;
            if ($cur_id > 0) {
                $rp = cn_query("SELECT id FROM movies WHERE id < $cur_id ORDER BY id DESC LIMIT 1");
                if ($rpr = cn_fetch_assoc($rp)) $prev_id = intval($rpr['id']);
                $rn = cn_query("SELECT id FROM movies WHERE id > $cur_id ORDER BY id ASC LIMIT 1");
                if ($rnr = cn_fetch_assoc($rn)) $next_id = intval($rnr['id']);
            }
        ?>
            <div class="card">
                <h3>Single-Column Quick Edit</h3>
                <form method="GET" class="form-grid" style="margin-bottom:14px;">
                    <input type="hidden" name="view" value="quick">
                    <input type="hidden" name="id" value="<?php echo $cur_id; ?>">
                    <div>
                        <label>1. Select Column</label>
                        <select name="target_col" onchange="this.form.submit()">
                            <?php foreach ($editable_cols as $ck => $cl): ?>
                                <option value="<?php echo $ck; ?>" <?php if($sel_col===$ck) echo 'selected'; ?>><?php echo $cl; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>2. Jump by Name or ID</label>
                        <div style="display:flex;gap:6px;">
                            <input type="text" name="lookup" value="<?php echo htmlspecialchars($q_lookup); ?>" placeholder="Name or ID...">
                            <button type="submit" class="btn btn-cyan">Go</button>
                        </div>
                    </div>
                </form>

                <?php if (isset($qrow) && $qrow):
                    $qbcls = status_border_class($qrow['Upcoming_or_Notwatch']);
                ?>
                    <div class="card <?php echo $qbcls; ?>" style="background:#080a10;">
                        <div style="margin-bottom:10px;">
                            <?php echo php_poster_img($qrow['trailer_link'], $qrow['movie_name'], '', 'width:220px;max-width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:9px;border:1px solid var(--gold);'); ?>
                        </div>
                        <h4>#<?php echo $qrow['id']; ?> &bull; <?php echo htmlspecialchars($qrow['movie_name']); ?> (<?php echo $qrow['release_year']; ?>)</h4>
                        <p style="font-size:0.78rem;color:var(--muted);margin-bottom:12px;">Status: <?php echo htmlspecialchars($qrow['Upcoming_or_Notwatch']); ?></p>

                        <form method="POST">
                            <input type="hidden" name="action_single_col_save" value="1">
                            <input type="hidden" name="edit_id" value="<?php echo $qrow['id']; ?>">
                            <input type="hidden" name="target_col" value="<?php echo $sel_col; ?>">
                            <input type="hidden" name="next_id" value="<?php echo $next_id; ?>">

                            <label style="color:var(--gold);"><?php echo $editable_cols[$sel_col]; ?>:</label>
                            <?php if ($sel_col === 'Upcoming_or_Notwatch'): ?>
                                <select name="col_value">
                                    <option value="Watched" <?php if(strtolower($qrow[$sel_col])==='watched') echo 'selected'; ?>>Watched</option>
                                    <option value="Notwatch" <?php if(strtolower($qrow[$sel_col])==='notwatch') echo 'selected'; ?>>Notwatch</option>
                                    <option value="Upcoming" <?php if(strtolower($qrow[$sel_col])==='upcoming') echo 'selected'; ?>>Upcoming</option>
                                </select>
                            <?php elseif (strpos($sel_col, '_date') !== false): ?>
                                <input type="date" name="col_value" value="<?php echo htmlspecialchars((string)$qrow[$sel_col]); ?>">
                            <?php else: ?>
                                <input type="text" name="col_value" value="<?php echo htmlspecialchars((string)$qrow[$sel_col]); ?>" autofocus>
                            <?php endif; ?>

                            <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;">
                                <?php if ($prev_id > 0): ?>
                                    <a href="admin.php?view=quick&target_col=<?php echo $sel_col; ?>&id=<?php echo $prev_id; ?>" class="btn btn-dark">&#9664; Prev</a>
                                <?php endif; ?>
                                <button type="submit" name="save_only" class="btn btn-cyan">Save</button>
                                <?php if ($next_id > 0): ?>
                                    <button type="submit" name="save_and_next" class="btn btn-gold">Save &amp; Next &#9654;</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

        <?php
        // ==========================================
        // VIEW 5: NOT WATCHED, UPCOMING & BROKEN POSTERS
        // ==========================================
        elseif ($view === 'status'):
            $mode = isset($_GET['mode']) ? $_GET['mode'] : 'notwatch';
            $w_clause = "LOWER(TRIM(Upcoming_or_Notwatch)) != 'watched' AND LOWER(TRIM(Upcoming_or_Notwatch)) != 'upcoming'";
            if ($mode === 'upcoming') {
                $w_clause = "LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming'";
            } elseif ($mode === 'broken') {
                $w_clause = "(trailer_link IS NULL OR trailer_link = '' OR (trailer_link NOT LIKE '%youtube.com%' AND trailer_link NOT LIKE '%youtu.be%'))";
            }
            $list_res = cn_query("SELECT * FROM movies WHERE $w_clause ORDER BY release_year DESC, id DESC LIMIT 80");
        ?>
            <div class="card">
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;">
                    <a href="admin.php?view=status&mode=notwatch" class="btn <?php echo $mode==='notwatch'?'btn-red':'btn-dark'; ?> btn-xs">&#128308; Not Watched</a>
                    <a href="admin.php?view=status&mode=upcoming" class="btn <?php echo $mode==='upcoming'?'btn-cyan':'btn-dark'; ?> btn-xs">&#128309; Upcoming</a>
                    <a href="admin.php?view=status&mode=broken" class="btn <?php echo $mode==='broken'?'btn-gold':'btn-dark'; ?> btn-xs">&#128444; Broken/Missing Posters</a>
                </div>

                <div class="media-list">
                <?php
                if ($list_res && cn_num_rows($list_res) > 0) {
                    while ($r = cn_fetch_assoc($list_res)) {
                        $bcls = status_border_class($r['Upcoming_or_Notwatch']);
                        $yt_s = "https://www.youtube.com/results?search_query=" . urlencode($r['movie_name'] . ' ' . $r['release_year'] . ' official trailer');
                        $img = php_poster_img($r['trailer_link'], $r['movie_name']);
                        echo "<div class='media-item-row $bcls'>
                            <div class='media-item-left'>
                                $img
                                <div class='item-meta'>
                                    <h4>" . htmlspecialchars($r['movie_name']) . " ({$r['release_year']})</h4>
                                    <p>Theater: " . ($r['theater_release_date'] ? $r['theater_release_date'] : 'TBA') . " | OTT: " . ($r['ott_release_date'] ? $r['ott_release_date'] : 'Soon') . " (" . htmlspecialchars($r['ott_platform_available'] ? $r['ott_platform_available'] : 'N/A') . ")</p>
                                </div>
                            </div>
                            <div class='item-actions'>
                                <a href='$yt_s' target='_blank' class='btn btn-dark btn-xs'>&#128269; Trailer</a>
                                <a href='admin.php?view=status&mode=$mode&mark_watched_id={$r['id']}' class='btn btn-green btn-xs'>&#10004; Watched</a>
                                <a href='admin.php?view=status&mode=$mode&full_edit_id={$r['id']}' class='btn btn-gold btn-xs'>Edit</a>
                            </div>
                        </div>";
                    }
                } else {
                    echo "<p style='color:var(--muted);'>No records found.</p>";
                }
                ?>
                </div>
            </div>

        <?php
        // ==========================================
        // VIEW 6: RELEASE & POSTPONE NEWS RADAR (2020+)
        // ==========================================
        elseif ($view === 'radar'):
            $today = date('Y-m-d');
            $th_radar = cn_query("SELECT * FROM movies WHERE release_year >= 2020 AND (
                (theater_release_date IS NOT NULL AND theater_release_date >= '$today')
                OR (LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming' AND (theater_release_date IS NULL OR theater_release_date = '') AND movie_or_series = 'movie')
            ) ORDER BY CASE WHEN theater_release_date IS NULL OR theater_release_date = '' THEN 1 ELSE 0 END, theater_release_date ASC");

            $ott_radar = cn_query("SELECT * FROM movies WHERE release_year >= 2020 AND (
                (ott_release_date IS NOT NULL AND ott_release_date >= '$today')
                OR ((ott_release_date IS NULL OR ott_release_date = '') AND ((theater_release_date IS NOT NULL AND theater_release_date != '' AND theater_release_date <= '$today') OR (movie_or_series = 'series' AND LOWER(TRIM(Upcoming_or_Notwatch)) = 'upcoming')))
            ) ORDER BY CASE WHEN ott_release_date IS NULL OR ott_release_date = '' THEN 1 ELSE 0 END, ott_release_date ASC");
        ?>
            <div class="card">
                <h3>Release &amp; Postpone Radar (2020+)</h3>
                <p style="color:var(--muted);font-size:0.8rem;margin-bottom:12px;">One-click master scan checks all upcoming Theater &amp; OTT titles for postpone news.</p>
                <button type="button" id="masterRadarScanBtn" class="btn btn-gold" style="width:100%;" onclick="scanAllUpcomingPostponeNews()">&#128269; Scan All Upcoming &amp; Postpone News</button>
                <div id="radarScanSummary" style="margin-top:10px;display:none;background:#07090f;border:1px solid var(--cyan);padding:10px;border-radius:9px;font-size:0.82rem;"></div>
            </div>

            <div class="card">
                <h3 style="color:var(--cyan);">&#127916; Upcoming Theater Dates</h3>
                <div class="media-list">
                <?php
                if ($th_radar && cn_num_rows($th_radar) > 0) {
                    while ($tr = cn_fetch_assoc($th_radar)) {
                        $img = php_poster_img($tr['trailer_link'], $tr['movie_name']);
                        $gnews = "https://news.google.com/search?q=" . urlencode($tr['movie_name'] . " " . $tr['release_year'] . " release date postponed");
                        echo "<div class='media-item-row st-upcoming radar-row' data-title='" . htmlspecialchars($tr['movie_name'], ENT_QUOTES) . "' data-year='{$tr['release_year']}' data-kind='theater'>
                            <div class='media-item-left'>
                                $img
                                <div class='item-meta'>
                                    <h4>" . htmlspecialchars($tr['movie_name']) . " ({$tr['release_year']})</h4>
                                    <p>Theater: <strong>" . ($tr['theater_release_date'] ? $tr['theater_release_date'] : 'TBA') . "</strong></p>
                                    <div class='radar-news-cell' style='margin-top:4px;'><a href='$gnews' target='_blank' style='color:#9ca3af;font-size:0.75rem;'>Check News &rarr;</a></div>
                                </div>
                            </div>
                            <form method='POST' class='item-actions'>
                                <input type='hidden' name='action_update_radar_date' value='1'>
                                <input type='hidden' name='radar_id' value='{$tr['id']}'>
                                <input type='hidden' name='date_field' value='theater_release_date'>
                                <input type='date' name='new_date' value='{$tr['theater_release_date']}' style='width:130px;padding:5px;font-size:0.78rem;'>
                                <button type='submit' class='btn btn-cyan btn-xs'>Save</button>
                                " . ($tr['theater_release_date'] ? "<button type='submit' name='shift_days' value='7' class='btn btn-dark btn-xs'>+7d</button>" : "") . "
                                <button type='submit' name='clear_tba' value='1' class='btn btn-red btn-xs'>TBA</button>
                            </form>
                        </div>";
                    }
                }
                ?>
                </div>
            </div>

            <div class="card">
                <h3 style="color:var(--gold);">&#128250; Coming Soon on OTT</h3>
                <div class="media-list">
                <?php
                if ($ott_radar && cn_num_rows($ott_radar) > 0) {
                    while ($or = cn_fetch_assoc($ott_radar)) {
                        $img = php_poster_img($or['trailer_link'], $or['movie_name']);
                        $gnews = "https://news.google.com/search?q=" . urlencode($or['movie_name'] . " " . $or['release_year'] . " OTT release date");
                        echo "<div class='media-item-row st-upcoming radar-row' data-title='" . htmlspecialchars($or['movie_name'], ENT_QUOTES) . "' data-year='{$or['release_year']}' data-kind='ott'>
                            <div class='media-item-left'>
                                $img
                                <div class='item-meta'>
                                    <h4>" . htmlspecialchars($or['movie_name']) . "</h4>
                                    <p>OTT: <strong>" . ($or['ott_release_date'] ? $or['ott_release_date'] : 'Coming Soon') . "</strong> (" . htmlspecialchars($or['ott_platform_available'] ? $or['ott_platform_available'] : 'TBA') . ")</p>
                                    <div class='radar-news-cell' style='margin-top:4px;'><a href='$gnews' target='_blank' style='color:#9ca3af;font-size:0.75rem;'>Check OTT News &rarr;</a></div>
                                </div>
                            </div>
                            <form method='POST' class='item-actions'>
                                <input type='hidden' name='action_update_radar_date' value='1'>
                                <input type='hidden' name='radar_id' value='{$or['id']}'>
                                <input type='hidden' name='date_field' value='ott_release_date'>
                                <input type='date' name='new_date' value='{$or['ott_release_date']}' style='width:130px;padding:5px;font-size:0.78rem;'>
                                <button type='submit' class='btn btn-gold btn-xs'>Save</button>
                                <button type='submit' name='clear_tba' value='1' class='btn btn-red btn-xs'>TBA</button>
                            </form>
                        </div>";
                    }
                }
                ?>
                </div>
            </div>

        <?php
        // ==========================================
        // VIEW 7: ACTOR/DIRECTOR FIXER, SQL CONSOLE & CHANGE PIN
        // ==========================================
        elseif ($view === 'tools'):
        ?>
            <div class="card">
                <h3 style="color:var(--gold);">Actor &amp; Director Bulk Name Fixer</h3>
                <form method="POST" class="form-grid">
                    <input type="hidden" name="action_fix_person" value="1">
                    <div>
                        <label>Field</label>
                        <select name="person_role">
                            <option value="cast">Actor (Cast)</option>
                            <option value="director">Director</option>
                        </select>
                    </div>
                    <div><label>Old Name</label><input type="text" name="old_name" placeholder="e.g. Shahrukh Khan" required></div>
                    <div><label>New Name</label><input type="text" name="new_name" placeholder="e.g. Shah Rukh Khan" required></div>
                    <div style="display:flex;align-items:end;"><button type="submit" class="btn btn-gold" style="width:100%;">Rename All</button></div>
                </form>
            </div>

            <div class="card">
                <h3 style="color:var(--cyan);">Custom SQL Console</h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:10px;">
                    <button type="button" class="btn btn-dark btn-xs" onclick="setSqlCmd('DESCRIBE movies;')">Columns Info</button>
                    <button type="button" class="btn btn-dark btn-xs" onclick="setSqlCmd('SHOW TABLE STATUS;')">Table Info</button>
                    <button type="button" class="btn btn-dark btn-xs" onclick="setSqlCmd('SELECT Upcoming_or_Notwatch, COUNT(*) AS Total FROM movies GROUP BY Upcoming_or_Notwatch;')">Status Count</button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action_run_sql" value="1">
                    <textarea id="sqlTextarea" name="custom_sql" rows="3" placeholder="SELECT * FROM movies LIMIT 10;"><?php echo htmlspecialchars($sql_executed); ?></textarea>
                    <button type="submit" class="btn btn-gold" style="margin-top:8px;">&#9654; Run SQL</button>
                </form>

                <?php if (is_array($sql_result_rows) && count($sql_result_rows) > 0): ?>
                    <div class="table-scroll" style="margin-top:12px;">
                        <table>
                            <thead><tr><?php foreach (array_keys($sql_result_rows[0]) as $cn) echo "<th>" . htmlspecialchars($cn) . "</th>"; ?></tr></thead>
                            <tbody>
                                <?php foreach ($sql_result_rows as $sr): ?>
                                    <tr><?php foreach ($sr as $v) echo "<td>" . htmlspecialchars((string)$v) . "</td>"; ?></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>&#128272; Change Admin Security PIN</h3>
                <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="hidden" name="action_change_pin" value="1">
                    <input type="text" name="new_admin_pin" placeholder="New PIN (Min 4 chars)" required style="flex:1;">
                    <button type="submit" class="btn btn-cyan">Update PIN</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function extractYt(url) {
            if (!url) return '';
            var m = url.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?|shorts|live)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i);
            return (m && m[1]) ? m[1] : '';
        }

        function updatePreviewImg(url, imgId, boxId) {
            var id = extractYt(url);
            var img = document.getElementById(imgId);
            var box = boxId ? document.getElementById(boxId) : img;
            if (id && img) {
                img.src = 'https://img.youtube.com/vi/' + id + '/hqdefault.jpg';
                if (box) box.style.display = 'block';
            } else if (box) {
                box.style.display = 'none';
            }
        }

        function searchYouTubeTrailer(nameId, yearId) {
            var name = document.getElementById(nameId).value.trim();
            var year = document.getElementById(yearId) ? document.getElementById(yearId).value.trim() : '';
            if (!name) { alert('Enter Movie/Series name first!'); return; }
            window.open('https://www.youtube.com/results?search_query=' + encodeURIComponent(name + ' ' + year + ' official trailer'), '_blank');
        }

        function pasteTrailerLink(inputId, imgId, boxId) {
            if (navigator.clipboard && navigator.clipboard.readText) {
                navigator.clipboard.readText().then(function(text) {
                    var inp = document.getElementById(inputId);
                    inp.value = text.trim();
                    if (imgId) updatePreviewImg(inp.value, imgId, boxId);
                }).catch(function() {
                    var manual = prompt('Paste YouTube URL:');
                    if (manual) { document.getElementById(inputId).value = manual.trim(); if (imgId) updatePreviewImg(manual.trim(), imgId, boxId); }
                });
            } else {
                var manual = prompt('Paste YouTube URL:');
                if (manual) { document.getElementById(inputId).value = manual.trim(); if (imgId) updatePreviewImg(manual.trim(), imgId, boxId); }
            }
        }

        var dupTimer = null;
        function checkDuplicateLive(val) {
            if (dupTimer) clearTimeout(dupTimer);
            var box = document.getElementById('dupAlertBox');
            if (!val || val.trim().length < 2) { box.style.display = 'none'; return; }
            dupTimer = setTimeout(function() {
                fetch('admin.php?ajax_check_dup=' + encodeURIComponent(val.trim()))
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data.exists && data.matches.length > 0) {
                            var links = [];
                            for (var i = 0; i < data.matches.length; i++) {
                                var m = data.matches[i];
                                links.push('<strong>' + m.movie_name + '</strong> (' + m.release_year + ') <a href="admin.php?view=add&full_edit_id=' + m.id + '" style="color:#ffd97d;">[Edit #' + m.id + ']</a>');
                            }
                            box.innerHTML = '&#9888; Already in DB: ' + links.join(' | ');
                            box.style.display = 'block';
                        } else {
                            box.style.display = 'none';
                        }
                    });
            }, 300);
        }

        function autoFillMovieZeroApi() {
            var title = document.getElementById('addName').value.trim();
            var statusEl = document.getElementById('autoFillStatus');
            if (!title) { alert('Enter Movie/Series name first!'); return; }
            statusEl.textContent = 'Fetching details (No API Key)...';

            fetch('https://itunes.apple.com/search?term=' + encodeURIComponent(title) + '&media=movie&limit=1')
                .then(function(r) { return r.json(); })
                .then(function(idata) {
                    if (idata.results && idata.results.length > 0) {
                        var item = idata.results[0];
                        if (item.releaseDate) {
                            document.getElementById('addYear').value = item.releaseDate.substring(0, 4);
                            document.getElementById('addTheaterDate').value = item.releaseDate.substring(0, 10);
                        }
                        if (item.artistName) document.getElementById('addDirector').value = item.artistName;
                        if (item.primaryGenreName) document.getElementById('addGenre').value = item.primaryGenreName;
                        if (item.trackTimeMillis) {
                            var mins = Math.round(item.trackTimeMillis / 60000);
                            document.getElementById('addRuntime').value = Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm';
                        }
                    }
                    return fetch('https://en.wikipedia.org/api/rest_v1/page/summary/' + encodeURIComponent(title.replace(/\s+/g, '_')));
                })
                .then(function(wr) { return wr.ok ? wr.json() : null; })
                .then(function(wdata) {
                    if (wdata && wdata.extract) {
                        var txt = wdata.extract;
                        if (txt.toLowerCase().indexOf('series') !== -1) document.getElementById('addType').value = 'series';
                        var castMatch = txt.match(/starring ([A-Z][a-zA-Z\s,\.]+?)(?:\.| It | The | A )/i);
                        if (castMatch) document.getElementById('addCast').value = castMatch[1].replace(/\s+and\s+/g, ', ').trim();
                    }
                    statusEl.innerHTML = '<span style="color:#6ee7b7;">&#10004; Filled! Now click Search YouTube for trailer.</span>';
                })
                .catch(function() {
                    statusEl.innerHTML = '<span style="color:#fbbf24;">Partial info loaded.</span>';
                });
        }

        function setSqlCmd(q) { document.getElementById('sqlTextarea').value = q; }

        function scanAllUpcomingPostponeNews() {
            var rows = document.querySelectorAll('.radar-row');
            var btn = document.getElementById('masterRadarScanBtn');
            var summary = document.getElementById('radarScanSummary');
            if (rows.length === 0) { alert('No upcoming 2020+ titles.'); return; }

            btn.disabled = true;
            btn.textContent = 'Scanning ' + rows.length + ' Titles...';
            summary.style.display = 'block';
            summary.innerHTML = '&#9203; Checking live Google News feeds...';

            var alerts = 0, done = 0;
            Array.prototype.forEach.call(rows, function(row, idx) {
                var title = row.getAttribute('data-title');
                var year = row.getAttribute('data-year');
                var kind = row.getAttribute('data-kind');
                var cell = row.querySelector('.radar-news-cell');
                var q = title + ' ' + year + (kind === 'ott' ? ' OTT release date' : ' movie release date postponed');
                var rssUrl = 'https://news.google.com/rss/search?q=' + encodeURIComponent(q) + '&hl=en-IN&gl=IN&ceid=IN:en';

                setTimeout(function() {
                    fetch('https://api.rss2json.com/v1/api.json?rss_url=' + encodeURIComponent(rssUrl))
                        .then(function(r) { return r.json(); })
                        .then(function(data) {
                            if (data.items && data.items.length > 0) {
                                var h = data.items[0].title;
                                var l = data.items[0].link;
                                var lh = h.toLowerCase();
                                if (lh.indexOf('postpone') !== -1 || lh.indexOf('delay') !== -1 || lh.indexOf('new release') !== -1) {
                                    alerts++;
                                    cell.innerHTML = '<strong style="color:#fca5a5;font-size:0.75rem;">&#9888; POSTPONE NEWS:</strong> <a href="' + l + '" target="_blank" style="color:#ffd97d;font-size:0.75rem;">' + h + '</a>';
                                } else {
                                    cell.innerHTML = '<a href="' + l + '" target="_blank" style="color:#7dd3fc;font-size:0.75rem;">&#128240; ' + h + '</a>';
                                }
                            }
                        })
                        .finally(function() {
                            done++;
                            if (done >= rows.length) {
                                btn.disabled = false;
                                btn.innerHTML = '&#128269; Scan All Upcoming &amp; Postpone News';
                                summary.innerHTML = '&#10004; Done! Checked ' + rows.length + ' titles &bull; <strong style="color:#fca5a5;">' + alerts + ' Postpone Alerts</strong>.';
                            }
                        });
                }, idx * 250);
            });
        }
    </script>
</body>
</html>