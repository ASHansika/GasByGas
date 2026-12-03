<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['Username'])) {
    header("Location: login.php");
    exit();
}

// ---------- DATABASE CONNECTION (one connection for the whole page) ----------
require_once dirname(__DIR__) . '/db_connection.php';

$sessionUser = $_SESSION['Username'];
$alertScript = "";
$today = date('Y-m-d');

function format_request_token_id(string $username, int $requestId): string
{
    $customerPart = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $username));
    if ($customerPart === '') {
        $customerPart = 'USER';
    }

    return 'GBG-' . substr($customerPart, 0, 20) . '-' . str_pad((string)$requestId, 6, '0', STR_PAD_LEFT);
}

// ---------- LOAD THE LOGGED-IN CUSTOMER'S DETAILS ----------
// Name, contact number and email come from the customer_registration table.
$profile = ['name' => '', 'email' => '', 'phone' => ''];
try {
    $stmtP = $conn->prepare("SELECT Full_Name, P_Number, E_Address FROM customer_registration WHERE Username = ? LIMIT 1");
    $stmtP->bind_param("s", $sessionUser);
    $stmtP->execute();
    $rowP = $stmtP->get_result()->fetch_assoc();
    $stmtP->close();

    if ($rowP) {
        $profile = [
            'name'  => trim((string)$rowP['Full_Name']),
            'email' => trim((string)$rowP['E_Address']),
            'phone' => trim((string)$rowP['P_Number']),
        ];
    }
} catch (Throwable $e) {
    // Leave the profile empty; the form shows a notice and disables Request
}
$profileOk = ($profile['name'] !== '' && $profile['email'] !== '' && $profile['phone'] !== '');

// ---------- HANDLE GAS REQUEST FORM SUBMISSION ----------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Name, contact number and email always come from the account, never from the form
    $name       = $profile['name'];
    $contactNo  = $profile['phone'];
    $email      = $profile['email'];
    $gasType    = trim($_POST['gasType'] ?? '');
    $outletName = trim($_POST['outlet'] ?? '');
    $outletID   = trim($_POST['Outlet_ID'] ?? '');
    $quantity   = (int)($_POST['quantity'] ?? 0);
    $day        = $today;

    if ($name === '' || $contactNo === '' || $email === '' || $gasType === '' ||
        $outletName === '' || $outletID === '' || $quantity < 1) {
        $alertScript = "alert('Please fill in all fields!');";
    } else {
        $sql = "INSERT INTO gas_request (Username, Name, P_number, Email, Gas_Type, Outlet_name, Outlet_id, Quantity, Gas_Req_day)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sssssssis", $sessionUser, $name, $contactNo, $email, $gasType, $outletName, $outletID, $quantity, $day);

            if ($stmt->execute()) {
                $alertScript = "alert('Gas request submitted successfully!'); window.location.href='" . basename($_SERVER['PHP_SELF']) . "';";
            } else {
                $alertScript = "alert(" . json_encode('Error submitting request: ' . $stmt->error) . ");";
            }
            $stmt->close();
        } else {
            $alertScript = "alert(" . json_encode('Error preparing statement: ' . $conn->error) . ");";
        }
    }
}

// ---------- LOAD ALL OF THE CUSTOMER'S REQUEST TOKENS ----------
$customerRequests = [];
$customerRequestsError = '';
$stmtRequests = $conn->prepare("SELECT id, Gas_Type, Outlet_name, Gas_Req_day, Quantity
                                FROM gas_request WHERE Username = ? ORDER BY id DESC");
if ($stmtRequests) {
    $stmtRequests->bind_param("s", $sessionUser);
    if ($stmtRequests->execute()) {
        $requestResult = $stmtRequests->get_result();
        while ($request = $requestResult->fetch_assoc()) {
            $customerRequests[] = $request;
        }
    } else {
        $customerRequestsError = "Could not load tokens: " . $stmtRequests->error;
    }
    $stmtRequests->close();
} else {
    $customerRequestsError = "Could not load tokens: " . $conn->error;
}

// ---------- LOAD OUTLETS FOR THE DROPDOWN ----------
$outlets = [];
$outletResult = $conn->query("SELECT outlet_id, outlet_name, district FROM outlet_details ORDER BY district, outlet_name");
if ($outletResult) {
    while ($row = $outletResult->fetch_assoc()) {
        $outlets[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="GasByGas_CustomerTheme.css?v=3">
    <title>Customer</title>
</head>
<body>
    <nav class="nav-bar">
        <div class="logo">
            <img src="GasByGas Logo.png" alt="GasByGas Logo">
        </div>
        <div class="nav-links">
            <ul>
                <li><a href="#Gas Requests and Token">Gas Requests and Token</a></li>
                <li><a href="#Outlet_location">Outlet location</a></li>
                <li><a href="#History">History</a></li>
                <li><a href="GasByGas_Landing.html">Sign out</a></li>
            </ul>
        </div>
        <div class="search-bar">
            <input type="text" placeholder="Search...">
            <button type="submit" class="search">Search</button>
        </div>
    </nav>

    <header>
        <h1 class="title">GasByGas</h1>
        <h2 class="sub_title">"Seamless LP Gas Distribution at Your Fingertips"</h2>
        <p class="p">GasByGas makes gas requests and deliveries effortless. Track your orders, manage tokens, and stay notified with our user-friendly platform.</p>
        <a href="#Gas Requests and Token">
            <button class="Gas_Requests" type="button">Gas Requests</button>
        </a>
    </header>

    <!-- GAS REQUEST FORM -->
    <section class="Gas_Requests_and_Token" id="Gas Requests and Token">
        <h1 class="title">Gas Requests and Token</h1>
        <div class="Gas_Requests_container">
            <h1>Gas Request Form</h1>
            <?php if (!$profileOk): ?>
            <p style="background:#fff4d6;border:1px solid #f5a900;color:#7a5200;padding:12px;border-radius:8px;margin-bottom:16px;">
                We could not load your name, email and contact number from your account, so requests are turned off for now. Please contact support.
            </p>
            <?php endif; ?>
            <form id="gasRequestForm" method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($sessionUser); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($profile['name']); ?>" readonly required>
                    </div>

                    <div class="form-group">
                        <label for="contactNo">Contact No:</label>
                        <input type="text" id="contactNo" name="contactNo" value="<?php echo htmlspecialchars($profile['phone']); ?>" readonly required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($profile['email']); ?>" readonly required>
                    </div>

                    <div class="form-group">
                        <label for="gasType">Gas Type:</label>
                        <select id="gasType" name="gasType" required>
                            <option value="">-- Choose Gas Type --</option>
                            <option value="2.3KG">2.3KG</option>
                            <option value="5.0KG">5.0KG</option>
                            <option value="12.5KG">12.5KG</option>
                            <option value="37.5KG">37.5KG</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="outlet">Outlet:</label>
                        <select id="outlet" name="outlet" required onchange="updateOutletID()">
                            <option value="">-- Select Outlet Location --</option>
                            <?php if (count($outlets) > 0): ?>
                                <?php foreach ($outlets as $o): ?>
                                    <option value="<?php echo htmlspecialchars($o['outlet_name']); ?>"
                                            data-id="<?php echo htmlspecialchars($o['outlet_id']); ?>">
                                        <?php echo htmlspecialchars($o['outlet_name'] . " (" . $o['district'] . ")"); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No outlets available</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="Outlet_ID">Outlet ID:</label>
                        <input type="text" id="Outlet_ID" name="Outlet_ID" readonly required>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Quantity:</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="10" required>
                    </div>

                    <div class="form-group">
                        <label for="day">Day:</label>
                        <input type="date" id="day" name="day" value="<?php echo htmlspecialchars($today); ?>"
                               min="<?php echo htmlspecialchars($today); ?>" max="<?php echo htmlspecialchars($today); ?>" required>
                    </div>
                </div>

                <button type="submit" class="btn_request" <?php echo $profileOk ? '' : 'disabled style="opacity:0.5;cursor:not-allowed;"'; ?>>Request</button>
                <button type="reset" class="btn_request">Clear</button>

                <div id="messageBox" class="hidden">
                    <p id="messageText"></p>
                </div>
            </form>
        </div>
    </section>

    <script>
        // Fill the Outlet ID field from the selected outlet
        function updateOutletID() {
            const dropdown = document.getElementById("outlet");
            const selected = dropdown.options[dropdown.selectedIndex];
            document.getElementById("Outlet_ID").value = selected.dataset.id || '';
        }
    </script>

    <!-- TOKEN -->
    <section class="token" id="token">
        <h1 class="title">My Tokens</h1>
        <div class="token-card">
            <h2>My Gas Request Tokens</h2>
            <?php if ($customerRequestsError !== ''): ?>
                <p><?php echo htmlspecialchars($customerRequestsError); ?></p>
            <?php elseif (count($customerRequests) === 0): ?>
                <p>No gas requests yet.</p>
            <?php else: ?>
                <?php foreach ($customerRequests as $request): ?>
                <div class="token-details">
                    <p><strong>Token ID:</strong> <?php echo htmlspecialchars(format_request_token_id($sessionUser, (int)$request['id'])); ?></p>
                    <p><strong>Token Details:</strong> <?php echo htmlspecialchars($request['Gas_Type'] . ' - ' . $request['Outlet_name']); ?></p>
                    <p><strong>Quantity:</strong> <?php echo htmlspecialchars((string)$request['Quantity']); ?></p>
                    <p><strong>Request Date:</strong> <?php echo htmlspecialchars($request['Gas_Req_day']); ?></p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- OUTLET LOCATION SEARCH -->
    <section class="Outlet_location" id="Outlet_location">
        <h1 class="title">Outlet location</h1>
        <p>Searching for your location and finding the outlet...</p>
        <input type="text" class="location" id="location" autocomplete="off" placeholder="Search location...">
        <div id="display"></div>

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
        <script>
            $(document).ready(function () {
                $("#location").keyup(function () {
                    var input = $(this).val();

                    if (input !== "") {
                        $.ajax({
                            url: "live_location.php",
                            method: "POST",
                            data: { input: input },
                            success: function (data) {
                                $("#display").html(data);
                                $("#display").css("display", "block");
                            }
                        });
                    } else {
                        $("#display").css("display", "none");
                    }
                });
            });
        </script>
    </section>

    <!-- HISTORY -->
    <section class="History" id="History">
        <h1 class="title">History</h1>
        <p>This is your gas request history...</p>
        <?php
        $sql = "SELECT id, Name, P_number, Email, Gas_Type, Outlet_Name, Outlet_ID, Quantity, Gas_Req_day
                FROM gas_request WHERE Username = ? ORDER BY id DESC";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $sessionUser);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                echo "<table>";
                echo "<tr>
                        <th>Token ID</th>
                        <th>Name</th>
                        <th>Phone Number</th>
                        <th>Email</th>
                        <th>Gas Type</th>
                        <th>Outlet Name</th>
                        <th>Outlet ID</th>
                        <th>Quantity</th>
                        <th>Day</th>
                      </tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars(format_request_token_id($sessionUser, (int)$row['id'])) . "</td>";
                    echo "<td>" . htmlspecialchars($row['Name'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['P_number'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Email'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Gas_Type'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Outlet_Name'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Outlet_ID'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Quantity'] ?? 'N/A') . "</td>";
                    echo "<td>" . htmlspecialchars($row['Gas_Req_day'] ?? 'N/A') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<p>No history found.</p>";
            }
            $stmt->close();
        } else {
            echo "<p>Could not load history: " . htmlspecialchars($conn->error) . "</p>";
        }

        $conn->close();
        ?>
    </section>

    <script src="ReqGas.js"></script>

    <?php if ($alertScript !== ""): ?>
    <script><?php echo $alertScript; ?></script>
    <?php endif; ?>
</body>
</html>