<?php
require __DIR__ . '/auth.php';
require_login();
require __DIR__ . '/../db.php';

$tab = ($_GET['tab'] ?? '') === 'people' ? 'people' : 'seminars';
$formError = '';

$seminarForm = [
    'id'        => '',
    'type'      => '',
    'title'     => '',
    'speaker'   => '',
    'starts_at' => '',
    'location'  => '',
    'abstract'  => '',
    'hidden'    => 0,
];

$personForm = [
    'id'       => '',
    'name'     => '',
    'location' => '',
    'former'   => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_str('action');
    $tab = str_contains($action, 'person') ? 'people' : 'seminars';

    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token. Please try again.');
        header('Location: dashboard.php?tab=' . $tab);
        exit;
    }

    if ($action === 'save_seminar') {
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $type     = post_str('type');
        $title    = post_str('title');
        $speaker  = post_str('speaker');
        $rawDate  = post_str('starts_at');
        $location = post_str('location');
        $abstract = post_str('abstract');
        $hidden   = isset($_POST['hidden']) ? 1 : 0;

        $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $rawDate)
            ?: DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $rawDate)
            ?: DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $rawDate);

        if ($type === '' || $title === '' || $speaker === '' || $location === '' || !$dt) {
            $formError = 'Please fill in all required seminar fields with a valid date and time.';
        } elseif (
            mb_strlen($type) > 50 ||
            mb_strlen($title) > 200 ||
            mb_strlen($speaker) > 100 ||
            mb_strlen($location) > 200
        ) {
            $formError = 'One or more fields exceed the maximum allowed length.';
        } else {
            $startsAtSql = $dt->format('Y-m-d H:i:s');
            $abstractVal = $abstract !== '' ? $abstract : null;

            if ($id && $id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE seminars
                     SET type = ?, title = ?, speaker = ?, starts_at = ?, location = ?, abstract = ?, hidden = ?
                     WHERE id = ?'
                );
                $stmt->execute([$type, $title, $speaker, $startsAtSql, $location, $abstractVal, $hidden, $id]);
                set_flash('success', 'Seminar updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO seminars (type, title, speaker, starts_at, location, abstract, hidden)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$type, $title, $speaker, $startsAtSql, $location, $abstractVal, $hidden]);
                set_flash('success', 'Seminar added.');
            }

            header('Location: dashboard.php?tab=seminars');
            exit;
        }

        // Preserve input if validation failed
        $seminarForm = [
            'id'        => $id ?: '',
            'type'      => $type,
            'title'     => $title,
            'speaker'   => $speaker,
            'starts_at' => $rawDate,
            'location'  => $location,
            'abstract'  => $abstract,
            'hidden'    => $hidden,
        ];
    } elseif ($action === 'toggle_seminar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE seminars SET hidden = CASE WHEN hidden = 0 THEN 1 ELSE 0 END WHERE id = ?'
            );
            $stmt->execute([$id]);
            set_flash('success', 'Seminar visibility updated.');
        }
        header('Location: dashboard.php?tab=seminars');
        exit;
    } elseif ($action === 'delete_seminar') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare('DELETE FROM seminars WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Seminar deleted.');
        }
        header('Location: dashboard.php?tab=seminars');
        exit;
    } elseif ($action === 'save_person') {
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name     = post_str('name');
        $location = post_str('location');
        $former   = isset($_POST['former']) ? 1 : 0;

        if ($name === '' || $location === '') {
            $formError = 'Please enter both name and location.';
        } elseif (mb_strlen($name) > 100 || mb_strlen($location) > 100) {
            $formError = 'Name and location must be 100 characters or fewer.';
        } else {
            if ($id && $id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE people SET name = ?, location = ?, former = ? WHERE id = ?'
                );
                $stmt->execute([$name, $location, $former, $id]);
                set_flash('success', 'Person updated.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO people (name, location, former) VALUES (?, ?, ?)'
                );
                $stmt->execute([$name, $location, $former]);
                set_flash('success', 'Person added.');
            }

            header('Location: dashboard.php?tab=people');
            exit;
        }

        $personForm = [
            'id'       => $id ?: '',
            'name'     => $name,
            'location' => $location,
            'former'   => $former,
        ];
    } elseif ($action === 'toggle_person') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE people SET former = CASE WHEN former = 0 THEN 1 ELSE 0 END WHERE id = ?'
            );
            $stmt->execute([$id]);
            set_flash('success', 'Person status updated.');
        }
        header('Location: dashboard.php?tab=people');
        exit;
    } elseif ($action === 'delete_person') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare('DELETE FROM people WHERE id = ?');
            $stmt->execute([$id]);
            set_flash('success', 'Person removed.');
        }
        header('Location: dashboard.php?tab=people');
        exit;
    }
}

// Load record into form when clicking "Edit"
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editId && $editId > 0) {
    if ($tab === 'seminars') {
        $stmt = $pdo->prepare('SELECT * FROM seminars WHERE id = ?');
        $stmt->execute([$editId]);
        $row = $stmt->fetch();
        if ($row) {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $row['starts_at']);
            $seminarForm = [
                'id'        => $row['id'],
                'type'      => $row['type'],
                'title'     => $row['title'],
                'speaker'   => $row['speaker'],
                'starts_at' => $dt ? $dt->format('Y-m-d\TH:i') : '',
                'location'  => $row['location'],
                'abstract'  => $row['abstract'] ?? '',
                'hidden'    => (int) $row['hidden'],
            ];
        }
    } elseif ($tab === 'people') {
        $stmt = $pdo->prepare('SELECT * FROM people WHERE id = ?');
        $stmt->execute([$editId]);
        $row = $stmt->fetch();
        if ($row) {
            $personForm = [
                'id'       => $row['id'],
                'name'     => $row['name'],
                'location' => $row['location'],
                'former'   => (int) $row['former'],
            ];
        }
    }
}

$flash = get_flash();
$seminars = $pdo->query(
    'SELECT *, (starts_at < NOW()) AS is_past FROM seminars ORDER BY starts_at DESC, id DESC'
)->fetchAll();
$people = $pdo->query(
    'SELECT * FROM people ORDER BY former ASC, name ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
            line-height: 1.5;
            padding-bottom: 3rem;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .topbar-left { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
        .brand { font-size: 1.1rem; font-weight: 700; color: #0f172a; }
        .tabs { display: flex; gap: 0.5rem; }
        .tab {
            text-decoration: none;
            padding: 0.45rem 0.9rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #475569;
            transition: background-color 0.15s, color 0.15s;
        }
        .tab:hover { background-color: #f1f5f9; color: #0f172a; }
        .tab.active { background-color: #eef2ff; color: #4338ca; font-weight: 600; }
        .topbar-right { display: flex; align-items: center; gap: 0.9rem; font-size: 0.875rem; color: #64748b; }

        .container { max-width: 1120px; margin: 1.75rem auto 0; padding: 0 1.25rem; }

        .alert {
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 1.25rem;
        }
        .alert-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
        .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }

        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.05);
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
        }
        .card-header h2 { font-size: 1.15rem; font-weight: 700; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }
        .full-width { grid-column: 1 / -1; }
        label {
            display: block;
            font-size: 0.84rem;
            font-weight: 500;
            color: #334155;
            margin-bottom: 0.35rem;
        }
        input[type="text"],
        input[type="datetime-local"],
        textarea {
            width: 100%;
            padding: 0.6rem 0.8rem;
            font-size: 0.92rem;
            font-family: inherit;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        }
        .checkbox-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.25rem;
        }
        .checkbox-row input { width: auto; accent-color: #4f46e5; }
        .checkbox-row label { margin: 0; cursor: pointer; }

        .form-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.55rem 1rem;
            font-size: 0.88rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s, border-color 0.15s;
        }
        .btn-primary { background: #4f46e5; color: #ffffff; }
        .btn-primary:hover { background: #4338ca; }
        .btn-secondary { background: #ffffff; color: #334155; border-color: #cbd5e1; }
        .btn-secondary:hover { background: #f8fafc; }
        .btn-danger { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .btn-danger:hover { background: #fee2e2; }
        .btn-sm { padding: 0.35rem 0.65rem; font-size: 0.8rem; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td {
            text-align: left;
            padding: 0.75rem 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        th {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
        }
        tr:last-child td { border-bottom: none; }

        .badge {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-green { background: #dcfce7; color: #15803d; }
        .badge-gray { background: #f1f5f9; color: #475569; }
        .badge-amber { background: #fef3c7; color: #b45309; }

        .row-actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .row-actions form { display: inline; }
        .muted { color: #64748b; font-size: 0.82rem; }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="topbar-left">
            <span class="brand">Seminars Admin</span>
            <nav class="tabs">
                <a href="dashboard.php?tab=seminars" class="tab <?= $tab === 'seminars' ? 'active' : '' ?>">
                    Seminars (<?= count($seminars) ?>)
                </a>
                <a href="dashboard.php?tab=people" class="tab <?= $tab === 'people' ? 'active' : '' ?>">
                    People (<?= count($people) ?>)
                </a>
            </nav>
        </div>

        <div class="topbar-right">
            <span>Signed in as <strong><?= e($_SESSION['username'] ?? 'admin') ?></strong></span>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <button type="submit" class="btn btn-secondary btn-sm">Sign Out</button>
            </form>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= e($flash['text']) ?>
            </div>
        <?php endif; ?>

        <?php if ($formError !== ''): ?>
            <div class="alert alert-error"><?= e($formError) ?></div>
        <?php endif; ?>

        <?php if ($tab === 'seminars'): ?>
            <section class="card">
                <div class="card-header">
                    <h2><?= $seminarForm['id'] !== '' ? 'Edit Seminar' : 'Add New Seminar' ?></h2>
                </div>

                <form method="post" action="dashboard.php?tab=seminars">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="save_seminar">
                    <input type="hidden" name="id" value="<?= e($seminarForm['id']) ?>">

                    <div class="form-grid">
                        <div>
                            <label for="type">Type *</label>
                            <input type="text" id="type" name="type" list="seminar-types" maxlength="50"
                                   value="<?= e($seminarForm['type']) ?>" required>
                            <datalist id="seminar-types">
                                <option value="Oberseminar">
                                <option value="Workshop">
                                <option value="Rhein-Main-Colloquium">
                            </datalist>
                        </div>

                        <div>
                            <label for="starts_at">Date &amp; Time *</label>
                            <input type="datetime-local" id="starts_at" name="starts_at"
                                   value="<?= e($seminarForm['starts_at']) ?>" required>
                        </div>

                        <div class="full-width">
                            <label for="title">Title *</label>
                            <input type="text" id="title" name="title" maxlength="200"
                                   value="<?= e($seminarForm['title']) ?>" required>
                        </div>

                        <div>
                            <label for="speaker">Speaker *</label>
                            <input type="text" id="speaker" name="speaker" maxlength="100"
                                   value="<?= e($seminarForm['speaker']) ?>" required>
                        </div>

                        <div>
                            <label for="location">Location *</label>
                            <input type="text" id="location" name="location" maxlength="200"
                                   value="<?= e($seminarForm['location']) ?>" required>
                        </div>

                        <div class="full-width">
                            <label for="abstract">Abstract</label>
                            <textarea id="abstract" name="abstract" rows="3"><?= e($seminarForm['abstract']) ?></textarea>
                        </div>

                        <div class="full-width checkbox-row">
                            <input type="checkbox" id="hidden" name="hidden" value="1"
                                   <?= !empty($seminarForm['hidden']) ? 'checked' : '' ?>>
                            <label for="hidden">Hide this seminar from the public page</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= $seminarForm['id'] !== '' ? 'Save Changes' : 'Add Seminar' ?>
                        </button>
                        <?php if ($seminarForm['id'] !== ''): ?>
                            <a href="dashboard.php?tab=seminars" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2>All Seminars</h2>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type &amp; Title</th>
                                <th>Speaker &amp; Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($seminars)): ?>
                                <tr><td colspan="5" class="muted">No seminars found.</td></tr>
                            <?php endif; ?>

                            <?php foreach ($seminars as $s): ?>
                                <tr>
                                    <td style="white-space: nowrap;">
                                        <?= e(date('d.m.Y H:i', strtotime($s['starts_at']))) ?>
                                    </td>
                                    <td>
                                        <div class="muted"><?= e($s['type']) ?></div>
                                        <strong><?= e($s['title']) ?></strong>
                                    </td>
                                    <td>
                                        <div><?= e($s['speaker']) ?></div>
                                        <div class="muted"><?= e($s['location']) ?></div>
                                    </td>
                                    <td>
                                        <?php if ($s['hidden']): ?>
                                            <span class="badge badge-amber">Hidden</span>
                                        <?php elseif ($s['is_past']): ?>
                                            <span class="badge badge-gray">Past</span>
                                        <?php else: ?>
                                            <span class="badge badge-green">Upcoming</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="dashboard.php?tab=seminars&edit=<?= (int) $s['id'] ?>"
                                               class="btn btn-secondary btn-sm">Edit</a>

                                            <form method="post" action="dashboard.php?tab=seminars">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="toggle_seminar">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm">
                                                    <?= $s['hidden'] ? 'Unhide' : 'Hide' ?>
                                                </button>
                                            </form>

                                            <form method="post" action="dashboard.php?tab=seminars"
                                                  onsubmit="return confirm('Delete this seminar permanently?');">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="delete_seminar">
                                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php else: ?>
            <section class="card">
                <div class="card-header">
                    <h2><?= $personForm['id'] !== '' ? 'Edit Person' : 'Add Person' ?></h2>
                </div>

                <form method="post" action="dashboard.php?tab=people">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="save_person">
                    <input type="hidden" name="id" value="<?= e($personForm['id']) ?>">

                    <div class="form-grid">
                        <div>
                            <label for="name">Name *</label>
                            <input type="text" id="name" name="name" maxlength="100"
                                   value="<?= e($personForm['name']) ?>" required>
                        </div>

                        <div>
                            <label for="person_location">Location *</label>
                            <input type="text" id="person_location" name="location" list="person-locations" maxlength="100"
                                   value="<?= e($personForm['location']) ?>" required>
                            <datalist id="person-locations">
                                <option value="Darmstadt">
                                <option value="Frankfurt">
                                <option value="Mainz">
                            </datalist>
                        </div>

                        <div class="full-width checkbox-row">
                            <input type="checkbox" id="former" name="former" value="1"
                                   <?= !empty($personForm['former']) ? 'checked' : '' ?>>
                            <label for="former">Mark as former member</label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?= $personForm['id'] !== '' ? 'Save Changes' : 'Add Person' ?>
                        </button>
                        <?php if ($personForm['id'] !== ''): ?>
                            <a href="dashboard.php?tab=people" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2>All People</h2>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($people)): ?>
                                <tr><td colspan="4" class="muted">No people found.</td></tr>
                            <?php endif; ?>

                            <?php foreach ($people as $p): ?>
                                <tr>
                                    <td><strong><?= e($p['name']) ?></strong></td>
                                    <td><?= e($p['location']) ?></td>
                                    <td>
                                        <?php if ($p['former']): ?>
                                            <span class="badge badge-gray">Former</span>
                                        <?php else: ?>
                                            <span class="badge badge-green">Current</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="row-actions">
                                            <a href="dashboard.php?tab=people&edit=<?= (int) $p['id'] ?>"
                                               class="btn btn-secondary btn-sm">Edit</a>

                                            <form method="post" action="dashboard.php?tab=people">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="toggle_person">
                                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm">
                                                    <?= $p['former'] ? 'Mark Current' : 'Mark Former' ?>
                                                </button>
                                            </form>

                                            <form method="post" action="dashboard.php?tab=people"
                                                  onsubmit="return confirm('Remove this person permanently?');">
                                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                                <input type="hidden" name="action" value="delete_person">
                                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>

</body>
</html>