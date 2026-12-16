# Testing

We test our software with a manual test checklist and a small automated check.

## When and who
- The checklist is worked through before every AG meeting and after bigger merges.
- The tester is a member of a pair that did not write the tested feature (same rotation as for code reviews).
- Every run is logged in the test log below (date, tester, result).

## Setup
Run `docker compose down -v` and `docker compose up --build -d`, then open http://localhost:8080.

## Manual test checklist
Public pages
- T1: The homepage opens without errors, header and footer are visible.
- T2: The seminar list shows the example seminars.
- T3: A seminar set to hidden does not appear on the public pages.
- T4: The seminar filter shows only the chosen type, and "All types" shows everything again.

Admin area
- T5: Login with the example account works and leads to the dashboard.
- T6: Login with a wrong password is rejected with an error message.
- T7: Opening the dashboard without being logged in redirects to the login page.
- T8: After logout the dashboard is no longer accessible.
- T9: Adding a seminar in the dashboard makes it appear on the public list.
- T10: Editing a seminar changes it on the public list.
- T11: Deleting a seminar removes it from the public list.
- T12: Adding, editing and deleting people works in the dashboard.

Frontend (design and pages)
- T13: All menu links (Startseite, Seminare, Personen, Über uns, Kontakt) open the right page.
- T14: The current page is highlighted in the menu.
- T15: Über uns, Kontakt, Personen, Impressum, Datenschutz and Sitemap load without errors.
- T16: Footer links work.
- T17: The design matches the old website (logo, banner, colors, font).
- T18: The pages look correct in Chrome, Firefox and Safari.
- T19: The pages are usable in the mobile view (browser dev tools).

## Automated check
GitHub Actions (`.github/workflows/ci.yml`) checks the PHP syntax of all files in `src/` for every pull request. Results: Actions tab of the repository.

## Test log
| Date | Tester | Tests | Result | Notes |
|------|--------|-------|--------|-------|
| 2026-12-14 | Gökçe (Database) | T1, T2, T4-T8 | Passed | Menu links (Über uns, Personen, Kontakt, News) do not lead anywhere yet, the pages are in PR #10. |
| 2026-12-14 | Yağmur (Database) | T3, T9-T12 | Passed | Test seminar and test person were created, edited and deleted again. |
