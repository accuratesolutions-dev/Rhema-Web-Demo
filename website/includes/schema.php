<?php
/** Creates tables on first run and seeds starter content. Safe to run on every request. */
declare(strict_types=1);

function rbc_migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '');
    CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'editor', active INTEGER NOT NULL DEFAULT 1,
        last_login TEXT, created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS services (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, day TEXT NOT NULL, time TEXT NOT NULL,
        highlight INTEGER NOT NULL DEFAULT 0, sort INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS beliefs (id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT NOT NULL DEFAULT '', sort INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS leaders (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, role TEXT NOT NULL DEFAULT '', bio TEXT NOT NULL DEFAULT '',
        photo_path TEXT, sort INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS sermons (
        id INTEGER PRIMARY KEY, title TEXT NOT NULL, preacher TEXT NOT NULL DEFAULT '', scripture TEXT NOT NULL DEFAULT '',
        series TEXT NOT NULL DEFAULT '', preached_on TEXT NOT NULL, summary TEXT NOT NULL DEFAULT '',
        video_url TEXT NOT NULL DEFAULT '', audio_path TEXT, notes_path TEXT, thumb_path TEXT,
        duration TEXT NOT NULL DEFAULT '', status TEXT NOT NULL DEFAULT 'published', plays INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS events (
        id INTEGER PRIMARY KEY, title TEXT NOT NULL, starts_at TEXT NOT NULL, ends_at TEXT, location TEXT NOT NULL DEFAULT '',
        description TEXT NOT NULL DEFAULT '', rsvp INTEGER NOT NULL DEFAULT 1, rsvp_label TEXT NOT NULL DEFAULT 'RSVP',
        capacity INTEGER, image_path TEXT, status TEXT NOT NULL DEFAULT 'published',
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS rsvps (
        id INTEGER PRIMARY KEY, event_id INTEGER NOT NULL REFERENCES events(id) ON DELETE CASCADE,
        name TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '', guests INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS ministries (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', schedule TEXT NOT NULL DEFAULT '',
        leader TEXT NOT NULL DEFAULT '', color TEXT NOT NULL DEFAULT 'red', active INTEGER NOT NULL DEFAULT 1, sort INTEGER NOT NULL DEFAULT 0);
    CREATE TABLE IF NOT EXISTS signups (
        id INTEGER PRIMARY KEY, ministry_id INTEGER REFERENCES ministries(id) ON DELETE SET NULL,
        name TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '', message TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'new', created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS visits (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, phone TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '',
        visit_date TEXT, adults INTEGER NOT NULL DEFAULT 1, children INTEGER NOT NULL DEFAULT 0, notes TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'new', created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS prayers (
        id INTEGER PRIMARY KEY, name TEXT NOT NULL DEFAULT '', phone TEXT NOT NULL DEFAULT '', request TEXT NOT NULL,
        wants_call INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT 'new', assigned_to TEXT NOT NULL DEFAULT '',
        created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS gifts (
        id INTEGER PRIMARY KEY, reference TEXT NOT NULL UNIQUE, name TEXT NOT NULL DEFAULT '', email TEXT NOT NULL DEFAULT '',
        phone TEXT NOT NULL DEFAULT '', amount_kobo INTEGER NOT NULL, fund TEXT NOT NULL DEFAULT 'Offering',
        method TEXT NOT NULL DEFAULT 'paystack', status TEXT NOT NULL DEFAULT 'pending', note TEXT NOT NULL DEFAULT '',
        given_on TEXT NOT NULL DEFAULT (date('now','localtime')), created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')));
    CREATE TABLE IF NOT EXISTS hits (id INTEGER PRIMARY KEY, bucket TEXT NOT NULL, ip TEXT NOT NULL, at TEXT NOT NULL);
    CREATE INDEX IF NOT EXISTS hits_lookup ON hits(bucket, ip, at);
    CREATE INDEX IF NOT EXISTS sermons_date ON sermons(status, preached_on);
    CREATE INDEX IF NOT EXISTS events_date ON events(status, starts_at);
    SQL);

    if ((int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0) rbc_seed($pdo);
}

function rbc_seed(PDO $pdo): void
{
    $pdo->beginTransaction();
    $set = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?)');
    $defaults = [
        'church_name' => 'Rhema Baptist Church',
        'tagline' => 'Arena of Miracles',
        'city' => 'Osogbo',
        'hero_badge' => 'This Sunday',
        'hero_title' => 'Come and see what God is doing in Osogbo',
        'hero_text' => "We're a Bible-teaching Baptist family that loves to pray, sing and welcome new faces. Come as you are. We'll save you a seat.",
        'about_title' => 'Rooted in the Word, open to the city',
        'about_text' => 'Rhema means "the spoken word." We are a member church of the Nigerian Baptist Convention, and everything we do starts with Scripture: preaching it, praying it and living it out across Osogbo.',
        'visit_steps' => "Arrive and park|Free parking inside the church compound. Ushers at the gate will point you in.\nWorship together|About 2 hours: hymns, praise in English and Yoruba, prayer, and a sermon from the Bible.\nKids are cared for|Children's church runs during the sermon. Sign your child in at the kids' desk; only you can pick them up.\nWear what's comfortable|Some come in agbada and gele, some in jeans. Nobody will mind either way.",
        'address' => 'Osogbo, Osun State, Nigeria',
        'map_url' => '',
        'phone' => '',
        'whatsapp' => '',
        'email' => '',
        'livestream_url' => '',
        'livestream_note' => 'Live on YouTube and Facebook, Sundays 9:30 am',
        'youtube_url' => '', 'facebook_url' => '', 'instagram_url' => '',
        'bank_name' => '', 'account_number' => '', 'account_name' => 'Rhema Baptist Church, Osogbo',
        'give_text' => "Tithes, offerings and project giving, paid securely by card, bank transfer or USSD. You'll get a receipt by email.",
        'give_amounts' => '2000,5000,10000,25000',
        'funds' => "Tithe\nOffering\nChurch building project\nMissions and outreach\nWelfare",
        'paystack_public' => '', 'paystack_secret' => '',
        'announcement' => '',
        'notify_email' => '',
        'privacy_text' => "We collect the details you give us through this website (such as your name, phone number, email and prayer requests) only to care for you and run church activities.\n\nPrayer requests are seen only by our pastors and prayer team. We never sell or share your details with anyone outside the church.\n\nOnline gifts are processed by Paystack; we never see or store your card details.\n\nTo see, change or remove the information we hold about you, contact the church office.",
        'safeguarding_text' => "Rhema Baptist Church is committed to the safety of every child and vulnerable adult in our care.\n\nEveryone who serves with children or youth is screened and trained before they serve. Children are signed in and out at the kids' desk, and are only released to the adult who signed them in.\n\nTwo adults are present in every children's room. If you have a safeguarding concern, speak to any pastor or contact the church office straight away.",
    ];
    foreach ($defaults as $k => $v) $set->execute([$k, $v]);

    $ins = fn(string $sql, array $rows) => array_map(fn($r) => $pdo->prepare($sql)->execute($r), $rows);

    $ins('INSERT INTO services (name, day, time, highlight, sort) VALUES (?,?,?,?,?)', [
        ['Sunday School', 'Sunday', '8:00 am', 0, 1],
        ['Sunday Worship', 'Sunday', '9:30 am', 0, 2],
        ['Bible Study', 'Wednesday', '5:00 pm', 0, 3],
        ['Miracle Service', 'Friday', '5:00 pm', 1, 4],
    ]);
    $ins('INSERT INTO beliefs (title, body, sort) VALUES (?,?,?)', [
        ['The Bible', "God's inspired Word and our final authority for faith and life.", 1],
        ['Salvation by grace', 'Through faith in Jesus Christ alone, never by our own works.', 2],
        ["Believer's baptism", 'By immersion, as a public witness of new life in Christ.', 3],
        ['Prayer and the Spirit', 'We pray expecting God to answer, heal and change lives.', 4],
        ["The Lord's Supper", "Shared together in remembrance of Christ's death.", 5],
        ['The Great Commission', 'Making disciples in Osogbo, Osun State and beyond.', 6],
    ]);
    $ins('INSERT INTO leaders (name, role, sort) VALUES (?,?,?)', [
        ['Rev. [Name]', 'Senior Pastor', 1],
        ['Rev. [Name]', 'Associate Pastor', 2],
        ['Pastor [Name]', 'Youth and Children', 3],
    ]);
    $ins('INSERT INTO ministries (name, description, schedule, color, sort) VALUES (?,?,?,?,?)', [
        ['Rhema Kids', "Sunday School and children's church for ages 3 to 12, run by trained, screened volunteers.", 'Sundays, 8:00 am', 'yellow', 1],
        ['Youth fellowship', 'Teens and young adults growing in faith, music, sports and service.', 'Saturdays, 4:00 pm', 'red', 2],
        ["Women's Missionary Union", 'Bible study, prayer and outreach for women of every age.', 'Second Saturday, 10:00 am', 'lavender', 3],
        ["Men's Missionary Union", 'Fellowship, mentoring and service projects for men.', 'First Saturday, 9:00 am', 'black', 4],
        ['Choir and music', 'Lead the church in hymns and praise. Singers and instrumentalists welcome.', 'Rehearsals Thursdays, 5:00 pm', 'yellow', 5],
        ['Outreach and welfare', 'Evangelism, hospital visits and food support for families in Osogbo.', 'Monthly outreach Saturday', 'red', 6],
    ]);
    $ins('INSERT INTO events (title, starts_at, ends_at, location, description, rsvp_label) VALUES (?,?,?,?,?,?)', [
        ['Thanksgiving and harvest service', '2026-12-06 09:30', '2026-12-06 12:30', 'Main auditorium', 'Come with a thankful heart as we celebrate what God has done this year.', 'RSVP'],
        ["Children's Christmas program", '2026-12-13 16:00', '2026-12-13 18:00', 'Main auditorium', 'Rhema Kids present the Christmas story in drama and song.', 'Register a child'],
        ['Carols by candlelight', '2026-12-20 18:00', '2026-12-20 20:00', 'Church compound', 'Carols, Scripture readings and candlelight. Bring a friend.', 'RSVP'],
        ['Crossover night service', '2026-12-31 22:00', '2027-01-01 01:00', 'Main auditorium', 'Cross into 2027 in worship, prayer and thanksgiving.', 'RSVP'],
    ]);
    $ins('INSERT INTO sermons (title, preacher, scripture, series, preached_on, summary, duration) VALUES (?,?,?,?,?,?,?)', [
        ['Faith comes by hearing', 'Senior Pastor', 'Romans 10:17', 'The Living Word', '2026-11-22', 'Faith grows when we listen to what God has spoken.', '52 min'],
        ['When God speaks', 'Senior Pastor', 'Hebrews 4:12', 'The Living Word', '2026-11-15', 'The Word of God is living and active.', '48 min'],
        ['Ask, seek, knock', 'Associate Pastor', 'Matthew 7:7-11', '', '2026-11-08', 'Jesus invites us to pray with persistence and trust.', '51 min'],
        ['The God who heals', 'Senior Pastor', 'Exodus 15:26', '', '2026-11-01', 'The Lord our healer, then and now.', '55 min'],
    ]);
    $pdo->commit();
}
