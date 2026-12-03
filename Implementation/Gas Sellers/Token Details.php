<?php
require_once dirname(__DIR__) . '/db_connection.php';

$outletId = isset($_GET['outlet_id']) && is_string($_GET['outlet_id'])
    ? trim($_GET['outlet_id'])
    : '';
$outlets = [];
$rows = [];
$errorMessage = '';
$infoMessage = '';

$outletStmt = $conn->prepare(
    "SELECT outlet_id, outlet_name
     FROM outlet_details
     ORDER BY outlet_name, outlet_id"
);
if (!$outletStmt || !$outletStmt->execute()) {
    die("Outlet lookup failed: " . $conn->error);
}
$outletResult = $outletStmt->get_result();
while ($outlet = $outletResult->fetch_assoc()) {
    $outlets[(string) $outlet['outlet_id']] = (string) $outlet['outlet_name'];
}
$outletStmt->close();

$selectionIsValid = $outletId !== '' && array_key_exists($outletId, $outlets);
$outletName = $selectionIsValid ? $outlets[$outletId] : '';

if ($outletId !== '' && !$selectionIsValid) {
    $errorMessage = 'That outlet could not be found. Choose an outlet ID from the list.';
} elseif ($selectionIsValid) {
    $stmt = $conn->prepare(
        "SELECT id, outlet_id, outlet_name, name, phone_number, email, token, gas_type, quantity,
                payment, token_status, record_date, expiry_date, created_at, updated_at
         FROM gas_token_details
         WHERE outlet_id = ?
         ORDER BY record_date DESC, id DESC"
    );
    if (!$stmt) {
        die("Query preparation failed: " . $conn->error);
    }

    $stmt->bind_param("s", $outletId);
    if (!$stmt->execute()) {
        die("Query execution failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();

    if (!$rows) {
        $infoMessage = 'No token details are available for this outlet.';
    }
} elseif (!$outlets) {
    $infoMessage = 'No outlets are registered yet.';
}
$conn->close();

function escapeTokenValue($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Token Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="seller-theme.css">
    <style>
        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body.token-details-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            grid-template-rows: 82px minmax(0, 1fr);
            align-items: stretch;
            background: var(--gbg-bg);
            color: var(--gbg-text);
            font-family: Arial, Helvetica, sans-serif;
        }

        body.token-details-page > header {
            grid-column: 1 / -1;
            grid-row: 1;
            position: relative;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            width: 100%;
            min-height: 82px;
            padding: 16px 76px;
            background:
                radial-gradient(circle at 85% 15%, rgba(245, 169, 0, 0.28), transparent 38%),
                radial-gradient(circle at 10% 90%, rgba(11, 155, 138, 0.25), transparent 40%),
                linear-gradient(135deg, var(--gbg-navy-mid), var(--gbg-navy-deep));
            border-bottom: 5px solid var(--gbg-amber);
            box-shadow: 0 4px 14px rgba(5, 43, 88, 0.16);
            color: var(--gbg-white);
            font-size: 1.2rem;
            font-weight: 700;
            text-align: center;
        }

        .toggle-btn {
            position: absolute;
            top: 50%;
            left: 18px;
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            transform: translateY(-50%);
            border: 1px solid rgba(255, 255, 255, 0.38);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            color: var(--gbg-white);
            cursor: pointer;
            font-size: 1rem;
        }

        .toggle-btn:hover,
        .toggle-btn:focus-visible {
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
        }

        body.token-details-page > aside {
            grid-column: 1;
            grid-row: 2;
            box-sizing: border-box;
            width: 240px;
            min-height: calc(100vh - 82px);
            padding: 28px 18px;
            background: linear-gradient(180deg, var(--gbg-navy-deep), var(--gbg-navy));
            color: var(--gbg-white);
            transition: transform 0.25s ease;
        }

        .seller-avatar {
            display: grid;
            width: 76px;
            height: 76px;
            margin: 4px auto 28px;
            place-items: center;
            border: 3px solid var(--gbg-amber);
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            color: var(--gbg-white);
            font-size: 1.8rem;
        }

        body.token-details-page aside ul {
            display: grid;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        body.token-details-page aside li a {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 0;
            padding: 12px;
            border-radius: 9px;
            color: var(--gbg-white);
            font-size: 0.95rem;
            text-decoration: none;
        }

        body.token-details-page aside li a i {
            width: 20px;
            margin: 0;
            text-align: center;
        }

        body.token-details-page aside li a:hover,
        body.token-details-page aside li a[aria-current="page"] {
            background: rgba(255, 255, 255, 0.13);
            color: var(--gbg-amber);
        }

        #main-content {
            grid-column: 2;
            grid-row: 2;
            min-width: 0;
            padding: clamp(20px, 3vw, 40px);
        }

        .page-heading {
            max-width: 1200px;
            margin: 0 auto 20px;
        }

        .page-heading h1 {
            margin: 0 0 6px;
            color: var(--gbg-navy);
            font-size: clamp(1.35rem, 2vw, 1.7rem);
        }

        .page-heading p {
            margin: 0;
            color: var(--gbg-muted);
            line-height: 1.5;
        }

        .filter-form {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 22px;
        }

        .filter-form form {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) auto;
            align-items: end;
            gap: 16px;
        }

        .filter-field {
            display: grid;
            gap: 7px;
            min-width: 0;
        }

        .filter-field label {
            color: var(--gbg-navy);
            font-size: 0.9rem;
            font-weight: 700;
        }

        .filter-field input,
        .filter-field select {
            width: 100%;
            min-height: 44px;
            margin: 0;
            padding: 10px 12px;
        }

        .filter-field input[readonly] {
            background: #f2f6fb;
            color: var(--gbg-navy);
        }

        .filter-form button {
            min-height: 44px;
            white-space: nowrap;
        }

        .notice,
        .empty-state {
            max-width: 1200px;
            margin: 22px auto 0;
            padding: 16px 18px;
            border: 1px solid var(--gbg-border);
            border-radius: 12px;
            background: var(--gbg-white);
            box-shadow: 0 6px 18px rgba(5, 43, 88, 0.08);
            line-height: 1.5;
        }

        .notice {
            border-left: 5px solid #b54742;
            color: #842e2a;
        }

        .empty-state {
            border-left: 5px solid var(--gbg-teal);
            color: var(--gbg-text);
        }

        .table-container {
            max-width: 1200px;
            max-height: min(65vh, 680px);
            margin: 22px auto 0;
            overflow: auto;
            border: 1px solid var(--gbg-border);
            border-radius: 12px;
            background: var(--gbg-white);
            box-shadow: 0 8px 22px rgba(5, 43, 88, 0.1);
        }

        .table-container table {
            width: 100%;
            min-width: 1300px;
            border-collapse: collapse;
            background: var(--gbg-white);
            text-align: left;
        }

        .table-container th,
        .table-container td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--gbg-border);
            white-space: nowrap;
        }

        .table-container th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--gbg-navy);
            color: var(--gbg-white);
            font-size: 0.85rem;
        }

        .table-container tbody tr:nth-child(even) {
            background: #f5f8fc;
        }

        .table-container tbody tr:hover {
            background: #edf5f5;
        }

        body.token-details-page.sidebar-hidden {
            grid-template-columns: 0 minmax(0, 1fr);
        }

        body.token-details-page.sidebar-hidden > aside {
            transform: translateX(-100%);
            overflow: hidden;
        }

        @media (max-width: 920px) {
            .filter-form form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-form button {
                justify-self: start;
            }
        }

        @media (max-width: 700px) {
            body.token-details-page {
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: 72px minmax(0, 1fr);
            }

            body.token-details-page > header {
                min-height: 72px;
                padding: 12px 64px;
                font-size: 1rem;
            }

            body.token-details-page > aside {
                position: fixed;
                z-index: 15;
                top: 72px;
                bottom: 0;
                left: 0;
                width: min(260px, 82vw);
                min-height: 0;
                overflow-y: auto;
            }

            #main-content {
                grid-column: 1;
                grid-row: 2;
                padding: 22px 16px;
            }

            body.token-details-page.sidebar-hidden {
                grid-template-columns: minmax(0, 1fr);
            }

        }

        @media (max-width: 520px) {
            .filter-form {
                padding: 18px;
            }

            .filter-form form {
                grid-template-columns: minmax(0, 1fr);
            }

            .filter-form button {
                width: 100%;
            }
        }
    </style>
</head>
<body class="seller-form-page token-details-page">
    <header>
        <button class="toggle-btn" type="button" aria-label="Toggle navigation" aria-expanded="true" onclick="toggleSidebar()">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
        <span>Token Details</span>
    </header>

    <aside id="aside" aria-label="Seller navigation">
        <div class="seller-avatar" aria-hidden="true"><i class="fas fa-store"></i></div>
        <ul>
            <li><a href="manage.php"><i class="fas fa-home" aria-hidden="true"></i> Home</a></li>
            <li><a href="profile.php"><i class="fas fa-user" aria-hidden="true"></i> Profile Management</a></li>
            <li><a href="requested details.php"><i class="fas fa-envelope" aria-hidden="true"></i> Request Management</a></li>
            <li><a href="Token Details.php" aria-current="page"><i class="fas fa-coins" aria-hidden="true"></i> Token Management</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout</a></li>
        </ul>
    </aside>

    <main id="main-content">
        <div class="page-heading">
            <h1>Token management</h1>
            <p>Select an outlet ID to view its name and all available token details.</p>
        </div>

        <section class="filter-form" aria-label="Filter token records">
            <form method="GET">
                <div class="filter-field">
                    <label for="outlet_id">Outlet ID</label>
                    <select id="outlet_id" name="outlet_id" required onchange="this.form.submit()">
                        <option value="">Select an outlet ID</option>
                        <?php foreach (array_keys($outlets) as $id): ?>
                            <option value="<?= escapeTokenValue($id) ?>" <?= (string) $id === $outletId ? 'selected' : '' ?>>
                                <?= escapeTokenValue($id) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="outlet_name">Outlet name</label>
                    <input type="text" id="outlet_name" value="<?= escapeTokenValue($outletName) ?>" placeholder="Select an outlet ID" readonly>
                </div>
                <button type="submit"><i class="fas fa-filter" aria-hidden="true"></i> View Tokens</button>
            </form>
        </section>

        <?php if ($errorMessage !== ''): ?>
            <div class="notice" role="alert"><?= escapeTokenValue($errorMessage) ?></div>
        <?php elseif ($infoMessage !== ''): ?>
            <div class="empty-state" role="status"><?= escapeTokenValue($infoMessage) ?></div>
        <?php elseif (!$selectionIsValid): ?>
            <div class="empty-state" role="status">Choose an outlet ID to view its token details.</div>
        <?php endif; ?>

        <?php if ($rows): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Token ID</th>
                            <th>Outlet ID</th>
                            <th>Outlet Name</th>
                            <th>Requester's Name</th>
                            <th>Requester's Phone Number</th>
                            <th>Requester's Email</th>
                            <th>Token</th>
                            <th>Type of Gas</th>
                            <th>Quantity</th>
                            <th>Payment</th>
                            <th>Token Status</th>
                            <th>Requested Date</th>
                            <th>Request Expiry Date</th>
                            <th>Create Date</th>
                            <th>Update Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= escapeTokenValue($row['id'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['outlet_id'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['outlet_name'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['name'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['phone_number'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['email'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['token'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['gas_type'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['quantity'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['payment'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['token_status'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['record_date'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['expiry_date'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['created_at'] ?? '') ?></td>
                                <td><?= escapeTokenValue($row['updated_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <script>
        function toggleSidebar() {
            const isHidden = document.body.classList.toggle('sidebar-hidden');
            document.querySelector('.toggle-btn').setAttribute('aria-expanded', String(!isHidden));
        }
    </script>
</body>
</html>
