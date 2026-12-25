<?php
require 'config.php';

$priorities = ['High', 'Medium', 'Low'];
$statuses = ['Open', 'In Progress', 'Resolved'];
$error = '';

// Handle form actions (add, change status, delete), then redirect so a refresh does not repeat them.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['employee_name'] ?? '');
        $dept = trim($_POST['department'] ?? '');
        $issue = trim($_POST['issue'] ?? '');
        $priority = $_POST['priority'] ?? 'Medium';

        if ($name === '' || $dept === '' || $issue === '' || !in_array($priority, $priorities, true)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO complaints (employee_name, department, issue, priority) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$name, $dept, $issue, $priority]);
            header('Location: index.php');
            exit;
        }
    } elseif ($action === 'status') {
        $status = $_POST['status'] ?? '';
        if (in_array($status, $statuses, true)) {
            $stmt = $pdo->prepare('UPDATE complaints SET status = ? WHERE id = ?');
            $stmt->execute([$status, (int) ($_POST['id'] ?? 0)]);
        }
        header('Location: index.php');
        exit;
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM complaints WHERE id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0)]);
        header('Location: index.php');
        exit;
    }
}

// Search and filter.
$q = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? '';
$sql = 'SELECT * FROM complaints WHERE (employee_name LIKE ? OR department LIKE ? OR issue LIKE ?)';
$params = ["%$q%", "%$q%", "%$q%"];
if (in_array($filter, $statuses, true)) {
    $sql .= ' AND status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Counts for the summary cards.
$counts = array_fill_keys($statuses, 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status') as $r) {
    $counts[$r['status']] = (int) $r['total'];
}

function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IT Complaint Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 900px;">
    <h1 class="h3">IT Complaint Portal</h1>
    <p class="text-muted">Employees report IT problems; the support team tracks them until they are resolved.</p>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2">
            <div class="fs-4 fw-bold"><?= array_sum($counts) ?></div><small class="text-muted">Total</small></div></div></div>
        <?php foreach ($statuses as $s): ?>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2">
            <div class="fs-4 fw-bold"><?= $counts[$s] ?></div><small class="text-muted"><?= e($s) ?></small></div></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-3"><div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="row g-2">
            <input type="hidden" name="action" value="add">
            <div class="col-md-3"><input name="employee_name" class="form-control" placeholder="Employee name" required></div>
            <div class="col-md-2"><input name="department" class="form-control" placeholder="Department" required></div>
            <div class="col-md-4"><input name="issue" class="form-control" placeholder="Describe the problem" required></div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <?php foreach ($priorities as $p): ?>
                        <option <?= $p === 'Medium' ? 'selected' : '' ?>><?= e($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-grid"><button class="btn btn-primary">Add</button></div>
        </form>
    </div></div>

    <form method="get" class="row g-2 mb-3">
        <div class="col-8"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search name, department or issue"></div>
        <div class="col-4">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $s): ?>
                    <option <?= $s === $filter ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <div class="table-responsive">
    <table class="table table-bordered bg-white align-middle">
        <thead class="table-light">
            <tr><th>#</th><th>Employee</th><th>Issue</th><th>Priority</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No complaints found.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= (int) $row['id'] ?></td>
                <td><?= e($row['employee_name']) ?><br><small class="text-muted"><?= e($row['department']) ?></small></td>
                <td><?= e($row['issue']) ?></td>
                <td><?= e($row['priority']) ?></td>
                <td>
                    <form method="post" class="m-0">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ($statuses as $s): ?>
                                <option <?= $s === $row['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </td>
                <td>
                    <form method="post" class="m-0" onsubmit="return confirm('Delete this complaint?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>
