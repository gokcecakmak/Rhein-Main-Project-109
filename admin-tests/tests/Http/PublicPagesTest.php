<?php

/**
 * Tests for the public pages (frontend).
 *
 * Checks that every page opens without PHP errors, that the shared header,
 * footer and sidebars work, and that the seminar page filters correctly
 * (hidden seminars, type filter, date filter, empty results, escaping).
 *
 * What these tests can NOT check is how the pages look (colours, layout,
 * hover menus, phone view). That is covered by the manual checklist in
 * TESTING.md (F-tests).
 */
class PublicPagesTest extends HttpTestCase
{
    /** All public pages. Every one of them must open without errors. */
    private const PAGES = [
        '/index.php',
        '/seminars.php',
        '/ueber-uns.php',
        '/kontakt.php',
        '/impressum.php',
        '/datenschutz.php',
        '/sitemap.php',
        '/personen.php',
    ];

    /**
     * Linked pages that do not exist yet. The link test skips them.
     * Remove a page from this list as soon as it is created.
     */
    private const KNOWN_MISSING_PAGES = [
        'suche.php',
        'darmstadt.php',
        'frankfurt.php',
        'mainz.php',
    ];

    private const ERROR_LOG = '/php-test-server.log';

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Adds a seminar to the test database. */
    private function addSeminar(string $title, string $type, string $startsAt, bool $hidden = false): void
    {
        $this->db->prepare(
            'INSERT INTO seminars (type, title, speaker, starts_at, location, abstract, hidden)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$type, $title, 'Test Speaker', $startsAt, 'Test Room', 'Test abstract', $hidden ? 1 : 0]);
    }

    /** A date relative to today, e.g. inDays(10) = in 10 days at 16:00. */
    private function inDays(int $days): string
    {
        return date('Y-m-d 16:00:00', strtotime("$days days"));
    }

    /** Number of seminars shown in the list on a page. */
    private function countSeminars(string $html): int
    {
        return substr_count($html, 'class="seminar-item"');
    }

    /** Current size of the test server's error log (to see if a request added errors). */
    private function errorLogSize(): int
    {
        clearstatcache();
        $file = sys_get_temp_dir() . self::ERROR_LOG;
        return file_exists($file) ? filesize($file) : 0;
    }

    /** Opens a page and fails if it does not return 200 or writes a PHP error/warning. */
    private function getWithoutErrors(string $path): array
    {
        $before = $this->errorLogSize();
        $res = $this->get($path);
        usleep(50_000); // give the server a moment to write the log

        $this->assertSame(200, $res['status'], "$path did not return 200.");

        $newLog = (string) @file_get_contents(sys_get_temp_dir() . self::ERROR_LOG, false, null, $before);
        $this->assertDoesNotMatchRegularExpression(
            '/PHP (Fatal error|Warning|Notice|Deprecated|Parse error)/',
            $newLog,
            "$path wrote a PHP error or warning:\n$newLog"
        );
        return $res;
    }

    // ------------------------------------------------------------------
    // All pages
    // ------------------------------------------------------------------

    public function testEveryPageOpensWithoutPhpErrors(): void
    {
        $this->addSeminar('Some Seminar', 'Oberseminar Mainz', $this->inDays(5));

        foreach (self::PAGES as $page) {
            $this->getWithoutErrors($page);
        }
    }

    public function testEveryPageHasHeaderAndFooter(): void
    {
        foreach (self::PAGES as $page) {
            $body = $this->get($page)['body'];
            $this->assertStringContainsString('<header>', $body, "$page has no header.");
            $this->assertStringContainsString('class="topbar"', $body, "$page has no top bar.");
            $this->assertStringContainsString('<footer>', $body, "$page has no footer.");
            $this->assertStringContainsString('alt="Stochastik Rhein-Main"', $body, "$page has no logo.");
        }
    }

    public function testMenuHighlightsTheCurrentPage(): void
    {
        $cases = [
            '/index.php'     => 'index.php',
            '/seminars.php'  => 'seminars.php',
            '/ueber-uns.php' => 'ueber-uns.php',
            '/kontakt.php'   => 'kontakt.php',
            '/personen.php'  => 'personen.php',
        ];
        foreach ($cases as $page => $link) {
            $body = $this->get($page)['body'];
            $this->assertMatchesRegularExpression(
                '/<a href="' . preg_quote($link, '/') . '" class="active">/',
                $body,
                "On $page the menu item $link is not highlighted."
            );
        }
    }

    public function testInternalLinksPointToExistingPages(): void
    {
        $this->addSeminar('Some Seminar', 'Oberseminar Mainz', $this->inDays(5));
        $srcDir = realpath(__DIR__ . '/../../../src');
        $broken = [];

        foreach (self::PAGES as $page) {
            preg_match_all('/href="([a-z0-9_-]+\.php)[^"]*"/i', $this->get($page)['body'], $m);
            foreach (array_unique($m[1]) as $file) {
                if (!in_array($file, self::KNOWN_MISSING_PAGES, true) && !file_exists("$srcDir/$file")) {
                    $broken[] = "$page links to $file";
                }
            }
        }
        $this->assertSame([], $broken, "Links to pages that do not exist:\n" . implode("\n", $broken));
    }

    // ------------------------------------------------------------------
    // Menu drop-down and sitemap (types from the database)
    // ------------------------------------------------------------------

    public function testMenuDropDownListsSeminarTypesFromTheDatabase(): void
    {
        $this->addSeminar('A', 'Oberseminar Darmstadt', $this->inDays(5));
        $this->addSeminar('B', 'Brand New Type', $this->inDays(6));

        $body = $this->get('/index.php')['body'];

        $this->assertStringContainsString('seminars.php?type=Oberseminar+Darmstadt', $body);
        $this->assertStringContainsString('seminars.php?type=Brand+New+Type', $body,
            'A new seminar type must appear in the menu without changing the code.');
    }

    public function testTypeOfHiddenSeminarIsNotInMenuOrSitemap(): void
    {
        $this->addSeminar('Secret', 'Secret Type', $this->inDays(5), hidden: true);

        $this->assertStringNotContainsString('Secret Type', $this->get('/index.php')['body']);
        $this->assertStringNotContainsString('Secret Type', $this->get('/sitemap.php')['body']);
    }

    public function testSitemapListsSeminarTypes(): void
    {
        $this->addSeminar('A', 'Workshop', $this->inDays(5));

        $body = $this->get('/sitemap.php')['body'];
        $this->assertStringContainsString('seminars.php?type=Workshop', $body);
    }

    // ------------------------------------------------------------------
    // Seminar page
    // ------------------------------------------------------------------

    public function testSeminarPageShowsOnlyUpcomingSeminarsByDefault(): void
    {
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(10));
        $this->addSeminar('Past Talk', 'Workshop', $this->inDays(-10));

        $body = $this->getWithoutErrors('/seminars.php')['body'];

        $this->assertStringContainsString('Future Talk', $body);
        $this->assertStringNotContainsString('Past Talk', $body);
        $this->assertSame(1, $this->countSeminars($body));
    }

    public function testHiddenSeminarIsNotShown(): void
    {
        $this->addSeminar('Visible Talk', 'Workshop', $this->inDays(10));
        $this->addSeminar('Hidden Talk', 'Workshop', $this->inDays(11), hidden: true);

        $body = $this->get('/seminars.php')['body'];

        $this->assertStringContainsString('Visible Talk', $body);
        $this->assertStringNotContainsString('Hidden Talk', $body);
    }

    public function testUpcomingSeminarsAreSortedSoonestFirst(): void
    {
        $this->addSeminar('Later Talk', 'Workshop', $this->inDays(20));
        $this->addSeminar('Sooner Talk', 'Workshop', $this->inDays(3));

        $body = $this->get('/seminars.php')['body'];

        $this->assertLessThan(strpos($body, 'Later Talk'), strpos($body, 'Sooner Talk'));
    }

    public function testTypeFilterShowsOnlyThatType(): void
    {
        $this->addSeminar('Mainz Talk', 'Oberseminar Mainz', $this->inDays(5));
        $this->addSeminar('Frankfurt Talk', 'Stochastik-Kolloquium Frankfurt', $this->inDays(6));

        $body = $this->getWithoutErrors('/seminars.php?type=Oberseminar+Mainz')['body'];

        $this->assertStringContainsString('Mainz Talk', $body);
        $this->assertStringNotContainsString('Frankfurt Talk', $body);
        $this->assertMatchesRegularExpression('/class="banner-title">Oberseminar Mainz</', $body,
            'The banner should show the chosen type.');
    }

    public function testSidebarOnSeminarPageListsTypesAndHighlightsTheChosenOne(): void
    {
        $this->addSeminar('A', 'Oberseminar Mainz', $this->inDays(5));
        $this->addSeminar('B', 'Workshop', $this->inDays(6));

        $body = $this->get('/seminars.php?type=Workshop')['body'];

        $this->assertStringContainsString('href="seminars.php?type=Oberseminar+Mainz" class=""', $body);
        $this->assertStringContainsString('href="seminars.php?type=Workshop" class="active"', $body);
    }

    public function testDateFilterAlsoFindsPastSeminars(): void
    {
        $this->addSeminar('Talk 2020', 'Workshop', '2020-06-15 16:00:00');
        $this->addSeminar('Talk 2021', 'Workshop', '2021-06-15 16:00:00');
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(10));

        $body = $this->getWithoutErrors(
            '/seminars.php?from_d=1&from_m=1&from_y=2020&to_d=31&to_m=12&to_y=2020'
        )['body'];

        $this->assertStringContainsString('Talk 2020', $body);
        $this->assertStringNotContainsString('Talk 2021', $body);
        $this->assertStringNotContainsString('Future Talk', $body);
    }

    public function testDateFilterIncludesSeminarsOnTheLastDay(): void
    {
        $this->addSeminar('Evening Talk', 'Workshop', '2020-12-31 20:00:00');

        $body = $this->get('/seminars.php?from_d=1&from_m=12&from_y=2020&to_d=31&to_m=12&to_y=2020')['body'];

        $this->assertStringContainsString('Evening Talk', $body);
    }

    public function testInvalidDateIsIgnored(): void
    {
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(10));
        $this->addSeminar('Past Talk', 'Workshop', '2020-06-15 16:00:00');

        // 31 February does not exist -> filter is ignored, upcoming seminars are shown
        $body = $this->getWithoutErrors('/seminars.php?from_d=31&from_m=2&from_y=2020')['body'];

        $this->assertStringContainsString('Future Talk', $body);
        $this->assertStringNotContainsString('Past Talk', $body);
    }

    public function testEmptyResultShowsMessage(): void
    {
        $body = $this->get('/seminars.php?type=Type+Without+Seminars')['body'];

        $this->assertSame(0, $this->countSeminars($body));
        $this->assertStringContainsString('Momentan konnten leider keine Veranstaltungen gefunden werden.', $body);
    }

    public function testSeminarTextIsEscaped(): void
    {
        $this->addSeminar('<script>alert(1)</script>', '<b>Evil Type</b>', $this->inDays(5));

        $body = $this->get('/seminars.php')['body'];

        $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
        $this->assertStringNotContainsString('<b>Evil Type</b>', $body);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
    }

    public function testStrangeUrlParametersDoNotBreakThePage(): void
    {
        $this->addSeminar('Normal Talk', 'Workshop', $this->inDays(5));

        // SQL injection attempt: must find nothing instead of everything
        $body = $this->getWithoutErrors('/seminars.php?type=' . urlencode("' OR '1'='1"))['body'];
        $this->assertStringNotContainsString('Normal Talk', $body);

        // Arrays instead of text, letters instead of numbers
        $this->getWithoutErrors('/seminars.php?type[]=x');
        $this->getWithoutErrors('/seminars.php?from_d[]=1&from_m=abc&from_y=-5');
    }

    // ------------------------------------------------------------------
    // Archive and "Andere Veranstaltungen"
    // ------------------------------------------------------------------

    public function testArchiveShowsOnlyPastSeminarsNewestFirst(): void
    {
        $this->addSeminar('Old Talk', 'Workshop', '2020-06-15 16:00:00');
        $this->addSeminar('Newer Talk', 'Workshop', $this->inDays(-5));
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(5));
        $this->addSeminar('Hidden Old Talk', 'Workshop', '2021-01-01 16:00:00', hidden: true);

        $body = $this->getWithoutErrors('/seminars.php?archive=1')['body'];

        $this->assertStringContainsString('Old Talk', $body);
        $this->assertStringContainsString('Newer Talk', $body);
        $this->assertStringNotContainsString('Future Talk', $body);
        $this->assertStringNotContainsString('Hidden Old Talk', $body);
        $this->assertLessThan(strpos($body, 'Old Talk'), strpos($body, 'Newer Talk'), 'Archive must be newest first.');
        $this->assertStringContainsString('href="seminars.php?archive=1" class="active"', $body);
    }

    public function testArchiveCanBeFilteredByType(): void
    {
        $this->addSeminar('Past Mainz Talk', 'Oberseminar Mainz', $this->inDays(-10));
        $this->addSeminar('Past Workshop', 'Workshop', $this->inDays(-10));

        $body = $this->getWithoutErrors('/seminars.php?type=Oberseminar+Mainz&archive=1')['body'];

        $this->assertStringContainsString('Past Mainz Talk', $body);
        $this->assertStringNotContainsString('Past Workshop', $body);
        // Sidebar links lead to the normal (upcoming) list of the type
        $this->assertStringContainsString('href="seminars.php?type=Workshop" class=""', $body);
        $this->assertStringNotContainsString('name="q"', $this->get('/seminars.php?type=Workshop')['body']);
    }

    public function testUpcomingListLinksToArchiveOfSameType(): void
    {
        $this->addSeminar('A', 'Oberseminar Mainz', $this->inDays(5));

        $body = $this->get('/seminars.php?type=Oberseminar+Mainz')['body'];

        $this->assertStringContainsString('href="seminars.php?type=Oberseminar+Mainz&amp;archive=1"', $body);
    }

    public function testAndereVeranstaltungenComesFromDatabaseAndIsListedLast(): void
    {
        $this->addSeminar('Other Event', 'Andere Veranstaltungen', $this->inDays(5));
        $this->addSeminar('Workshop Event', 'Workshop', $this->inDays(6));

        $body = $this->get('/seminars.php')['body'];
        $sidebar = substr($body, strpos($body, 'class="sidebar"'));

        $this->assertStringContainsString('seminars.php?type=Andere+Veranstaltungen', $sidebar);
        $this->assertLessThan(
            strpos($sidebar, 'type=Andere+Veranstaltungen'),
            strpos($sidebar, 'type=Workshop'),
            '"Andere Veranstaltungen" must come after the other types.'
        );
    }

    public function testArchiveSearchFindsPastSeminarsByTitleSpeakerAndAbstract(): void
    {
        $this->addSeminar('Markov Chains Talk', 'Workshop', $this->inDays(-10));
        $this->addSeminar('Brownian Motion Talk', 'Workshop', $this->inDays(-20));
        $this->addSeminar('Future Markov Talk', 'Workshop', $this->inDays(10));
        $this->addSeminar('Hidden Markov Talk', 'Workshop', $this->inDays(-5), hidden: true);

        $body = $this->getWithoutErrors('/seminars.php?archive=1&q=markov')['body'];

        $this->assertStringContainsString('Markov Chains Talk', $body);
        $this->assertStringNotContainsString('Brownian Motion Talk', $body);
        $this->assertStringNotContainsString('Future Markov Talk', $body, 'Archive search must not show upcoming seminars.');
        $this->assertStringNotContainsString('Hidden Markov Talk', $body);

        // Search also looks at speaker and abstract ("Test Speaker", "Test abstract" from addSeminar)
        $this->assertSame(2, $this->countSeminars($this->get('/seminars.php?archive=1&q=Test+Speaker')['body']));
    }

    public function testArchiveSearchBoxOnlyInArchive(): void
    {
        $this->assertStringContainsString('name="q"', $this->get('/seminars.php?archive=1')['body']);
        $this->assertStringNotContainsString('name="q"', $this->get('/seminars.php')['body']);

        // A search term on the normal page is ignored
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(5));
        $this->assertStringContainsString('Future Talk', $this->get('/seminars.php?q=nothingmatches')['body']);
    }

    public function testArchiveSearchCombinesWithTypeAndIsSafe(): void
    {
        $this->addSeminar('Mainz Markov', 'Oberseminar Mainz', $this->inDays(-10));
        $this->addSeminar('Workshop Markov', 'Workshop', $this->inDays(-10));

        $body = $this->get('/seminars.php?archive=1&type=Workshop&q=Markov')['body'];
        $this->assertStringContainsString('Workshop Markov', $body);
        $this->assertStringNotContainsString('Mainz Markov', $body);

        // % is searched as a normal character, not as "match everything"
        $this->assertSame(0, $this->countSeminars($this->getWithoutErrors('/seminars.php?archive=1&q=%25')['body']));
        // Search term is escaped when shown in the box
        $this->assertStringContainsString('value="&lt;b&gt;"', $this->get('/seminars.php?archive=1&q=%3Cb%3E')['body']);
        $this->getWithoutErrors('/seminars.php?archive=1&q[]=x');
    }

    // ------------------------------------------------------------------
    // Seminar detail page (seminar.php?id=...)
    // ------------------------------------------------------------------

    /** Id of the seminar with this title. */
    private function seminarId(string $title): int
    {
        $stmt = $this->db->prepare('SELECT id FROM seminars WHERE title = ?');
        $stmt->execute([$title]);
        return (int) $stmt->fetchColumn();
    }

    public function testListLinksToTheDetailPage(): void
    {
        $this->addSeminar('Linked Talk', 'Workshop', $this->inDays(5));
        $id = $this->seminarId('Linked Talk');

        $body = $this->get('/seminars.php')['body'];

        $this->assertStringContainsString('href="seminar.php?id=' . $id . '"', $body);
        $this->assertStringContainsString('Mehr erfahren', $body);
    }

    public function testDetailPageShowsAllInformation(): void
    {
        $this->addSeminar('Detail Talk', 'Workshop', $this->inDays(5));
        $id = $this->seminarId('Detail Talk');

        $body = $this->getWithoutErrors("/seminar.php?id=$id")['body'];

        $this->assertStringContainsString('<h1>Detail Talk</h1>', $body);
        $this->assertStringContainsString('Test Speaker', $body);
        $this->assertStringContainsString('Test Room', $body);
        $this->assertStringContainsString('Test abstract', $body);
        $this->assertStringContainsString('keine Anmeldung erforderlich', $body);
        $this->assertStringContainsString('href="seminars.php?type=Workshop" class="active"', $body);
    }

    public function testListShowsShortAbstractDetailPageTheFullOne(): void
    {
        $long = str_repeat('Long abstract sentence. ', 40) . 'THE END';
        $this->db->prepare(
            'INSERT INTO seminars (type, title, speaker, starts_at, location, abstract, hidden) VALUES (?, ?, ?, ?, ?, ?, 0)'
        )->execute(['Workshop', 'Long Talk', 'S', $this->inDays(5), 'R', $long]);

        $this->assertStringNotContainsString('THE END', $this->get('/seminars.php')['body']);
        $this->assertStringContainsString('THE END', $this->get('/seminar.php?id=' . $this->seminarId('Long Talk'))['body']);
    }

    public function testBackLinkLeadsToArchiveForPastSeminars(): void
    {
        $this->addSeminar('Old Talk', 'Workshop', $this->inDays(-30));
        $body = $this->get('/seminar.php?id=' . $this->seminarId('Old Talk'))['body'];

        $this->assertStringContainsString('class="back-link" href="seminars.php?type=Workshop&amp;archive=1"', $body);
    }

    public function testHiddenOrUnknownSeminarGives404(): void
    {
        $this->addSeminar('Secret Talk', 'Workshop', $this->inDays(5), hidden: true);
        $hiddenId = $this->seminarId('Secret Talk');

        foreach (["/seminar.php?id=$hiddenId", '/seminar.php?id=999999', '/seminar.php?id=abc', '/seminar.php', '/seminar.php?id[]=1'] as $url) {
            $res = $this->get($url);
            $this->assertSame(404, $res['status'], "$url should give 404.");
            $this->assertStringNotContainsString('Secret Talk', $res['body']);
        }
    }

    public function testDetailPageInEnglishAndEscaped(): void
    {
        $this->addSeminar('<script>x</script>', 'Workshop', $this->inDays(5));
        $body = $this->getWithoutErrors('/seminar.php?id=' . $this->seminarId('<script>x</script>') . '&lang=en')['body'];

        $this->assertStringContainsString('No registration is required for this event.', $body);
        $this->assertStringNotContainsString('<script>x</script>', $body);
    }

    // ------------------------------------------------------------------
    // Language switch (German / English)
    // ------------------------------------------------------------------

    public function testEveryPageOpensInEnglishWithoutErrors(): void
    {
        $this->addSeminar('Some Seminar', 'Workshop', $this->inDays(5));

        foreach (self::PAGES as $page) {
            $body = $this->getWithoutErrors($page . '?lang=en')['body'];
            $this->assertStringContainsString('<html lang="en">', $body, "$page is not in English.");
        }
    }

    public function testGermanIsTheDefault(): void
    {
        $body = $this->get('/index.php')['body'];

        $this->assertStringContainsString('<html lang="de">', $body);
        $this->assertStringContainsString('Veranstaltungen', $body);
    }

    public function testEnglishTextsAreShown(): void
    {
        $this->addSeminar('Future Talk', 'Workshop', $this->inDays(5));

        $body = $this->get('/seminars.php?lang=en')['body'];

        $this->assertStringContainsString('Apply filter', $body);
        $this->assertStringContainsString('Speaker:', $body);
        $this->assertStringNotContainsString('Filter anwenden', $body);
        $this->assertStringNotContainsString('Referent:', $body);
    }

    public function testEmptyResultMessageIsTranslated(): void
    {
        $body = $this->get('/seminars.php?type=Nothing&lang=en')['body'];

        $this->assertStringContainsString('Unfortunately, no events could be found at the moment.', $body);
    }

    public function testLanguageChoiceIsRememberedInACookie(): void
    {
        $this->get('/index.php?lang=en');
        $this->assertMatchesRegularExpression('/\tlang\ten$/m', $this->cookieList(), 'The language cookie was not set.');

        // Next page without ?lang=: still English
        $this->assertStringContainsString('<html lang="en">', $this->get('/kontakt.php')['body']);

        // Switching back to German
        $this->get('/index.php?lang=de');
        $this->assertStringContainsString('<html lang="de">', $this->get('/kontakt.php')['body']);
    }

    public function testUnknownLanguageFallsBackToGerman(): void
    {
        $this->assertStringContainsString('<html lang="de">', $this->getWithoutErrors('/index.php?lang=fr')['body']);
        $this->getWithoutErrors('/index.php?lang[]=en');
    }

    public function testLanguageLinksKeepTheCurrentFilter(): void
    {
        $this->addSeminar('A', 'Workshop', $this->inDays(5));

        $body = $this->get('/seminars.php?type=Workshop&archive=1')['body'];

        $this->assertStringContainsString('href="?type=Workshop&amp;archive=1&amp;lang=en"', $body);
    }

    // ------------------------------------------------------------------
    // Sidebars on the other pages
    // ------------------------------------------------------------------

    public function testInfoPagesShowSidebarWithCurrentPageHighlighted(): void
    {
        foreach (['impressum.php', 'datenschutz.php', 'sitemap.php'] as $page) {
            $body = $this->get("/$page")['body'];
            $this->assertStringContainsString('class="sidebar"', $body, "$page has no sidebar.");
            $this->assertStringContainsString('href="' . $page . '" class="active"', $body,
                "$page is not highlighted in its own sidebar.");
        }
    }

    public function testPersonenPageShowsUniversitySidebar(): void
    {
        $body = $this->getWithoutErrors('/personen.php')['body'];

        $this->assertStringContainsString('class="sidebar"', $body);
        $this->assertStringContainsString('TU Darmstadt', $body);
        $this->assertStringContainsString('Goethe Universität Frankfurt', $body);
        $this->assertStringContainsString('JG|U Mainz', $body);
    }
}