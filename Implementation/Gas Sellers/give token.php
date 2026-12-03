<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: loginmanager.php");
    exit;
}

require_once dirname(__DIR__) . '/db_connection.php';

$outlets = [];
$outletStmt = $conn->prepare(
    "SELECT outlet_id, outlet_name
     FROM outlet_details
     ORDER BY outlet_name, outlet_id"
);
if (!$outletStmt || !$outletStmt->execute()) {
    die("Failed to load outlets: " . htmlspecialchars($conn->error));
}
$outletResult = $outletStmt->get_result();
while ($outlet = $outletResult->fetch_assoc()) {
    $outlets[(string)$outlet['outlet_id']] = (string)$outlet['outlet_name'];
}
$outletStmt->close();

if (isset($_GET['customers_for_outlet'])) {
    header("Content-Type: application/json; charset=utf-8");
    $requestedOutletId = is_string($_GET['customers_for_outlet'])
        ? trim($_GET['customers_for_outlet'])
        : '';

    if (!ctype_digit($requestedOutletId) || !array_key_exists($requestedOutletId, $outlets)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid outlet.']);
        $conn->close();
        exit;
    }

    $customerStmt = $conn->prepare(
        "SELECT id, Name, P_number, Email, Gas_Type, Quantity
         FROM gas_request
         WHERE Outlet_id = ?
         ORDER BY Gas_Req_day DESC, id DESC"
    );
    if (!$customerStmt) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to load customers.']);
        $conn->close();
        exit;
    }
    $customerStmt->bind_param("s", $requestedOutletId);
    if (!$customerStmt->execute()) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to load customers.']);
        $customerStmt->close();
        $conn->close();
        exit;
    }

    $customerResult = $customerStmt->get_result();
    $customers = [];
    while ($customer = $customerResult->fetch_assoc()) {
        $customers[] = [
            'id' => (int)$customer['id'],
            'name' => (string)$customer['Name'],
            'phone_number' => (string)$customer['P_number'],
            'email' => (string)$customer['Email'],
            'gas_type' => (string)$customer['Gas_Type'],
            'quantity' => (string)$customer['Quantity'],
        ];
    }
    $customerStmt->close();
    echo json_encode($customers);
    $conn->close();
    exit;
}

function sanitize_input($data) {
    return trim((string)$data);
}

function validate_token_payload(array $data, bool $require_payment_numeric, bool $require_identifiers = true) {
    if ($require_identifiers && (!ctype_digit($data['id']) || (int)$data['id'] <= 0)) {
        return "Error: Token ID must be a positive whole number.";
    }
    if (!ctype_digit($data['outlet_id']) || (int)$data['outlet_id'] <= 0) {
        return "Error: Choose a valid numeric Outlet ID.";
    }
    if ($data['outlet_name'] === '') {
        return "Error: Outlet Name is required.";
    }
    if ($data['name'] === '') {
        return "Error: Requester Name is required.";
    }
    if (!preg_match('/^\d{10}$/', $data['phone_number'])) {
        return "Error: Phone number must be exactly 10 digits.";
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        return "Error: Invalid email format.";
    }
    if ($require_identifiers && $data['token'] === '') {
        return "Error: Token is required.";
    }
    if (!in_array($data['gas_type'], ["2.3KG", "5.0KG", "12.5KG", "37.5KG"], true)) {
        return "Error: Invalid gas type.";
    }
    if (!ctype_digit($data['quantity']) || (int)$data['quantity'] <= 0) {
        return "Error: Quantity must be a positive whole number.";
    }
    if (!in_array($data['token_status'], ["Active", "Deactive"], true)) {
        return "Error: Invalid token status.";
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['record_date'])) {
        return "Error: Invalid date format for Requested Date.";
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['expiry_date'])) {
        return "Error: Invalid date format for Expiry Date.";
    }

    if ($require_payment_numeric) {
        $numeric_payment = preg_replace('/^Rs\.\s*/i', '', $data['payment']);
        if (!is_numeric($numeric_payment) || (float)$numeric_payment <= 0) {
            return "Error: Payment must be a positive number.";
        }
    }

    return true;
}

function generate_token_code(): string
{
    return 'GBG-' . strtoupper(bin2hex(random_bytes(8)));
}

$feedback_message = "";
$feedback_type = "";

if (isset($_GET['update_success'])) {
    $feedback_message = "Token record saved/updated successfully.";
    $feedback_type = "success";
} elseif (isset($_GET['Delete_success'])) {
    $feedback_message = "Token record deleted successfully.";
    $feedback_type = "success";
}

// Handle Save or Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && (isset($_POST['save']) || isset($_POST['update']))) {
    $form_data = [
        'id'           => sanitize_input($_POST['id'] ?? ''),
        'outlet_id'    => sanitize_input($_POST['outlet_id'] ?? ''),
        'outlet_name'  => sanitize_input($_POST['outlet_name'] ?? ''),
        'name'         => sanitize_input($_POST['name'] ?? ''),
        'phone_number' => sanitize_input($_POST['phone_number'] ?? ''),
        'email'        => sanitize_input($_POST['email'] ?? ''),
        'token'        => sanitize_input($_POST['token'] ?? ''),
        'gas_type'     => sanitize_input($_POST['gas_type'] ?? ''),
        'quantity'     => sanitize_input($_POST['quantity'] ?? ($_POST['quentity'] ?? '')),
        'payment_raw'  => sanitize_input($_POST['payment'] ?? ($_POST['Payment'] ?? '')),
        'token_status' => sanitize_input($_POST['token_status'] ?? ''),
        'record_date'  => sanitize_input($_POST['record_date'] ?? ''),
        'expiry_date'  => sanitize_input($_POST['expiry_date'] ?? ''),
    ];
    $form_data['payment'] = $form_data['payment_raw'];

    if (!array_key_exists($form_data['outlet_id'], $outlets)) {
        $valid = "Error: Choose a valid Outlet ID.";
    } else {
        $form_data['outlet_name'] = $outlets[$form_data['outlet_id']];
        $valid = validate_token_payload($form_data, true, !isset($_POST['save']));
    }
    if ($valid !== true) {
        $feedback_message = $valid;
        $feedback_type = "error";
    } else {
        $numeric_payment = (float)preg_replace('/^Rs\.\s*/i', '', $form_data['payment_raw']);
        $formatted_payment = "Rs. " . number_format($numeric_payment, 2, '.', '');
        $qty_int = (int)$form_data['quantity'];

        if (isset($_POST['save'])) {
            $stmt = $conn->prepare(
                "INSERT INTO gas_token_details
                (outlet_id, outlet_name, name, phone_number, email, gas_type, quantity,
                 payment, token, record_date, expiry_date, token_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmt) {
                $feedback_message = "Error preparing token record: " . htmlspecialchars($conn->error);
                $feedback_type = "error";
            } else {
                $saved = false;
                $insertError = '';
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    $form_data['token'] = generate_token_code();
                    $stmt->bind_param(
                        "ssssssisssss",
                        $form_data['outlet_id'],
                        $form_data['outlet_name'],
                        $form_data['name'],
                        $form_data['phone_number'],
                        $form_data['email'],
                        $form_data['gas_type'],
                        $qty_int,
                        $formatted_payment,
                        $form_data['token'],
                        $form_data['record_date'],
                        $form_data['expiry_date'],
                        $form_data['token_status']
                    );

                    try {
                        $executed = $stmt->execute();
                    } catch (mysqli_sql_exception $exception) {
                        if ((int)$exception->getCode() === 1062) {
                            continue;
                        }
                        $insertError = $exception->getMessage();
                        break;
                    }

                    if ($executed) {
                        $saved = true;
                        break;
                    }
                    if ($stmt->errno !== 1062) {
                        $insertError = $stmt->error;
                        break;
                    }
                }

                if ($saved) {
                    $_SESSION['generated_token_record'] = [
                        'id' => (string)$conn->insert_id,
                        'token' => $form_data['token'],
                    ];
                    $stmt->close();
                    $conn->close();
                    header("Location: give token.php?update_success=1");
                    exit();
                }

                if ($insertError !== '') {
                    $feedback_message = "Error saving record: " . htmlspecialchars($insertError);
                } else {
                    $feedback_message = "Unable to generate a unique token. Please try again.";
                }
                $feedback_type = "error";
                $stmt->close();
            }
        } elseif (isset($_POST['update'])) {
            $id_int = (int)$form_data['id'];
            $stmt = $conn->prepare(
                "UPDATE gas_token_details
                 SET outlet_id = ?, outlet_name = ?, name = ?, phone_number = ?, email = ?,
                     gas_type = ?, quantity = ?, payment = ?, token = ?, token_status = ?,
                     record_date = ?, expiry_date = ?
                 WHERE id = ?"
            );
            $stmt->bind_param(
                "ssssssisssssi",
                $form_data['outlet_id'],
                $form_data['outlet_name'],
                $form_data['name'],
                $form_data['phone_number'],
                $form_data['email'],
                $form_data['gas_type'],
                $qty_int,
                $formatted_payment,
                $form_data['token'],
                $form_data['token_status'],
                $form_data['record_date'],
                $form_data['expiry_date'],
                $id_int
            );

            $updateErrorCode = 0;
            $updateError = '';
            try {
                if ($stmt->execute()) {
                    $stmt->close();
                    $conn->close();
                    header("Location: give token.php?update_success=1");
                    exit();
                }
                $updateErrorCode = $stmt->errno;
                $updateError = $stmt->error;
            } catch (mysqli_sql_exception $exception) {
                $updateErrorCode = (int)$exception->getCode();
                $updateError = $exception->getMessage();
            }

            if ($updateErrorCode === 1062) {
                $feedback_message = "Error updating record: Token must be unique.";
            } else {
                $feedback_message = "Error updating record: " . htmlspecialchars($updateError);
            }
            $feedback_type = "error";
            $stmt->close();
        }
    }
}

// Handle Delete button click
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete'])) {
    $id = sanitize_input($_POST['id'] ?? '');

    if ($id === '' || !ctype_digit($id) || (int)$id <= 0) {
        $feedback_message = "Error: Enter a valid numeric Token ID to delete.";
        $feedback_type = "error";
    } else {
        $id_int = (int)$id;
        $checkStmt = $conn->prepare("SELECT id FROM gas_token_details WHERE id = ?");
        $checkStmt->bind_param("i", $id_int);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows === 0) {
            $feedback_message = "Error: No matching record found for Token ID " . htmlspecialchars($id) . ".";
            $feedback_type = "error";
            $checkStmt->close();
        } else {
            $checkStmt->close();
            $deleteStmt = $conn->prepare("DELETE FROM gas_token_details WHERE id = ?");
            $deleteStmt->bind_param("i", $id_int);

            if ($deleteStmt->execute()) {
                $deleteStmt->close();
                $conn->close();
                header("Location: give token.php?Delete_success=1");
                exit();
            } else {
                $feedback_message = "Error deleting record: " . htmlspecialchars($deleteStmt->error);
                $feedback_type = "error";
                $deleteStmt->close();
            }
        }
    }
}

$generatedTokenRecord = $_SESSION['generated_token_record'] ?? [];
unset($_SESSION['generated_token_record']);
if (!is_array($generatedTokenRecord)) {
    $generatedTokenRecord = [];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issuance of Tokens</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="seller-theme.css">
    <style>
        html, body {
            min-height: 100%;
            margin: 0;
            padding: 0;
            font-family: "Times New Roman", serif;
        }
        body {
            background-image: url('https://media.licdn.com/dms/image/v2/D5612AQHUgMx0-td3mQ/article-cover_image-shrink_720_1280/article-cover_image-shrink_720_1280/0/1712300078667?e=2147483647&v=beta&t=kEJoPg4J26Obn7AA9LaBhHGNdqTgq0y0KiRJGr3v_9w');
            background-size: cover;
            background-attachment: fixed;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .success-message {
            color: #155724;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 14px;
            border-radius: 5px;
            margin-bottom: 14px;
        }
        .error-message {
            color: #b00020;
            font-size: 13px;
            font-weight: bold;
            margin-top: 5px;
            display: block;
        }
        .banner-error {
            color: #721c24;
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            font-size: 16px;
            font-weight: bold;
            padding: 10px 14px;
            border-radius: 5px;
            margin-bottom: 14px;
        }
        header {
            background-color: #4665e2;
            color: white;
            width: 100%;
            padding: 24px 16px;
            background-image: url('https://media.istockphoto.com/id/1368776209/vector/petroleum-oil-refinery-complex-panorama-business-concept-finance-economy-polygonal.jpg?s=612x612&w=0&k=20&c=Ug005I9SoWDJRV30iF3LbI1zI1L5BUVgICoACrO6MUo=');
            background-size: cover;
            text-align: center;
            font-size: 1.5em;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            position: relative;
            z-index: 1000;
            box-sizing: border-box;
        }
        .toggle-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background-color: #fff;
            color: #4665e2;
            border: 2px solid rgba(19, 255, 0, 0.35);
            padding: 10px 12px;
            cursor: pointer;
            font-size: 14px;
            border-radius: 5px;
        }
        aside {
            background-image: url('https://media.istockphoto.com/id/1368776209/vector/petroleum-oil-refinery-complex-panorama-business-concept-finance-economy-polygonal.jpg?s=612x612&w=0&k=20&c=Ug005I9SoWDJRV30iF3LbI1zI1L5BUVgICoACrO6MUo=');
            width: 220px;
            color: #fff;
            padding: 30px 20px;
            min-height: calc(100vh - 80px);
            background-size: cover;
            position: fixed;
            top: 80px;
            left: 0;
            z-index: 10;
            transition: transform 0.3s ease;
            box-sizing: border-box;
        }
        aside.hidden {
            transform: translateX(-100%);
        }
        aside img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            margin: 0 auto 20px;
            display: block;
            border: 2px solid rgba(17, 246, 33, 0.8);
            box-shadow: 0 6px 16px rgba(0, 255, 38, 0.5);
        }
        aside ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        aside ul li {
            margin: 22px 0;
        }
        aside ul li a {
            color: #fff;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 5px;
        }
        aside ul li a i {
            margin-right: 14px;
        }
        aside ul li a:hover {
            background-color: rgba(131, 237, 242, 0.22);
        }
        #main-content {
            margin-left: 220px;
            padding: 24px;
            width: calc(100% - 220px);
            display: flex;
            justify-content: center;
            transition: margin-left 0.3s ease, width 0.3s ease;
            box-sizing: border-box;
        }
        #main-content.sidebar-hidden {
            margin-left: 0;
            width: 100%;
        }
        .registration-container {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            padding: 24px;
            width: 100%;
            max-width: 440px;
            box-sizing: border-box;
        }
        .registration-container h2 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #4665e2;
            text-align: center;
        }
        .input-container {
            display: flex;
            flex-direction: column;
            position: relative;
            margin-bottom: 14px;
        }
        .input-container label {
            font-size: 15px;
            font-weight: bold;
            color: #333;
            margin-bottom: 4px;
        }
        .input-container input,
        .input-container select {
            padding: 10px 36px 10px 10px;
            font-size: 14px;
            font-family: "Times New Roman", serif;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
            box-sizing: border-box;
        }
        .input-container i.field-icon {
            position: absolute;
            right: 12px;
            top: 34px;
            font-size: 15px;
            color: #333;
            pointer-events: none;
        }
        #phone_number.invalid,
        #outlet_id.invalid,
        #email.invalid {
            border: 2px solid #d90429;
        }
        #phone_number.valid,
        #outlet_id.valid,
        #email.valid {
            border: 2px solid #2b9348;
        }
        .buttons {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
        }
        button {
            padding: 10px 18px;
            font-size: 15px;
            border: none;
            cursor: pointer;
            border-radius: 5px;
            color: #fff;
            flex: 1;
        }
        .save-button {
            background-color: #3930da;
        }
        .update-button {
            background-color: #c800d6;
        }
        .delete-button {
            background-color: #d62839;
        }
        .clear-button {
            background-color: #667085;
        }
    </style>
</head>
<body class="seller-form-page">
    <header>
        <button type="button" class="toggle-btn" onclick="toggleSidebar()" aria-label="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <span>Welcome to Issuance of Tokens Page</span>
    </header>

    <aside id="aside">
        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQVovyqEqNX_c5Bm4fEalIlBF-Yj034GuqtTKNem_fnRzJVdpPLVa_kEUjXbvOq8xPacnM&usqp=CAU" alt="Profile Picture">
        <ul>
            <li><a href="manage.php"><i class="fas fa-home"></i> Home</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile Management</a></li>
            <li><a href="requested details.php"><i class="fas fa-envelope"></i> Request Management</a></li>
            <li><a href="Token Details.php"><i class="fas fa-coins"></i> Token Management</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </aside>

    <div id="main-content">
        <div class="registration-container">
            <h2>Issuance of Token</h2>

            <?php if ($feedback_message !== ""): ?>
                <div class="<?= $feedback_type === 'success' ? 'success-message' : 'banner-error' ?>">
                    <?= htmlspecialchars($feedback_message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="give token.php" id="tokenForm">
                <div class="input-container">
                    <label for="id">Token ID</label>
                    <input type="text" id="id" name="id"
                        value="<?= htmlspecialchars((string)($generatedTokenRecord['id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Generated automatically on save">
                    <i class="fas fa-id-card field-icon"></i>
                    <small>Automatically generated for new tokens; enter an ID to update or delete a record.</small>
                </div>

                <div class="input-container">
                    <label for="outlet_id">Outlet ID</label>
                    <select id="outlet_id" name="outlet_id" required>
                        <option value="">-- Select Outlet ID --</option>
                        <?php foreach ($outlets as $outletId => $outletName): ?>
                            <option value="<?= htmlspecialchars((string)$outletId, ENT_QUOTES, 'UTF-8') ?>"
                                data-outlet-name="<?= htmlspecialchars($outletName, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string)$outletId, ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($outletName, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-id-card field-icon"></i>
                    <span class="error-message" id="outlet_id_error"></span>
                </div>

                <div class="input-container">
                    <label for="outlet_name">Outlet Name</label>
                    <input type="text" id="outlet_name" name="outlet_name" placeholder="Select an outlet ID" readonly required>
                    <i class="fas fa-store field-icon"></i>
                </div>

                <div class="input-container">
                    <label for="customer_select">Choose Customer</label>
                    <select id="customer_select" disabled>
                        <option value="">Select an outlet first</option>
                    </select>
                    <i class="fas fa-users field-icon"></i>
                    <span class="error-message" id="customer_error" aria-live="polite"></span>
                </div>

                <div class="input-container">
                    <label for="name">Customer Name</label>
                    <input type="text" id="name" name="name" placeholder="Enter Requester's Name" required>
                    <i class="fas fa-user field-icon"></i>
                </div>

                <div class="input-container">
                    <label for="phone_number">Phone Number</label>
                    <input type="text" id="phone_number" name="phone_number" placeholder="10-digit Phone Number" required pattern="^\d{10}$">
                    <i class="fas fa-phone field-icon"></i>
                    <span class="error-message" id="phone_error"></span>
                </div>

                <div class="input-container">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="name@gmail.com" required>
                    <i class="fas fa-envelope field-icon"></i>
                    <span class="error-message" id="email_error"></span>
                </div>

                <div class="input-container">
                    <label for="token">Token Code</label>
                    <input type="text" id="token" name="token"
                        value="<?= htmlspecialchars((string)($generatedTokenRecord['token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Generated automatically on save">
                    <i class="fas fa-coins field-icon"></i>
                    <small>New token codes are generated automatically; enter the current code when updating.</small>
                </div>

                <div class="input-container">
                    <label for="gas_type">Type of Gas</label>
                    <select id="gas_type" name="gas_type" required>
                        <option value="">-- Select Gas Type --</option>
                        <option value="2.3KG">2.3KG</option>
                        <option value="5.0KG">5.0KG</option>
                        <option value="12.5KG">12.5KG</option>
                        <option value="37.5KG">37.5KG</option>
                    </select>
                    <i class="fa-solid fa-gas-pump field-icon"></i>
                </div>

                <div class="input-container">
                    <label for="quantity">Gas Quantity</label>
                    <input type="text" id="quantity" name="quantity" placeholder="Enter Requested Gas Quantity" required>
                    <i class="fas fa-boxes field-icon"></i>
                </div>

                <div class="input-container">
                    <label for="payment">Payment</label>
                    <input type="text" id="payment" name="payment" placeholder="Enter Amount (e.g., 2500)" required>
                    <i class="fas fa-money-bill field-icon"></i>
                </div>

                <div class="input-container">
                    <label for="token_status">Token Status</label>
                    <select id="token_status" name="token_status" required>
                        <option value="">-- Select Token Status --</option>
                        <option value="Active">Active</option>
                        <option value="Deactive">Deactive</option>
                    </select>
                </div>

                <div class="input-container">
                    <label for="record_date">Requested Date</label>
                    <input type="date" id="record_date" name="record_date" required>
                </div>

                <div class="input-container">
                    <label for="expiry_date">Expiry Date</label>
                    <input type="date" id="expiry_date" name="expiry_date" required>
                </div>

                <div class="buttons">
                    <button type="submit" class="save-button" name="save">Save</button>
                    <button type="submit" class="update-button" name="update">Update</button>
                    <button type="submit" class="delete-button" name="delete" formnovalidate>Delete</button>
                    <button type="reset" class="clear-button">Clear</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('aside');
            const mainContent = document.getElementById('main-content');
            if (sidebar) sidebar.classList.toggle('hidden');
            if (mainContent) mainContent.classList.toggle('sidebar-hidden');
        }

        const tokenForm = document.getElementById("tokenForm");
        const outletSelect = document.getElementById("outlet_id");
        const outletNameInput = document.getElementById("outlet_name");
        const customerSelect = document.getElementById("customer_select");
        const customerError = document.getElementById("customer_error");
        const customerFields = ["name", "phone_number", "email", "gas_type", "quantity"];
        let customerRequests = [];
        let customerLookupRequest = 0;

        function clearCustomerFields() {
            customerFields.forEach(function (fieldId) {
                document.getElementById(fieldId).value = "";
            });
        }

        outletSelect.addEventListener("change", async function () {
            const selectedOption = outletSelect.selectedOptions[0];
            const outletId = outletSelect.value;
            const validOutletId = /^\d+$/.test(outletId) && parseInt(outletId, 10) > 0;
            const requestId = ++customerLookupRequest;

            outletNameInput.value = selectedOption ? selectedOption.dataset.outletName || "" : "";
            outletSelect.classList.toggle("valid", validOutletId);
            outletSelect.classList.toggle("invalid", !validOutletId && outletId !== "");
            document.getElementById("outlet_id_error").textContent =
                validOutletId || outletId === "" ? "" : "Choose a valid outlet ID.";
            customerError.textContent = "";
            customerRequests = [];
            clearCustomerFields();

            if (!validOutletId) {
                customerSelect.replaceChildren(new Option("Select an outlet first", ""));
                customerSelect.disabled = true;
                return;
            }

            customerSelect.replaceChildren(new Option("Loading customers...", ""));
            customerSelect.disabled = true;
            try {
                const url = new URL(window.location.href);
                url.search = "";
                url.searchParams.set("customers_for_outlet", outletId);
                const response = await fetch(url.toString(), {
                    headers: { "Accept": "application/json" }
                });
                const result = await response.json();
                if (!response.ok || !Array.isArray(result)) {
                    throw new Error(result.error || "Unable to load customers.");
                }
                if (requestId !== customerLookupRequest) {
                    return;
                }

                customerRequests = result;
                customerSelect.replaceChildren(new Option(
                    result.length ? "-- Select Customer --" : "No customers found for this outlet",
                    ""
                ));
                result.forEach(function (customer) {
                    const option = new Option(
                        customer.name + (customer.phone_number ? " (" + customer.phone_number + ")" : ""),
                        String(customer.id)
                    );
                    customerSelect.add(option);
                });
                customerSelect.disabled = result.length === 0;
            } catch (error) {
                if (requestId !== customerLookupRequest) {
                    return;
                }
                customerSelect.replaceChildren(new Option("Unable to load customers", ""));
                customerSelect.disabled = true;
                customerError.textContent = "Customer list could not be loaded. Please try selecting the outlet again.";
                console.error(error);
            }
        });

        customerSelect.addEventListener("change", function () {
            const customer = customerRequests.find(function (item) {
                return String(item.id) === customerSelect.value;
            });
            if (!customer) {
                return;
            }

            document.getElementById("name").value = customer.name;
            document.getElementById("phone_number").value = customer.phone_number;
            document.getElementById("email").value = customer.email;
            document.getElementById("gas_type").value = customer.gas_type;
            document.getElementById("quantity").value = customer.quantity;
            document.getElementById("phone_number").dispatchEvent(new Event("input"));
            document.getElementById("email").dispatchEvent(new Event("input"));
        });

        document.getElementById("phone_number").addEventListener("input", function () {
            const errorMessage = document.getElementById("phone_error");
            const valid = /^[0-9]{10}$/.test(this.value);
            this.classList.toggle("valid", valid);
            this.classList.toggle("invalid", !valid);
            errorMessage.textContent = valid ? "" : "Phone number must be exactly 10 digits.";
        });

        document.getElementById("email").addEventListener("input", function () {
            const errorMessage = document.getElementById("email_error");
            const valid = /^[a-zA-Z0-9._%+-]+@gmail\.com$/.test(this.value);
            this.classList.toggle("valid", valid);
            this.classList.toggle("invalid", !valid);
            errorMessage.textContent = valid ? "" : "Email must end with @gmail.com.";
        });

        tokenForm.addEventListener("reset", function () {
            customerLookupRequest++;
            window.setTimeout(function () {
                customerRequests = [];
                customerSelect.replaceChildren(new Option("Select an outlet first", ""));
                customerSelect.disabled = true;
                customerError.textContent = "";
                document.getElementById("outlet_id_error").textContent = "";
                document.getElementById("phone_error").textContent = "";
                document.getElementById("email_error").textContent = "";
                [outletSelect, document.getElementById("phone_number"), document.getElementById("email")]
                    .forEach(function (input) {
                        input.classList.remove("valid", "invalid");
                    });
            }, 0);
        });

        tokenForm.addEventListener("submit", function (event) {
            const submitter = event.submitter;
            if (submitter && submitter.name === "delete") {
                const tokenId = document.getElementById("id").value.trim();
                if (!/^\d+$/.test(tokenId) || parseInt(tokenId, 10) <= 0) {
                    alert("Please enter a valid positive numeric Token ID to delete.");
                    event.preventDefault();
                }
                return;
            }

            if (submitter && submitter.name === "update") {
                const tokenId = document.getElementById("id").value.trim();
                const tokenCode = document.getElementById("token").value.trim();
                if (!/^\d+$/.test(tokenId) || parseInt(tokenId, 10) <= 0 || tokenCode === "") {
                    alert("Enter the existing Token ID and Token Code to update a record.");
                    event.preventDefault();
                    return;
                }
            }

            const phoneInput = document.getElementById("phone_number").value.trim();
            const outletIdInput = document.getElementById("outlet_id").value.trim();
            if (!/^\d{10}$/.test(phoneInput)) {
                alert("Phone number must be exactly 10 digits.");
                event.preventDefault();
                return;
            }
            if (!/^\d+$/.test(outletIdInput) || parseInt(outletIdInput, 10) <= 0) {
                alert("Choose a valid numeric Outlet ID.");
                event.preventDefault();
            }
        });
    </script>
</body>
</html>