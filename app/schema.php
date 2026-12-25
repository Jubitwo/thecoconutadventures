<?php
declare(strict_types=1);

/* Datenbankaufbau. Neue Schritte immer nur hinten anfügen, bestehende nie ändern. */

function migrate(PDO $pdo): void
{
    $steps = [
        <<<'SQL'
        CREATE TABLE settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE COLLATE NOCASE, password TEXT,
            role TEXT NOT NULL DEFAULT 'member', status TEXT NOT NULL DEFAULT 'invited',
            name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, tagline TEXT NOT NULL DEFAULT '', avatar TEXT NOT NULL DEFAULT '',
            accent TEXT NOT NULL DEFAULT '', traits TEXT NOT NULL DEFAULT '{}', blocks TEXT NOT NULL DEFAULT '[]',
            contact INTEGER NOT NULL DEFAULT 0, contact_guests INTEGER NOT NULL DEFAULT 0,
            email TEXT NOT NULL DEFAULT '', notify INTEGER NOT NULL DEFAULT 0,
            version INTEGER NOT NULL DEFAULT 1, created INTEGER NOT NULL
        );
        CREATE TABLE sessions (id TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
        CREATE TABLE invites (token TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, expires INTEGER NOT NULL);
        CREATE TABLE posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT NOT NULL, slug TEXT NOT NULL UNIQUE,
            title TEXT NOT NULL, summary TEXT NOT NULL DEFAULT '', status TEXT NOT NULL,
            author_id INTEGER REFERENCES users(id) ON DELETE CASCADE, guest_name TEXT NOT NULL DEFAULT '',
            cover TEXT NOT NULL DEFAULT '', accent TEXT NOT NULL DEFAULT '',
            activity TEXT NOT NULL DEFAULT '', region TEXT NOT NULL DEFAULT '', difficulty INTEGER NOT NULL DEFAULT 0, scale TEXT NOT NULL DEFAULT '',
            km REAL, up INTEGER, down INTEGER, high INTEGER, minutes INTEGER,
            seasons TEXT NOT NULL DEFAULT '', dog TEXT NOT NULL DEFAULT '', tour_date TEXT NOT NULL DEFAULT '',
            blocks TEXT NOT NULL DEFAULT '[]', version INTEGER NOT NULL DEFAULT 1,
            created INTEGER NOT NULL, updated INTEGER NOT NULL, published INTEGER
        );
        CREATE INDEX posts_list ON posts (status, kind, published);
        CREATE TABLE pages (
            id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL,
            blocks TEXT NOT NULL DEFAULT '[]', nav INTEGER NOT NULL DEFAULT 1, sort INTEGER NOT NULL DEFAULT 100,
            status TEXT NOT NULL DEFAULT 'published', version INTEGER NOT NULL DEFAULT 1, updated INTEGER NOT NULL
        );
        CREATE TABLE revisions (
            id INTEGER PRIMARY KEY AUTOINCREMENT, type TEXT NOT NULL, ref INTEGER NOT NULL,
            blocks TEXT NOT NULL, created INTEGER NOT NULL
        );
        CREATE INDEX revisions_ref ON revisions (type, ref);
        CREATE TABLE media (
            id TEXT PRIMARY KEY, type TEXT NOT NULL, ext TEXT NOT NULL, w INTEGER, h INTEGER, seconds REAL,
            meta TEXT NOT NULL DEFAULT '{}', owner_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
            sid TEXT NOT NULL DEFAULT '', created INTEGER NOT NULL
        );
        CREATE TABLE media_refs (media TEXT NOT NULL REFERENCES media(id) ON DELETE CASCADE, type TEXT NOT NULL, ref INTEGER NOT NULL, PRIMARY KEY (media, type, ref));
        CREATE TABLE conversations (
            id INTEGER PRIMARY KEY AUTOINCREMENT, owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            other_id INTEGER REFERENCES users(id) ON DELETE CASCADE, guest_email TEXT NOT NULL DEFAULT '',
            created INTEGER NOT NULL, updated INTEGER NOT NULL
        );
        CREATE TABLE messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT, conversation_id INTEGER NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
            sender_id INTEGER REFERENCES users(id) ON DELETE CASCADE, body TEXT NOT NULL, created INTEGER NOT NULL, seen INTEGER NOT NULL DEFAULT 0
        );
        CREATE INDEX messages_conv ON messages (conversation_id);
        CREATE TABLE blocks (user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, blocked_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, PRIMARY KEY (user_id, blocked_id));
        CREATE TABLE guest_contacts (user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, hash TEXT NOT NULL, PRIMARY KEY (user_id, hash));
        CREATE TABLE reports (id INTEGER PRIMARY KEY AUTOINCREMENT, kind TEXT NOT NULL, target TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '', body TEXT NOT NULL, created INTEGER NOT NULL, done INTEGER NOT NULL DEFAULT 0);
        CREATE TABLE hits (bucket TEXT NOT NULL, ts INTEGER NOT NULL);
        CREATE INDEX hits_bucket ON hits (bucket, ts);
        SQL,
    ];
    $have = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($have >= count($steps)) {
        return;
    }
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Nach dem Warten auf die Sperre erneut lesen: eine zweite Anfrage könnte schneller gewesen sein.
        $have = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        for ($i = $have; $i < count($steps); $i++) {
            $pdo->exec($steps[$i]);
            $pdo->exec('PRAGMA user_version = ' . ($i + 1));
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function default_settings(): array
{
    return [
        'site_name' => 'The Coconut Adventures',
        'tagline' => 'Touren in den Bergen, an Seen und auf Trails',
        'logo' => '',
        'colors' => ['accent' => '#2F45C5', 'sign' => '#FFC21A'],
        'banner' => ['on' => false, 'text' => '', 'label' => '', 'url' => '', 'color' => 'sign', 'until' => ''],
        'footer' => 'Touren gehst du auf eigene Verantwortung. Prüfe Wetter, Verhältnisse und dein Können, bevor du startest.',
        'public' => false,
        'guest_tours' => true,
        'site_url' => '',
        'mail_from' => '',
        'imprint' => ['name' => '', 'street' => '', 'city' => '', 'email' => '', 'phone' => '', 'host' => ''],
        'activities' => [
            ['key' => 'wandern', 'name' => 'Wandern', 'icon' => 'boot', 'scale' => 'sac'],
            ['key' => 'bergtour', 'name' => 'Bergtour', 'icon' => 'peak', 'scale' => 'sac'],
            ['key' => 'klettersteig', 'name' => 'Klettersteig', 'icon' => 'carabiner', 'scale' => 'ferrata'],
            ['key' => 'mtb', 'name' => 'MTB & Trails', 'icon' => 'bike', 'scale' => 'mtb'],
            ['key' => 'trailrunning', 'name' => 'Trailrunning', 'icon' => 'run', 'scale' => 'sac'],
            ['key' => 'skitour', 'name' => 'Skitour', 'icon' => 'ski', 'scale' => 'ski'],
            ['key' => 'schneeschuh', 'name' => 'Schneeschuh', 'icon' => 'snow', 'scale' => 'snowshoe'],
            ['key' => 'see', 'name' => 'Am See', 'icon' => 'lake', 'scale' => ''],
        ],
    ];
}

/** Gebräuchliche Schwierigkeitsskalen, passend zur Aktivität. */
function scales(): array
{
    return [
        'sac' => ['SAC-Wanderskala', ['T1', 'T2', 'T3', 'T4', 'T5', 'T6']],
        'ferrata' => ['Klettersteigskala', ['A', 'A/B', 'B', 'B/C', 'C', 'C/D', 'D', 'D/E', 'E', 'E/F', 'F']],
        'mtb' => ['Singletrail-Skala', ['S0', 'S1', 'S2', 'S3', 'S4', 'S5']],
        'ski' => ['SAC-Skitourenskala', ['L', 'WS', 'ZS', 'S', 'SS', 'AS', 'EX']],
        'snowshoe' => ['SAC-Schneeschuhskala', ['WT1', 'WT2', 'WT3', 'WT4', 'WT5', 'WT6']],
    ];
}
