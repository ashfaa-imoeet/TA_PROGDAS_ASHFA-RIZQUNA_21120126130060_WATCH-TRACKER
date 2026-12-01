<?php
session_start();
require_once 'JournalManager.php';

$manager = new JournalManager();
$toast = "";
$mascotMood = "welcome";
$shuffleRecs = false;
$editLogId = $_GET['edit_log'] ?? '';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['current_user']);
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'auth') {
        $res = $manager->loginOrRegister(
            $_POST['username'] ?? '',
            $_POST['password'] ?? '',
            $_POST['genres'] ?? []
        );
        if ($res !== "SUCCESS") {
            $toast = $res;
        }
    } elseif (isset($_SESSION['current_user'])) {
        $user = $_SESSION['current_user'];

        if ($formAction === 'log_media') {
            $selectedId = $_POST['item_id'] ?? '';
            $customTitle = trim($_POST['custom_title'] ?? '');
            $progress = $_POST['progress'] ?? 'Selesai';

            if ($customTitle !== '') {
                $toast = $manager->logCustomEntry(
                    $user,
                    $customTitle,
                    $_POST['custom_type'] ?? 'Film',
                    $_POST['custom_genre'] ?? 'Slice of Life',
                    $progress,
                    (float) ($_POST['rating'] ?? 5.0),
                    $_POST['note'] ?? ''
                );
            } else {
                $toast = $manager->logEntry(
                    $user,
                    $selectedId,
                    $progress,
                    (float) ($_POST['rating'] ?? 5.0),
                    $_POST['note'] ?? ''
                );
            }
            $mascotMood = "logged";
        } elseif ($formAction === 'update_log') {
            $toast = $manager->updateLogEntry(
                $user,
                $_POST['log_id'] ?? '',
                $_POST['edit_title'] ?? '',
                $_POST['edit_type'] ?? 'Film',
                $_POST['edit_genre'] ?? 'Slice of Life',
                $_POST['edit_progress'] ?? 'Selesai',
                (float) ($_POST['edit_rating'] ?? 5.0),
                $_POST['edit_note'] ?? ''
            );
            $mascotMood = "edited";
        } elseif ($formAction === 'delete_selected_logs') {
            $toast = $manager->deleteSelectedLogs($user, $_POST['selected_logs'] ?? []);
            $mascotMood = "deleted";
        } elseif ($formAction === 'delete_selected_activities') {
            $toast = $manager->deleteSelectedActivities($user, $_POST['selected_activities'] ?? []);
            $mascotMood = "deleted";
        } elseif ($formAction === 'add_up_next') {
            $toast = $manager->addToUpNext(
                $user,
                $_POST['queue_title'] ?? '',
                $_POST['queue_progress'] ?? 'Belum dimulai'
            );
            $mascotMood = "queue";
        } elseif ($formAction === 'update_queue_progress') {
            $toast = $manager->updateQueueProgress(
                $user,
                $_POST['queue_id'] ?? '',
                $_POST['progress_value'] ?? 'Belum dimulai'
            );
            $mascotMood = "edited";
        } elseif ($formAction === 'delete_selected_queue') {
            $toast = $manager->deleteSelectedQueue($user, $_POST['selected_queue'] ?? []);
            $mascotMood = "deleted";
        } elseif ($formAction === 'shuffle_recs') {
            $shuffleRecs = true;
            $mascotMood = "shuffled";
        }
    }
}

$currentUser = $_SESSION['current_user'] ?? null;
$mascot = getMascotDialogue($mascotMood);
$recFilter = $_GET['tab'] ?? 'recommended';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daydreamer ☁️ Jurnal Film, Buku & Series</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">☁️ Daydreamer</div>
    <div class="nav-links">
        <?php if ($currentUser): ?>
            <span>✨ Halo, <strong><?= htmlspecialchars(ucfirst($currentUser)) ?></strong></span>
            <a href="?action=logout" class="btn btn-rose">Ganti Akun</a>
        <?php endif; ?>
        <a href="reset.php" class="btn btn-soft">Ulangi Data</a>
    </div>
</nav>

<div class="container">
    <?php if ($toast !== ""): ?>
        <div class="toast"><?= htmlspecialchars($toast) ?></div>
    <?php endif; ?>

    <?php if (!$currentUser): ?>
        <div class="card auth-box">
            <h2>🌷 Buka Buku Catatanmu</h2>
            <p style="color: var(--text-muted); font-size: 0.92rem; margin-bottom: 14px;">
                Masuk pakai akun contoh <strong>luna</strong> (sandi: <strong>12345</strong>) atau ketik nama baru untuk membuat catatan pribadimu.
            </p>
            <form method="POST">
                <input type="hidden" name="form_action" value="auth">
                <label>Nama Pengguna</label>
                <input type="text" name="username" placeholder="misal: luna" required>

                <label>Kata Sandi</label>
                <input type="password" name="password" placeholder="misal: 12345" required>

                <label>Genre Kesukaan (untuk akun baru)</label>
                <div class="genre-checks">
                    <label><input type="checkbox" name="genres[]" value="Cozy Fantasy" checked> Cozy Fantasy</label>
                    <label><input type="checkbox" name="genres[]" value="Slice of Life" checked> Slice of Life</label>
                    <label><input type="checkbox" name="genres[]" value="Romance"> Romance</label>
                    <label><input type="checkbox" name="genres[]" value="Sci-Fi"> Sci-Fi</label>
                </div>

                <button type="submit" class="btn btn-primary">Masuk ke Jurnal ✨</button>
            </form>
        </div>

    <?php else: ?>
        <?php
            if (!isset($_SESSION['users'][$currentUser]) || !is_array($_SESSION['users'][$currentUser])) {
                $_SESSION['users'][$currentUser] = [];
            }

            $_SESSION['users'][$currentUser]['fav_genres'] =
                (isset($_SESSION['users'][$currentUser]['fav_genres']) && is_array($_SESSION['users'][$currentUser]['fav_genres']) && !empty($_SESSION['users'][$currentUser]['fav_genres']))
                    ? $_SESSION['users'][$currentUser]['fav_genres']
                    : ['Cozy Fantasy', 'Slice of Life'];

            $_SESSION['users'][$currentUser]['logs'] =
                (isset($_SESSION['users'][$currentUser]['logs']) && is_array($_SESSION['users'][$currentUser]['logs']))
                    ? $_SESSION['users'][$currentUser]['logs']
                    : [];

            $_SESSION['users'][$currentUser]['undo_stack'] =
                (isset($_SESSION['users'][$currentUser]['undo_stack']) && is_array($_SESSION['users'][$currentUser]['undo_stack']))
                    ? $_SESSION['users'][$currentUser]['undo_stack']
                    : [];

            $_SESSION['users'][$currentUser]['up_next_queue'] =
                (isset($_SESSION['users'][$currentUser]['up_next_queue']) && is_array($_SESSION['users'][$currentUser]['up_next_queue']))
                    ? $_SESSION['users'][$currentUser]['up_next_queue']
                    : [];

            $userData = $_SESSION['users'][$currentUser];
            $favGenres = $userData['fav_genres'];
            $stack = $userData['undo_stack'];
            $queue = $userData['up_next_queue'];
            $logs = $userData['logs'];
            $recommendations = $manager->getRecommendations($currentUser, $recFilter, $shuffleRecs);
        ?>

        <!-- Maskot Interaktif -->
        <div class="mascot-banner">
            <div>
                <h3 style="margin-bottom: 4px;">Mochi si Awan Kecil bilang:</h3>
                <p id="mascot-speech"><?= htmlspecialchars($mascot['text']) ?></p>
            </div>
            <div class="mascot-avatar" onclick="pokeMascot()" title="Klik untuk mengelus Mochi">
                <div id="mascot-face"><?= $mascot['face'] ?></div>
                <small style="font-size: 0.72rem; color: var(--text-muted);">Klik buat elus!</small>
            </div>
        </div>

        <div class="main-grid">
            <!-- KOLOM KIRI -->
            <div>
                <div class="card">
                    <h2>✍️ Catat Film, Buku, atau Series</h2>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="log_media">

                        <label>Pilih dari Daftar Pilihan</label>
                        <select name="item_id">
                            <?php foreach ($manager->getCatalog() as $item): ?>
                                <option value="<?= $item->getId() ?>">
                                    <?= $item->getEmoji() ?> [<?= $item->getType() ?>] <?= htmlspecialchars($item->getTitle()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label>Atau Ketik Judul Bebas (opsional)</label>
                        <input type="text" name="custom_title" placeholder="Misal: Twinkling Watermelon, Laut Bercerita...">

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <div>
                                <label>Jenis (judul bebas)</label>
                                <select name="custom_type">
                                    <option value="Film">Film</option>
                                    <option value="Buku">Buku</option>
                                    <option value="Series & Drakor">Series & Drakor</option>
                                </select>
                            </div>
                            <div>
                                <label>Genre (judul bebas)</label>
                                <select name="custom_genre">
                                    <option value="Cozy Fantasy">Cozy Fantasy</option>
                                    <option value="Slice of Life">Slice of Life</option>
                                    <option value="Romance">Romance</option>
                                    <option value="Sci-Fi">Sci-Fi</option>
                                </select>
                            </div>
                        </div>

                        <label>Sampai Halaman / Episode Berapa</label>
                        <input type="text" name="progress" placeholder="Misal: Hlm. 85, Eps. 6, atau Tamat">

                        <label>Penilaianmu (1 - 5 Bintang)</label>
                        <select name="rating">
                            <option value="5.0">★★★★★ (5.0 - Favorit banget)</option>
                            <option value="4.5">★★★★☆ (4.5 - Suka sekali)</option>
                            <option value="4.0">★★★★☆ (4.0 - Seru & hangat)</option>
                            <option value="3.5">★★★☆☆ (3.5 - Lumayan manis)</option>
                            <option value="3.0">★★★☆☆ (3.0 - Biasa saja)</option>
                        </select>

                        <label>Catatan Singkat</label>
                        <textarea name="note" rows="2" placeholder="Ceritakan kesanmu atau bagian favoritmu..."></textarea>

                        <button type="submit" class="btn btn-primary">Simpan ke Catatan 🌷</button>
                    </form>
                </div>

                <!-- Riwayat Aktivitas (Hapus sesuai yang dipilih) -->
                <div class="card">
                    <h2>🥞 Riwayat Aktivitas</h2>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px;">
                        Centang item tertentu jika ingin menghapusnya secara manual.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="delete_selected_activities">
                        <div class="ds-box">
                            <?php if (empty($stack)): ?>
                                <small style="color: var(--text-muted);">Belum ada riwayat aktivitas.</small>
                            <?php else: ?>
                                <?php for ($i = count($stack) - 1; $i >= 0; $i--): ?>
                                    <?php
                                        $actItem = is_array($stack[$i]) ? $stack[$i] : ['id' => 'act_' . $i, 'text' => (string) $stack[$i]];
                                    ?>
                                    <label class="ds-item" style="cursor:pointer; align-items:center; gap:8px;">
                                        <span style="display:flex; align-items:center; gap:8px;">
                                            <input type="checkbox" name="selected_activities[]" value="<?= htmlspecialchars($actItem['id']) ?>" style="width:auto; margin:0;">
                                            <span><?= htmlspecialchars($actItem['text']) ?></span>
                                        </span>
                                    </label>
                                <?php endfor; ?>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-rose" style="width:100%;">🗑️ Hapus Riwayat yang Dipilih</button>
                    </form>
                </div>

                <!-- Daftar Tonton, Baca & Series Nanti (Bisa update halaman/episode & hapus yang dipilih) -->
                <div class="card">
                    <h2>🎟️ Daftar Tonton, Baca & Series Nanti</h2>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px;">
                        Judul tidak langsung terhapus. Kamu bisa perbarui sampai halaman/episode berapa atau pilih item untuk dihapus.
                    </p>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="delete_selected_queue">
                        <div class="ds-box">
                            <?php if (empty($queue)): ?>
                                <small style="color: var(--text-muted);">Daftar Nanti masih kosong. Simpan judul dari rekomendasi di samping →</small>
                            <?php else: ?>
                                <?php foreach ($queue as $idx => $qItem): ?>
                                    <?php
                                        $qId = is_array($qItem) ? ($qItem['id'] ?? 'q_' . $idx) : 'q_' . $idx;
                                        $qTitle = is_array($qItem) ? ($qItem['title'] ?? '') : (string) $qItem;
                                        $qProg = is_array($qItem) ? ($qItem['progress'] ?? 'Belum dimulai') : 'Belum dimulai';
                                    ?>
                                    <div class="ds-item" style="flex-direction:column; gap:6px;">
                                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                                            <input type="checkbox" name="selected_queue[]" value="<?= htmlspecialchars($qId) ?>" style="width:auto; margin:0;">
                                            <strong><?= htmlspecialchars($qTitle) ?></strong>
                                        </label>
                                        <small style="color:var(--text-muted);">Progres saat ini: <strong><?= htmlspecialchars($qProg) ?></strong></small>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($queue)): ?>
                            <button type="submit" class="btn btn-rose" style="width:100%; margin-bottom:10px;">🗑️ Hapus Antrean yang Dipilih</button>
                        <?php endif; ?>
                    </form>

                    <?php if (!empty($queue)): ?>
                        <form method="POST" style="border-top:1px dashed var(--border-soft); padding-top:10px;">
                            <input type="hidden" name="form_action" value="update_queue_progress">
                            <label style="font-size:0.82rem;">Perbarui Halaman / Episode di Daftar Nanti</label>
                            <select name="queue_id" style="margin-bottom:8px;">
                                <?php foreach ($queue as $idx => $qItem): ?>
                                    <?php
                                        $qId = is_array($qItem) ? ($qItem['id'] ?? 'q_' . $idx) : 'q_' . $idx;
                                        $qTitle = is_array($qItem) ? ($qItem['title'] ?? '') : (string) $qItem;
                                    ?>
                                    <option value="<?= htmlspecialchars($qId) ?>"><?= htmlspecialchars($qTitle) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="progress_value" placeholder="Misal: Hlm. 120 atau Eps. 5" required style="margin-bottom:8px;">
                            <button type="submit" class="btn btn-soft" style="width:100%;">✏️ Simpan Progres Halaman / Episode</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KOLOM KANAN -->
            <div>
                <div class="card">
                    <h2>🌟 Rekomendasi Buat Kamu</h2>
                    <p style="font-size: 0.88rem; color: var(--text-muted); margin-bottom: 12px;">
                        Genre kesukaanmu: <strong><?= htmlspecialchars(implode(', ', $favGenres)) ?></strong>
                    </p>

                    <div class="rec-toolbar">
                        <div class="rec-tabs" style="margin-bottom: 0;">
                            <a href="?tab=recommended" class="tab-pill <?= $recFilter === 'recommended' ? 'active' : '' ?>">💖 Sesuai Genre</a>
                            <a href="?tab=top_rated" class="tab-pill <?= $recFilter === 'top_rated' ? 'active' : '' ?>">🏆 Rating Tertinggi</a>
                            <a href="?tab=latest" class="tab-pill <?= $recFilter === 'latest' ? 'active' : '' ?>">🌱 Terbaru</a>
                        </div>

                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="form_action" value="shuffle_recs">
                            <button type="submit" class="btn btn-rose">🔀 Acak Rekomendasi Lain</button>
                        </form>
                    </div>

                    <div class="media-grid">
                        <?php foreach ($recommendations as $rec): ?>
                            <?php $googleUrl = "https://www.google.com/search?q=" . urlencode($rec->getTitle() . " " . $rec->getYear() . " " . $rec->getType()); ?>
                            <div class="media-card">
                                <div>
                                    <div class="poster-box" style="background-color: <?= $rec->getCoverColor() ?>;">
                                        <div class="poster-emoji"><?= $rec->getEmoji() ?></div>
                                        <div class="poster-caption">Edisi <?= $rec->getYear() ?> • <?= $rec->getType() ?></div>
                                    </div>

                                    <div class="media-body">
                                        <div>
                                            <span class="badge"><?= $rec->getGenre() ?></span>
                                            <h3 style="font-size: 1.05rem;"><?= htmlspecialchars($rec->getTitle()) ?></h3>
                                            <p style="font-size: 0.8rem; color: var(--text-muted); margin: 3px 0;">
                                                <?= htmlspecialchars($rec->getCreatorInfo()) ?>
                                            </p>
                                            <div class="stars" style="font-size: 0.84rem;">
                                                <?= renderStars($rec->getPopularityScore()) ?>
                                            </div>
                                            <p class="synopsis-text">
                                                <?= htmlspecialchars($rec->getSynopsis()) ?>
                                            </p>
                                        </div>

                                        <div class="card-actions">
                                            <form method="POST" style="margin: 0;">
                                                <input type="hidden" name="form_action" value="add_up_next">
                                                <input type="hidden" name="queue_title" value="<?= htmlspecialchars($rec->getTitle()) ?>">
                                                <input type="hidden" name="queue_progress" value="Belum dimulai">
                                                <button type="submit" class="btn btn-soft" style="width: 100%;">+ Simpan ke Daftar Nanti</button>
                                            </form>
                                            <a href="<?= htmlspecialchars($googleUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sky">
                                                🔍 Cari di Google
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Catatan Selesai (Bisa diedit kapan saja & hapus yang dipilih) -->
                <div class="card">
                    <h2>📖 Catatan <?= htmlspecialchars(ucfirst($currentUser)) ?> (<?= count($logs) ?>)</h2>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px;">
                        Catatan tidak langsung dihapus. Klik <strong>Edit</strong> untuk mengubah isi atau progres halaman/episode, atau centang lalu klik <strong>Hapus yang Dipilih</strong>.
                    </p>

                    <?php if (empty($logs)): ?>
                        <p style="color: var(--text-muted);">Belum ada cerita yang dicatat. Pilih atau ketik judul di sebelah kiri untuk mulai menulis!</p>
                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="form_action" value="delete_selected_logs">
                            <button type="submit" class="btn btn-rose" style="margin-bottom:12px;">🗑️ Hapus Catatan yang Dipilih</button>

                            <?php foreach (array_reverse($logs) as $idx => $log): ?>
                                <?php
                                    $logId = $log['id'] ?? ('log_fallback_' . $idx);
                                    $logTitle = $log['title'] ?? 'Judul';
                                    $logType = $log['type'] ?? 'Film';
                                    $logGenre = $log['genre'] ?? 'Slice of Life';
                                    $logProgress = $log['progress'] ?? 'Selesai';
                                    $logRating = (float) ($log['rating'] ?? 5.0);
                                    $logNote = $log['note'] ?? '';
                                    $logGoogleUrl = "https://www.google.com/search?q=" . urlencode($logTitle . " " . $logType);
                                ?>
                                <div class="log-entry">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                                            <input type="checkbox" name="selected_logs[]" value="<?= htmlspecialchars($logId) ?>" style="width:auto; margin:0;">
                                            <strong><?= htmlspecialchars($logTitle) ?></strong>
                                            <small style="color:var(--text-muted);">(<?= htmlspecialchars($logType) ?> • <?= htmlspecialchars($logGenre) ?>)</small>
                                            <span class="badge" style="margin:0;">📌 <?= htmlspecialchars($logProgress) ?></span>
                                        </label>
                                        <div style="display:flex; align-items:center; gap:8px;">
                                            <span class="stars"><?= renderStars($logRating) ?></span>
                                            <a href="?edit_log=<?= urlencode($logId) ?>#edit-form-<?= urlencode($logId) ?>" class="btn btn-soft" style="padding:4px 10px; font-size:0.78rem;">
                                                ✏️ Edit
                                            </a>
                                            <a href="<?= htmlspecialchars($logGoogleUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sky" style="padding:4px 10px; font-size:0.78rem;">
                                                🔍 Google
                                            </a>
                                        </div>
                                    </div>
                                    <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 6px; margin-left: 24px;">
                                        “<?= htmlspecialchars($logNote) ?>”
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </form>

                        <!-- Form Edit Catatan yang Sedang Dipilih -->
                        <?php if ($editLogId !== ''): ?>
                            <?php
                                $targetLog = null;
                                foreach ($logs as $l) {
                                    if (($l['id'] ?? '') === $editLogId) {
                                        $targetLog = $l;
                                        break;
                                    }
                                }
                            ?>
                            <?php if ($targetLog): ?>
                                <div id="edit-form-<?= htmlspecialchars($editLogId) ?>" class="ds-box" style="margin-top:16px; background:#fff9fc;">
                                    <h3 style="margin-bottom:10px;">✏️ Edit Catatan: <?= htmlspecialchars($targetLog['title']) ?></h3>
                                    <form method="POST">
                                        <input type="hidden" name="form_action" value="update_log">
                                        <input type="hidden" name="log_id" value="<?= htmlspecialchars($targetLog['id']) ?>">

                                        <label>Judul</label>
                                        <input type="text" name="edit_title" value="<?= htmlspecialchars($targetLog['title']) ?>" required>

                                        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                                            <div>
                                                <label>Jenis</label>
                                                <select name="edit_type">
                                                    <?php foreach (['Film', 'Buku', 'Series & Drakor'] as $t): ?>
                                                        <option value="<?= $t ?>" <?= (($targetLog['type'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label>Genre</label>
                                                <select name="edit_genre">
                                                    <?php foreach (['Cozy Fantasy', 'Slice of Life', 'Romance', 'Sci-Fi'] as $g): ?>
                                                        <option value="<?= $g ?>" <?= (($targetLog['genre'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label>Sampai Halaman / Episode</label>
                                                <input type="text" name="edit_progress" value="<?= htmlspecialchars($targetLog['progress'] ?? 'Selesai') ?>" placeholder="Misal: Hlm. 200 atau Eps. 12">
                                            </div>
                                        </div>

                                        <label>Rating</label>
                                        <select name="edit_rating">
                                            <?php foreach (['5.0', '4.5', '4.0', '3.5', '3.0'] as $r): ?>
                                                <option value="<?= $r ?>" <?= (number_format((float) ($targetLog['rating'] ?? 5.0), 1) === $r) ? 'selected' : '' ?>>
                                                    <?= $r ?> Bintang
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <label>Catatan / Kesan</label>
                                        <textarea name="edit_note" rows="2"><?= htmlspecialchars($targetLog['note'] ?? '') ?></textarea>

                                        <div style="display:flex; gap:10px;">
                                            <button type="submit" class="btn btn-primary">Simpan Perubahan ✨</button>
                                            <a href="index.php" class="btn btn-rose">Batal</a>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const mascotQuotes = [
    { face: "(づ｡◕‿‿◕｡)づ", text: "Jangan lupa catat sampai halaman atau episode berapa biar gak lupa!" },
    { face: "(ﾉ´ヮ`)ﾉ*:･ﾟ", text: "Catatanmu gak langsung terhapus kok, bisa diedit kapan aja setelah dilaksanakan." },
    { face: "(✿◠‿◠)", text: "Kalau mau hapus, centang dulu judul yang mau dihapus ya!" },
    { face: "(つ≧▽≦)つ", text: "Punya judul favorit sendiri? Ketik langsung di kolom Judul Bebas ya!" }
];

function pokeMascot() {
    const pick = mascotQuotes[Math.floor(Math.random() * mascotQuotes.length)];
    document.getElementById('mascot-face').textContent = pick.face;
    document.getElementById('mascot-speech').textContent = pick.text;
}
</script>

</body>
</html>