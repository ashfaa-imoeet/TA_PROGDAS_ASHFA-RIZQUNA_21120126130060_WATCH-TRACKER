<?php
// [MODUL 1 & 8] Session & antarmuka utama web
session_start();
require_once 'JournalManager.php';

$manager = new JournalManager();
$toast = "";
$mascotMood = "welcome";
$shuffleRecs = false;

// [MODUL 2] Pengkondisian logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['current_user']);
    header("Location: index.php");
    exit;
}

// [MODUL 2] Pengkondisian aksi form POST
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

            if ($customTitle !== '') {
                $toast = $manager->logCustomEntry(
                    $user,
                    $customTitle,
                    $_POST['custom_type'] ?? 'Film',
                    $_POST['custom_genre'] ?? 'Slice of Life',
                    (float) ($_POST['rating'] ?? 5.0),
                    $_POST['note'] ?? ''
                );
            } else {
                $toast = $manager->logEntry(
                    $user,
                    $selectedId,
                    (float) ($_POST['rating'] ?? 5.0),
                    $_POST['note'] ?? ''
                );
            }
            $mascotMood = "logged";
        } elseif ($formAction === 'undo_last') {
            $toast = $manager->undoLastLog($user);
            $mascotMood = "undo";
        } elseif ($formAction === 'add_up_next') {
            $toast = $manager->addToUpNext($user, $_POST['queue_title'] ?? '');
            $mascotMood = "queue";
        } elseif ($formAction === 'start_next') {
            $toast = $manager->startNextUp($user);
            $mascotMood = "queue";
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
    <title>Daydreamer ☁️ Jurnal Film & Buku Santai</title>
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

        <!-- [MODUL 8] Maskot GUI interaktif -->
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
            <div>
                <div class="card">
                    <h2>✍️ Catat Film atau Buku</h2>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="log_media">

                        <label>Pilih dari Daftar Pilihan</label>
                        <select name="item_id">
                            <!-- [MODUL 3] Perulangan foreach -->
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

                        <label>Penilaianmu (1 - 5 Bintang)</label>
                        <select name="rating">
                            <option value="5.0">★★★★★ (5.0 - Favorit banget)</option>
                            <option value="4.5">★★★★☆ (4.5 - Suka sekali)</option>
                            <option value="4.0">★★★★☆ (4.0 - Seru & hangat)</option>
                            <option value="3.5">★★★☆☆ (3.5 - Lumayan manis)</option>
                            <option value="3.0">★★★☆☆ (3.0 - Biasa saja)</option>
                        </select>

                        <label>Catatan Singkat</label>
                        <textarea name="note" rows="2" placeholder="Ceritakan kesanmu setelah menonton atau membaca..."></textarea>

                        <button type="submit" class="btn btn-primary">Simpan ke Catatan 🌷</button>
                    </form>
                </div>

                <!-- [MODUL 7 & 8] Tampilan Stack (Riwayat Aktivitas Terakhir) -->
                <div class="card">
                    <h2>🥞 Riwayat Aktivitas Terakhir</h2>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px;">
                        Aksi terbaru berada di paling atas. Salah catat? Tinggal batalkan saja.
                    </p>
                    <div class="ds-box">
                        <?php if (empty($stack)): ?>
                            <small style="color: var(--text-muted);">Belum ada aktivitas terakhir.</small>
                        <?php else: ?>
                            <!-- [MODUL 3] Perulangan for dari atas ke bawah -->
                            <?php for ($i = count($stack) - 1; $i >= 0; $i--): ?>
                                <div class="ds-item">
                                    <span><?= htmlspecialchars($stack[$i]) ?></span>
                                    <?php if ($i === count($stack) - 1): ?>
                                        <strong style="color: var(--accent-rose); font-size: 0.75rem;">TERBARU</strong>
                                    <?php endif; ?>
                                </div>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="undo_last">
                        <button type="submit" class="btn btn-rose" style="width:100%;">↩️ Batalkan Catatan Terakhir</button>
                    </form>
                </div>

                <!-- [MODUL 7 & 8] Tampilan Queue (Daftar Tonton & Baca Nanti) -->
                <div class="card">
                    <h2>🎟️ Daftar Tonton & Baca Nanti</h2>
                    <p style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 10px;">
                        Disusun berurutan sesuai yang paling dulu kamu simpan.
                    </p>
                    <div class="ds-box">
                        <?php if (empty($queue)): ?>
                            <small style="color: var(--text-muted);">Daftar Nanti masih kosong. Simpan judul dari rekomendasi di samping →</small>
                        <?php else: ?>
                            <small><strong>Urutan antrean:</strong></small>
                            <div class="queue-row">
                                <!-- [MODUL 3] Perulangan foreach -->
                                <?php foreach ($queue as $idx => $qTitle): ?>
                                    <span class="queue-pill">
                                        <?= ($idx === 0 ? '▶ Paling awal: ' : ($idx + 1) . '. ') . htmlspecialchars($qTitle) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="form_action" value="start_next">
                        <button type="submit" class="btn btn-soft" style="width:100%;">✨ Mulai Judul Paling Awal</button>
                    </form>
                </div>
            </div>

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
                        <!-- [MODUL 3] Perulangan foreach -->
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

                <div class="card">
                    <h2>📖 Catatan Selesai <?= htmlspecialchars(ucfirst($currentUser)) ?> (<?= count($logs) ?>)</h2>
                    <?php if (empty($logs)): ?>
                        <p style="color: var(--text-muted);">Belum ada cerita yang dicatat. Pilih atau ketik judul di sebelah kiri untuk mulai menulis!</p>
                    <?php else: ?>
                        <!-- [MODUL 3] Perulangan foreach -->
                        <?php foreach (array_reverse($logs) as $log): ?>
                            <?php $logGoogleUrl = "https://www.google.com/search?q=" . urlencode($log['title'] . " " . $log['type']); ?>
                            <div class="log-entry">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                                    <div>
                                        <strong><?= htmlspecialchars($log['title']) ?></strong>
                                        <small style="color:var(--text-muted);">(<?= htmlspecialchars($log['type']) ?> • <?= htmlspecialchars($log['genre']) ?>)</small>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:10px;">
                                        <span class="stars"><?= renderStars((float) $log['rating']) ?></span>
                                        <a href="<?= htmlspecialchars($logGoogleUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sky" style="padding:4px 10px; font-size:0.78rem;">
                                            🔍 Google
                                        </a>
                                    </div>
                                </div>
                                <p style="font-size: 0.9rem; color: var(--text-muted); margin-top: 4px;">
                                    “<?= htmlspecialchars($log['note']) ?>”
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const mascotQuotes = [
    { face: "(づ｡◕‿‿◕｡)づ", text: "Jangan lupa minum air putih sambil baca buku atau nonton ya!" },
    { face: "(ﾉ´ヮ`)ﾉ*:･ﾟ", text: "Selera ceritamu manis banget deh, Daydreamer!" },
    { face: "(✿◠‿◠)", text: "Kalau bingung mau pilih yang mana, klik 'Acak Rekomendasi Lain' saja!" },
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