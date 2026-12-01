<?php
require_once 'MediaItem.php';

class JournalManager {
    private array $catalog = [];
    private int $maxStackSize = 8;
    private int $maxQueueSize = 10;

    public function __construct() {
        $this->initCatalog();
        $this->initSessionData();
    }

    private function initCatalog(): void {
        $this->catalog = [
            new Movie(
                'm1', 'Whisper of the Heart', 'Cozy Fantasy', 1995, 4.9, '#ffd6e0', '🎻',
                'Shizuku menemukan buku perpustakaan dengan nama yang sama berulang kali dan mulai menulis kisah mimpinya sendiri.',
                'Yoshifumi Kondō', 111
            ),
            new Movie(
                'm2', 'Past Lives', 'Romance', 2023, 4.8, '#e2d4f0', '🌸',
                'Dua sahabat masa kecil dari Korea bertemu kembali di New York setelah terpisah puluhan tahun dan mempertanyakan takdir.',
                'Celine Song', 106
            ),
            new Movie(
                'm3', 'Kiki’s Delivery Service', 'Cozy Fantasy', 1989, 4.9, '#d4f0f0', '🧹',
                'Penyihir muda Kiki pindah ke kota tepi laut bersama kucing hitamnya dan membuka jasa antar paket dengan sapu terbang.',
                'Hayao Miyazaki', 103
            ),
            new Movie(
                'm4', 'Dune: Part Two', 'Sci-Fi', 2024, 4.7, '#fce1c5', '🏜️',
                'Paul Atreides bersatu dengan bangsa Fremen di gurun Arrakis untuk memperjuangkan masa depan planet mereka.',
                'Denis Villeneuve', 166
            ),
            new Movie(
                'm5', 'The Holdovers', 'Slice of Life', 2023, 4.6, '#d9ead3', '❄️',
                'Seorang guru sejarah yang galak terpaksa menemani murid bermasalah dan kepala koki sekolah selama libur Natal.',
                'Alexander Payne', 133
            ),
            new Book(
                'b1', 'Before the Coffee Gets Cold', 'Cozy Fantasy', 2015, 4.7, '#fff2cc', '☕',
                'Di sebuah kafe kecil di Tokyo, pengunjung bisa kembali ke masa lalu selama kopinya belum dingin—dengan aturan yang unik.',
                'Toshikazu Kawaguchi', 213
            ),
            new Book(
                'b2', 'The House in the Cerulean Sea', 'Cozy Fantasy', 2020, 4.9, '#cfe2f3', '🏡',
                'Petugas rahasia Linus Baker dikirim memeriksa panti asuhan terpencil penuh anak-anak ajaib dan menemukan arti keluarga.',
                'TJ Klune', 398
            ),
            new Book(
                'b3', 'Project Hail Mary', 'Sci-Fi', 2021, 4.9, '#ead1dc', '🚀',
                'Seorang guru sains terbangun sendirian di pesawat luar angkasa tanpa ingatan awal, lalu perlahan menyusun misi penyelamatan.',
                'Andy Weir', 476
            ),
            new Book(
                'b4', 'Beach Read', 'Romance', 2020, 4.5, '#f9cb9c', '🏖️',
                'Dua penulis beda genre saling menantang menulis karya di luar zona nyaman selama musim panas di tepi danau.',
                'Emily Henry', 361
            ),
            new Book(
                'b5', 'Days at the Morisaki Bookshop', 'Slice of Life', 2010, 4.6, '#d0e0e3', '📚',
                'Setelah patah hati, Takako tinggal di kamar atas toko buku bekas pamannya di Jimbocho dan pelan-pelan sembuh.',
                'Satoshi Yagisawa', 160
            ),
        ];
    }

    private function initSessionData(): void {
        if (!isset($_SESSION['users']) || !is_array($_SESSION['users'])) {
            $_SESSION['users'] = [
                'luna' => [
                    'password' => '12345',
                    'fav_genres' => ['Cozy Fantasy', 'Slice of Life'],
                    'logs' => [
                        [
                            'id' => 'log_1',
                            'title' => 'Whisper of the Heart',
                            'type' => 'Film',
                            'genre' => 'Cozy Fantasy',
                            'progress' => 'Selesai (111 mnt)',
                            'rating' => 5.0,
                            'note' => 'Hangat dan bikin semangat berkarya lagi.'
                        ],
                        [
                            'id' => 'log_2',
                            'title' => 'Before the Coffee Gets Cold',
                            'type' => 'Buku',
                            'genre' => 'Cozy Fantasy',
                            'progress' => 'Hlm. 145',
                            'rating' => 4.5,
                            'note' => 'Pas banget dibaca sambil minum teh hangat.'
                        ]
                    ],
                    'undo_stack' => [
                        ['id' => 'act_1', 'text' => 'Mencatat: Before the Coffee Gets Cold']
                    ],
                    'up_next_queue' => [
                        ['id' => 'q_1', 'title' => 'Kiki’s Delivery Service', 'progress' => 'Eps. 1 / Siap mulai'],
                        ['id' => 'q_2', 'title' => 'Days at the Morisaki Bookshop', 'progress' => 'Hlm. 25']
                    ]
                ]
            ];
        }
    }

    public function getCatalog(): array {
        return $this->catalog;
    }

    public function findItemById(string $id): ?MediaItem {
        foreach ($this->catalog as $item) {
            if ($item->getId() === $id) {
                return $item;
            }
        }
        return null;
    }

    private function pushActivity(string $username, string $text): void {
        $stack = &$_SESSION['users'][$username]['undo_stack'];
        if (!is_array($stack)) {
            $stack = [];
        }
        $stack[] = [
            'id' => 'act_' . uniqid(),
            'text' => $text
        ];
        if (count($stack) > $this->maxStackSize) {
            array_shift($stack);
        }
    }

    public function loginOrRegister(string $username, string $password, array $selectedGenres = []): string {
        $user = strtolower(trim($username));
        if ($user === '' || $password === '') {
            return "Isi dulu nama pengguna dan kata sandinya ya!";
        }

        if (isset($_SESSION['users'][$user])) {
            if (($_SESSION['users'][$user]['password'] ?? '') === $password) {
                $_SESSION['current_user'] = $user;
                return "SUCCESS";
            } else {
                return "Kata sandinya kurang tepat untuk akun ini.";
            }
        } else {
            $_SESSION['users'][$user] = [
                'password' => $password,
                'fav_genres' => !empty($selectedGenres) ? $selectedGenres : ['Cozy Fantasy', 'Romance'],
                'logs' => [],
                'undo_stack' => [],
                'up_next_queue' => [
                    ['id' => 'q_' . uniqid(), 'title' => 'Whisper of the Heart', 'progress' => 'Siap mulai']
                ]
            ];
            $_SESSION['current_user'] = $user;
            return "SUCCESS";
        }
    }

    public function logEntry(string $username, string $itemId, string $progress, float $rating, string $note): string {
        $item = $this->findItemById($itemId);
        if (!$item) return "Judul tidak ditemukan!";

        $cleanProgress = trim($progress) !== '' ? trim($progress) : 'Selesai';
        $entry = [
            'id' => 'log_' . uniqid(),
            'title' => $item->getTitle(),
            'type' => $item->getType(),
            'genre' => $item->getGenre(),
            'progress' => $cleanProgress,
            'rating' => $rating,
            'note' => trim($note) !== '' ? trim($note) : 'Belum ada catatan khusus, cuma lagi menikmati suasananya ✨'
        ];

        $_SESSION['users'][$username]['logs'][] = $entry;
        $this->pushActivity($username, "Mencatat: {$item->getTitle()} ({$cleanProgress})");

        return "Berhasil menyimpan '{$item->getTitle()}' ke catatanmu!";
    }

    public function logCustomEntry(string $username, string $customTitle, string $type, string $genre, string $progress, float $rating, string $note): string {
        $cleanTitle = trim($customTitle);
        if ($cleanTitle === '') {
            return "Ketik dulu judul film, buku, atau series-nya ya!";
        }

        $allowedTypes = ['Film', 'Buku', 'Series & Drakor'];
        $cleanType = in_array($type, $allowedTypes, true) ? $type : 'Film';
        $cleanGenre = trim($genre) !== '' ? trim($genre) : 'Slice of Life';
        $cleanProgress = trim($progress) !== '' ? trim($progress) : 'Selesai';

        $entry = [
            'id' => 'log_' . uniqid(),
            'title' => $cleanTitle,
            'type' => $cleanType,
            'genre' => $cleanGenre,
            'progress' => $cleanProgress,
            'rating' => $rating,
            'note' => trim($note) !== '' ? trim($note) : 'Belum ada catatan khusus, cuma lagi menikmati suasananya ✨'
        ];

        $_SESSION['users'][$username]['logs'][] = $entry;
        $this->pushActivity($username, "Mencatat: {$cleanTitle} ({$cleanProgress})");

        return "Berhasil menyimpan '{$cleanTitle}' ke catatanmu!";
    }

    // Mengedit catatan yang sudah ada (bisa dilakukan kapan saja setelah dicatat/dilaksanakan)
    public function updateLogEntry(string $username, string $logId, string $title, string $type, string $genre, string $progress, float $rating, string $note): string {
        $logs = &$_SESSION['users'][$username]['logs'];
        if (!is_array($logs)) {
            return "Catatan tidak ditemukan.";
        }

        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return "Judul tidak boleh kosong saat mengedit.";
        }

        $cleanProgress = trim($progress) !== '' ? trim($progress) : 'Selesai';
        foreach ($logs as &$log) {
            if (($log['id'] ?? '') === $logId) {
                $log['title'] = $cleanTitle;
                $log['type'] = $type;
                $log['genre'] = $genre;
                $log['progress'] = $cleanProgress;
                $log['rating'] = $rating;
                $log['note'] = trim($note) !== '' ? trim($note) : 'Belum ada catatan khusus, cuma lagi menikmati suasananya ✨';
                $this->pushActivity($username, "Mengedit: {$cleanTitle} ({$cleanProgress})");
                return "Catatan '{$cleanTitle}' berhasil diperbarui!";
            }
        }
        unset($log);

        return "Catatan yang ingin diedit tidak ditemukan.";
    }

    // Menghapus catatan selesai sesuai ID yang dipilih saja
    public function deleteSelectedLogs(string $username, array $selectedIds): string {
        $logs = &$_SESSION['users'][$username]['logs'];
        if (!is_array($logs) || empty($logs)) {
            return "Belum ada catatan yang bisa dihapus.";
        }
        if (empty($selectedIds)) {
            return "Pilih dulu minimal satu catatan yang ingin dihapus!";
        }

        $deletedTitles = [];
        $remaining = [];
        foreach ($logs as $log) {
            $id = $log['id'] ?? '';
            if (in_array($id, $selectedIds, true)) {
                $deletedTitles[] = $log['title'] ?? 'Catatan';
            } else {
                $remaining[] = $log;
            }
        }

        if (empty($deletedTitles)) {
            return "Catatan yang dipilih tidak ditemukan.";
        }

        $logs = array_values($remaining);
        $this->pushActivity($username, "Menghapus pilihan: " . implode(', ', $deletedTitles));
        return "Berhasil menghapus catatan pilihan: " . implode(', ', $deletedTitles) . ".";
    }

    // Menghapus item riwayat aktivitas sesuai ID yang dipilih saja
    public function deleteSelectedActivities(string $username, array $selectedIds): string {
        $stack = &$_SESSION['users'][$username]['undo_stack'];
        if (!is_array($stack) || empty($stack)) {
            return "Belum ada riwayat aktivitas yang bisa dihapus.";
        }
        if (empty($selectedIds)) {
            return "Pilih dulu item riwayat yang ingin dihapus!";
        }

        $remaining = [];
        $deletedCount = 0;
        foreach ($stack as $act) {
            $id = $act['id'] ?? '';
            if (in_array($id, $selectedIds, true)) {
                $deletedCount++;
            } else {
                $remaining[] = $act;
            }
        }

        $stack = array_values($remaining);
        return $deletedCount > 0
            ? "{$deletedCount} riwayat aktivitas pilihan berhasil dihapus."
            : "Item riwayat yang dipilih tidak ditemukan.";
    }

    // Menambahkan judul ke Daftar Nanti (tanpa langsung menghapus saat dipakai)
    public function addToUpNext(string $username, string $title, string $progress = 'Belum dimulai'): string {
        $queue = &$_SESSION['users'][$username]['up_next_queue'];
        if (!is_array($queue)) {
            $queue = [];
        }
        if (count($queue) >= $this->maxQueueSize) {
            return "Daftar Nanti sudah penuh (maksimal {$this->maxQueueSize} judul).";
        }
        $cleanTitle = trim($title);
        if ($cleanTitle === '') {
            return "Judul tidak boleh kosong.";
        }
        foreach ($queue as $item) {
            if (($item['title'] ?? '') === $cleanTitle) {
                return "'{$cleanTitle}' sudah ada di Daftar Nanti.";
            }
        }

        $cleanProgress = trim($progress) !== '' ? trim($progress) : 'Belum dimulai';
        $queue[] = [
            'id' => 'q_' . uniqid(),
            'title' => $cleanTitle,
            'progress' => $cleanProgress
        ];
        $this->pushActivity($username, "Menyimpan ke Daftar Nanti: {$cleanTitle}");
        return "'{$cleanTitle}' ditambahkan ke Daftar Nanti!";
    }

    // Mengedit progres halaman/episode pada item di Daftar Nanti
    public function updateQueueProgress(string $username, string $queueId, string $progress): string {
        $queue = &$_SESSION['users'][$username]['up_next_queue'];
        if (!is_array($queue)) {
            return "Daftar Nanti kosong.";
        }
        $cleanProgress = trim($progress) !== '' ? trim($progress) : 'Belum dimulai';

        foreach ($queue as &$item) {
            if (($item['id'] ?? '') === $queueId) {
                $item['progress'] = $cleanProgress;
                $this->pushActivity($username, "Update progres '{$item['title']}': {$cleanProgress}");
                return "Progres '{$item['title']}' diubah menjadi '{$cleanProgress}'.";
            }
        }
        unset($item);

        return "Judul di Daftar Nanti tidak ditemukan.";
    }

    // Menghapus item di Daftar Nanti yang dipilih saja
    public function deleteSelectedQueue(string $username, array $selectedIds): string {
        $queue = &$_SESSION['users'][$username]['up_next_queue'];
        if (!is_array($queue) || empty($queue)) {
            return "Daftar Nanti masih kosong.";
        }
        if (empty($selectedIds)) {
            return "Pilih dulu judul di Daftar Nanti yang ingin dihapus!";
        }

        $deletedTitles = [];
        $remaining = [];
        foreach ($queue as $item) {
            $id = $item['id'] ?? '';
            if (in_array($id, $selectedIds, true)) {
                $deletedTitles[] = $item['title'] ?? 'Judul';
            } else {
                $remaining[] = $item;
            }
        }

        if (empty($deletedTitles)) {
            return "Judul yang dipilih tidak ditemukan di Daftar Nanti.";
        }

        $queue = array_values($remaining);
        $this->pushActivity($username, "Menghapus dari Daftar Nanti: " . implode(', ', $deletedTitles));
        return "Berhasil menghapus pilihan dari Daftar Nanti: " . implode(', ', $deletedTitles) . ".";
    }

    public function getRecommendations(string $username, string $filter = 'recommended', bool $shuffle = false): array {
        if (!isset($_SESSION['users'][$username]) || !is_array($_SESSION['users'][$username])) {
            $_SESSION['users'][$username] = [
                'password' => '',
                'fav_genres' => ['Cozy Fantasy', 'Slice of Life'],
                'logs' => [],
                'undo_stack' => [],
                'up_next_queue' => []
            ];
        }

        $userData = $_SESSION['users'][$username];
        $favGenres = (isset($userData['fav_genres']) && is_array($userData['fav_genres']))
            ? $userData['fav_genres']
            : ['Cozy Fantasy', 'Slice of Life'];

        $logs = (isset($userData['logs']) && is_array($userData['logs']))
            ? $userData['logs']
            : [];

        $loggedTitles = array_column($logs, 'title');
        $results = [];

        foreach ($this->catalog as $item) {
            if (in_array($item->getTitle(), $loggedTitles, true)) {
                continue;
            }

            if ($filter === 'latest') {
                if ($item->getYear() >= 2021) {
                    $results[] = $item;
                }
            } elseif ($filter === 'top_rated') {
                if ($item->getPopularityScore() >= 4.8) {
                    $results[] = $item;
                }
            } else {
                if (in_array($item->getGenre(), $favGenres, true)) {
                    $results[] = $item;
                }
            }
        }

        if (empty($results)) {
            $results = $this->catalog;
        }

        if ($shuffle) {
            shuffle($results);
        }

        return array_slice($results, 0, 3);
    }
}

function renderStars(float $rating): string {
    $fullStars = (int) floor($rating);
    $output = "";
    for ($i = 1; $i <= 5; $i++) {
        $output .= ($i <= $fullStars) ? "★" : "☆";
    }
    return $output . " (" . number_format($rating, 1) . ")";
}

function getMascotDialogue(string $mood): array {
    switch ($mood) {
        case 'logged':
            return ['face' => '(ﾉ◕ヮ◕)ﾉ*:･ﾟ✧', 'text' => "Asik! Cerita dan progresnya sudah kusimpan rapi di buku catatanmu."];
        case 'edited':
            return ['face' => '(｡•̀ᴗ-)✧', 'text' => "Catatanmu sudah kuperbarui! Bisa diedit lagi kapan aja kalau progresnya nambah."];
        case 'deleted':
            return ['face' => '(・_・;)ゞ', 'text' => "Item yang kamu pilih saja yang kuhapus, yang lain tetap aman ya."];
        case 'queue':
            return ['face' => '(｡•̀ᴗ-)✧', 'text' => "Sudah diatur di Daftar Nanti tanpa langsung kuhapus. Santai saja!"];
        case 'shuffled':
            return ['face' => '٩(ˊᗜˋ*)و', 'text' => "Tadaa! Ini pilihan rekomendasi baru yang barusan kuacak buatmu."];
        default:
            return ['face' => '(づ｡◕‿‿◕｡)づ', 'text' => "Halo Daydreamer! Mau catat halaman, episode, atau cerita apa hari ini?"];
    }
}
?>