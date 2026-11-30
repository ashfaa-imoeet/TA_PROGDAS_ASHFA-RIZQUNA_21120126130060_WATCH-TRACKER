<?php
// Kelas Induk Abstrak (Abstraksi & Enkapsulasi)
abstract class MediaItem {
    protected string $id;
    protected string $title;
    protected string $genre;
    protected int $year;
    protected float $popularityScore;
    protected string $coverColor;
    protected string $emoji;
    protected string $synopsis;

    public function __construct(
        string $id,
        string $title,
        string $genre,
        int $year,
        float $popularityScore,
        string $coverColor,
        string $emoji,
        string $synopsis
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->genre = $genre;
        $this->year = $year;
        $this->popularityScore = $popularityScore;
        $this->coverColor = $coverColor;
        $this->emoji = $emoji;
        $this->synopsis = $synopsis;
    }

    public function getId(): string { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getGenre(): string { return $this->genre; }
    public function getYear(): int { return $this->year; }
    public function getPopularityScore(): float { return $this->popularityScore; }
    public function getCoverColor(): string { return $this->coverColor; }
    public function getEmoji(): string { return $this->emoji; }
    public function getSynopsis(): string { return $this->synopsis; }

    // Polimorfisme
    abstract public function getType(): string;
    abstract public function getCreatorInfo(): string;
}

// Kelas Anak 1: Film
class Movie extends MediaItem {
    private string $director;
    private int $durationMins;

    public function __construct(
        string $id,
        string $title,
        string $genre,
        int $year,
        float $popularityScore,
        string $coverColor,
        string $emoji,
        string $synopsis,
        string $director,
        int $durationMins
    ) {
        parent::__construct($id, $title, $genre, $year, $popularityScore, $coverColor, $emoji, $synopsis);
        $this->director = $director;
        $this->durationMins = $durationMins;
    }

    public function getType(): string {
        return "Film";
    }

    public function getCreatorInfo(): string {
        return "Sutradara {$this->director} • {$this->durationMins} mnt";
    }
}

// Kelas Anak 2: Buku
class Book extends MediaItem {
    private string $author;
    private int $pages;

    public function __construct(
        string $id,
        string $title,
        string $genre,
        int $year,
        float $popularityScore,
        string $coverColor,
        string $emoji,
        string $synopsis,
        string $author,
        int $pages
    ) {
        parent::__construct($id, $title, $genre, $year, $popularityScore, $coverColor, $emoji, $synopsis);
        $this->author = $author;
        $this->pages = $pages;
    }

    public function getType(): string {
        return "Buku";
    }

    public function getCreatorInfo(): string {
        return "Oleh {$this->author} • {$this->pages} hlm";
    }
}
?>