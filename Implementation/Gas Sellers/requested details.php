<?php
require_once dirname(__DIR__) . '/db_connection.php';

function escape_requested_output($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$selected_outlet_id = isset($_GET['outlet_id']) && is_string($_GET['outlet_id'])
    ? trim($_GET['outlet_id'])
    : '';
$outlets = [];
$rows = [];
$outlet_stmt = $conn->prepare(
    "SELECT outlet_id, outlet_name
     FROM outlet_details
     ORDER BY outlet_name, outlet_id"
);
if (!$outlet_stmt || !$outlet_stmt->execute()) {
    die("Failed to load outlets: " . htmlspecialchars($conn->error));
}
$outlet_result = $outlet_stmt->get_result();
while ($outlet = $outlet_result->fetch_assoc()) {
    $outlets[(string) $outlet['outlet_id']] = (string) $outlet['outlet_name'];
}
$outlet_stmt->close();

$selected_outlet_name = $outlets[$selected_outlet_id] ?? '';
$selection_is_valid = $selected_outlet_id !== '' && array_key_exists($selected_outlet_id, $outlets);

if ($selection_is_valid) {
    $stmt = $conn->prepare(
        "SELECT id, Username, Name, P_number, Email, Gas_Type, Outlet_name, Outlet_id, Quantity, Gas_Req_day, created_at
         FROM gas_request
         WHERE Outlet_id = ?
         ORDER BY Gas_Req_day DESC, id DESC"
    );
    if (!$stmt) {
        die("Failed to prepare request lookup: " . htmlspecialchars($conn->error));
    }
    $stmt->bind_param("s", $selected_outlet_id);
    if (!$stmt->execute()) {
        die("Failed to load gas requests: " . htmlspecialchars($stmt->error));
    }
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requested Details</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../gasbygas-theme.css">
    <link rel="stylesheet" href="seller-theme.css">
    <style>
        html, body {
            min-height: 100%;
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
        }
        body {
            background: var(--gbg-bg);
            color: var(--gbg-text);
        }
        aside {
            box-sizing: border-box;
            width: 240px;
            min-height: 100vh;
            padding: 28px 18px;
            background: var(--gbg-navy-deep);
            color: var(--gbg-white);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 20;
            transition: transform 0.3s ease;
        }
        aside ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        aside li {
            margin: 8px 0;
        }
        aside a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 8px;
            color: var(--gbg-white);
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s, color 0.2s;
        }
        aside a:hover {
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
        }
        aside a i {
            width: 18px;
            text-align: center;
        }
        aside.hidden {
            transform: translateX(-100%);
        }
        #main-content {
            margin-left: 240px;
            padding: 24px clamp(18px, 4vw, 48px);
            transition: margin-left 0.3s ease;
        }
        #main-content.sidebar-hidden {
            margin-left: 0;
        }
        header {
            display: flex;
            align-items: center;
            gap: 16px;
            min-height: 64px;
            padding: 12px 20px;
            border-radius: 12px;
            color: var(--gbg-white);
            font-size: 1.25rem;
            font-weight: 700;
            box-shadow: 0 6px 16px rgba(5, 43, 88, 0.16);
        }
        .toggle-btn {
            flex: 0 0 auto;
            padding: 10px 12px;
            border: 0;
            border-radius: 8px;
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
        }
        .toggle-btn:hover {
            background: var(--gbg-white);
            color: var(--gbg-navy);
        }
        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 20px 0;
        }
        nav a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 8px;
            border-bottom: 3px solid var(--gbg-amber);
            background: var(--gbg-white);
            color: var(--gbg-navy);
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(5, 43, 88, 0.08);
            transition: background-color 0.2s, color 0.2s;
        }
        nav a:hover {
            background: var(--gbg-navy);
            color: var(--gbg-white);
        }
        .filter-form {
            padding: 20px;
            border-top: 5px solid var(--gbg-amber);
            border-radius: 12px;
            background: var(--gbg-white);
            box-shadow: 0 8px 20px rgba(5, 43, 88, 0.1);
        }
        .filter-form form {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) auto;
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
            font-weight: 700;
        }
        .filter-form input,
        .filter-form select {
            width: 100%;
            min-height: 44px;
            margin: 0;
            box-sizing: border-box;
        }
        .filter-form button {
            min-height: 44px;
            white-space: nowrap;
            box-sizing: border-box;
        }
        .table-container {
            margin-top: 20px;
            padding: 12px;
            border-radius: 12px;
            background: var(--gbg-white);
            box-shadow: 0 8px 20px rgba(5, 43, 88, 0.1);
            overflow-x: auto;
        }
        .no-records {
            margin-top: 20px;
            padding: 16px 18px;
            border-left: 5px solid var(--gbg-teal);
            border-radius: 8px;
            background: var(--gbg-white);
            color: var(--gbg-navy);
            font-weight: 600;
            box-shadow: 0 6px 16px rgba(5, 43, 88, 0.08);
        }
        @media (max-width: 720px) {
            aside {
                width: min(280px, 82vw);
            }
            #main-content {
                margin-left: 0;
                padding: 16px;
            }
            header {
                align-items: flex-start;
                font-size: 1.05rem;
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
<body class="seller-form-page">
    <aside id="aside">
        <ul>
            <li><a href="manage.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile Management</a></li>
            <li><a href="requested details.php"><i class="fas fa-envelope"></i> Request Management</a></li>
            <li><a href="Token details.php"><i class="fas fa-coins"></i> Token Management</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <div id="main-content">
        <header>
            <button type="button" class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
            <span>Welcome to Requested Details Page</span>
        </header>

        <nav>
            <a href="sendmail.php"><i class="fas fa-envelope"></i> Email</a>
            <a href="give token.php"><i class="fas fa-coins"></i> Tokens</a>
        </nav>

        <div class="filter-form">
            <form method="GET" action="">
                <div class="filter-field">
                    <label for="outlet_id">Outlet name</label>
                    <select id="outlet_id" name="outlet_id" required onchange="this.form.submit()">
                        <option value="">Select an outlet</option>
                        <?php foreach ($outlets as $id => $name): ?>
                            <option value="<?= escape_requested_output($id) ?>" <?= (string) $id === $selected_outlet_id ? 'selected' : '' ?>>
                                <?= escape_requested_output($name) ?> (<?= escape_requested_output($id) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="selected_outlet_id">Outlet ID</label>
                    <input type="text" id="selected_outlet_id" value="<?= escape_requested_output($selection_is_valid ? $selected_outlet_id : '') ?>" placeholder="Selected outlet ID" readonly>
                </div>
                <button type="submit"><i class="fas fa-filter"></i> View Requests</button>
            </form>
        </div>

        <?php if (count($outlets) === 0): ?>
            <div class="no-records" role="status">No outlets are registered yet.</div>
        <?php elseif ($selected_outlet_id !== '' && !$selection_is_valid): ?>
            <div class="no-records" role="alert">That outlet could not be found. Please choose an outlet from the list.</div>
        <?php elseif (!$selection_is_valid): ?>
            <div class="no-records" role="status">Choose an outlet name to view all of its gas requests.</div>
        <?php elseif (count($rows) === 0): ?>
            <div class="no-records" role="status">No gas requests are available for <?= escape_requested_output($selected_outlet_name) ?> (<?= escape_requested_output($selected_outlet_id) ?>).</div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Username</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone Number</th>
                            <th>Outlet Name</th>
                            <th>Outlet ID</th>
                            <th>Type of Gas</th>
                            <th>Quantity</th>
                            <th>Requested Date</th>
                            <th>Submitted At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?= escape_requested_output($row['id'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Username'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Name'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Email'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['P_number'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Outlet_name'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Outlet_id'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Gas_Type'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Quantity'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['Gas_Req_day'] ?? '') ?></td>
                                <td><?= escape_requested_output($row['created_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('aside');
            const mainContent = document.getElementById('main-content');
            if (sidebar) sidebar.classList.toggle('hidden');
            if (mainContent) mainContent.classList.toggle('sidebar-hidden');
        }
    </script>
</body>
</html>