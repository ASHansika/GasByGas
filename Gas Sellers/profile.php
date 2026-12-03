<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: loginmanager.php");
    exit;
}

require_once dirname(__DIR__) . '/db_connection.php';

if (isset($_GET['lookup_outlet_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    $lookup_outlet_id = sanitize_input($_GET['lookup_outlet_id']);

    if (!ctype_digit($lookup_outlet_id) || (int) $lookup_outlet_id < 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Outlet ID must be a positive number.']);
        $conn->close();
        exit;
    }

    try {
        $lookup_stmt = $conn->prepare(
            "SELECT outlet_id, outlet_name, phone_number, email, district, outlet_address, full_gas_stock,
                    gas_stock_2_3kg, gas_stock_5_0kg, gas_stock_12_5kg, gas_stock_37_5kg, stock_status, record_date
             FROM outlet_details
             WHERE outlet_id = ?
             LIMIT 1"
        );
        if (!$lookup_stmt) {
            throw new mysqli_sql_exception($conn->error);
        }
        $lookup_stmt->bind_param("s", $lookup_outlet_id);
        if (!$lookup_stmt->execute()) {
            throw new mysqli_sql_exception($lookup_stmt->error);
        }

        $outlet = $lookup_stmt->get_result()->fetch_assoc();
        $lookup_stmt->close();
        echo json_encode(['found' => $outlet !== null, 'outlet' => $outlet]);
    } catch (mysqli_sql_exception $exception) {
        http_response_code(500);
        echo json_encode(['error' => 'Outlet lookup failed: ' . $exception->getMessage()]);
    }

    $conn->close();
    exit;
}

function sanitize_input($data): string {
    return is_string($data) ? trim($data) : '';
}

$feedback_message = '';
$feedback_type = '';
$status_messages = [
    'save_success' => ['success', 'Outlet profile saved successfully.'],
    'update_success' => ['success', 'Outlet profile updated successfully.'],
    'update_unchanged' => ['success', 'Outlet profile is already up to date. No changes were needed.'],
    'delete_success' => ['success', 'Outlet profile deleted successfully.'],
];
foreach ($status_messages as $status => $message) {
    if (isset($_GET[$status])) {
        [$feedback_type, $feedback_message] = $message;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['save']) ? 'save' : (isset($_POST['update']) ? 'update' : (isset($_POST['delete']) ? 'delete' : ''));
    if ($action !== '') {
        $outlet_id = sanitize_input($_POST['outlet_id'] ?? '');

        if (!ctype_digit($outlet_id) || (int) $outlet_id < 1) {
            $feedback_type = 'error';
            $feedback_message = 'Outlet ID must be a positive number.';
        } else {
            $form_data = [];
            if ($action !== 'delete') {
                foreach ([
                    'outlet_name',
                    'phone_number',
                    'email',
                    'district',
                    'outlet_address',
                    'full_gas_stock',
                    'gas_stock_2_3kg',
                    'gas_stock_5_0kg',
                    'gas_stock_12_5kg',
                    'gas_stock_37_5kg',
                    'stock_status',
                    'record_date',
                ] as $field) {
                    $form_data[$field] = sanitize_input($_POST[$field] ?? '');
                }

                if (!preg_match('/^(?:\+94\s?[0-9]{9}|[0-9]{10})$/', $form_data['phone_number'])) {
                    $feedback_type = 'error';
                    $feedback_message = 'Enter a 10-digit local number or +94 followed by 9 digits.';
                } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
                    $feedback_type = 'error';
                    $feedback_message = 'Enter a valid email address.';
                } elseif (!in_array($form_data['stock_status'], ['In Stock', 'Out of Stock'], true)) {
                    $feedback_type = 'error';
                    $feedback_message = 'Select a valid stock status.';
                } else {
                    $stock_values = [];
                    foreach (['gas_stock_2_3kg', 'gas_stock_5_0kg', 'gas_stock_12_5kg', 'gas_stock_37_5kg'] as $field) {
                        $stock_value = filter_var(
                            $form_data[$field],
                            FILTER_VALIDATE_INT,
                            ['options' => ['min_range' => 0, 'max_range' => 2147483647]]
                        );
                        if ($stock_value === false) {
                            $feedback_type = 'error';
                            $feedback_message = 'Gas stock values must be whole numbers greater than or equal to zero.';
                            break;
                        }
                        $stock_values[] = $stock_value;
                    }
                    if ($feedback_message === '') {
                        $total_stock = array_sum($stock_values);
                        if ($total_stock > 2147483647) {
                            $feedback_type = 'error';
                            $feedback_message = 'The combined gas stock exceeds the supported total.';
                        } else {
                            $form_data['full_gas_stock'] = (string) $total_stock;
                        }
                    }
                }
            }

            if ($feedback_message === '') {
                try {
                    if ($action === 'save') {
                        $exists_stmt = $conn->prepare("SELECT 1 FROM outlet_details WHERE outlet_id = ? LIMIT 1");
                        $exists_stmt->bind_param("s", $outlet_id);
                        $exists_stmt->execute();
                        $outlet_exists = $exists_stmt->get_result()->num_rows > 0;
                        $exists_stmt->close();

                        if ($outlet_exists) {
                            $feedback_type = 'error';
                            $feedback_message = 'This outlet ID already exists. Use Update to change its details.';
                        } else {
                            $stmt = $conn->prepare(
                                "INSERT INTO outlet_details
                                 (outlet_id, outlet_name, phone_number, email, district, outlet_address, full_gas_stock,
                                  gas_stock_2_3kg, gas_stock_5_0kg, gas_stock_12_5kg, gas_stock_37_5kg, stock_status, record_date)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                            );
                            $stmt->bind_param(
                                "sssssssssssss",
                                $outlet_id,
                                $form_data['outlet_name'],
                                $form_data['phone_number'],
                                $form_data['email'],
                                $form_data['district'],
                                $form_data['outlet_address'],
                                $form_data['full_gas_stock'],
                                $form_data['gas_stock_2_3kg'],
                                $form_data['gas_stock_5_0kg'],
                                $form_data['gas_stock_12_5kg'],
                                $form_data['gas_stock_37_5kg'],
                                $form_data['stock_status'],
                                $form_data['record_date']
                            );
                            $stmt->execute();
                            $stmt->close();
                            header("Location: profile.php?save_success=1");
                            exit;
                        }
                    }

                    if ($action === 'update') {
                        $stmt = $conn->prepare(
                            "UPDATE outlet_details
                             SET outlet_name = ?, phone_number = ?, email = ?, district = ?, outlet_address = ?,
                                 full_gas_stock = ?, gas_stock_2_3kg = ?, gas_stock_5_0kg = ?, gas_stock_12_5kg = ?,
                                 gas_stock_37_5kg = ?, stock_status = ?, record_date = ?
                             WHERE outlet_id = ?"
                        );
                        $stmt->bind_param(
                            "sssssssssssss",
                            $form_data['outlet_name'],
                            $form_data['phone_number'],
                            $form_data['email'],
                            $form_data['district'],
                            $form_data['outlet_address'],
                            $form_data['full_gas_stock'],
                            $form_data['gas_stock_2_3kg'],
                            $form_data['gas_stock_5_0kg'],
                            $form_data['gas_stock_12_5kg'],
                            $form_data['gas_stock_37_5kg'],
                            $form_data['stock_status'],
                            $form_data['record_date'],
                            $outlet_id
                        );
                        $stmt->execute();
                        $affected_rows = $stmt->affected_rows;
                        $stmt->close();

                        if ($affected_rows > 0) {
                            header("Location: profile.php?update_success=1");
                            exit;
                        }

                        $check_stmt = $conn->prepare("SELECT 1 FROM outlet_details WHERE outlet_id = ? LIMIT 1");
                        $check_stmt->bind_param("s", $outlet_id);
                        $check_stmt->execute();
                        $outlet_exists = $check_stmt->get_result()->num_rows > 0;
                        $check_stmt->close();

                        if ($outlet_exists) {
                            header("Location: profile.php?update_unchanged=1");
                            exit;
                        }

                        $feedback_type = 'error';
                        $feedback_message = 'No outlet was found with that ID. Nothing was updated.';
                    } elseif ($action === 'delete') {
                        $stmt = $conn->prepare("DELETE FROM outlet_details WHERE outlet_id = ?");
                        $stmt->bind_param("s", $outlet_id);
                        $stmt->execute();
                        $deleted_rows = $stmt->affected_rows;
                        $stmt->close();

                        if ($deleted_rows > 0) {
                            header("Location: profile.php?delete_success=1");
                            exit;
                        }

                        $feedback_type = 'error';
                        $feedback_message = 'No outlet was found with that ID. Nothing was deleted.';
                    }
                } catch (mysqli_sql_exception $exception) {
                    $feedback_type = 'error';
                    $feedback_message = ucfirst($action) . ' failed: ' . $exception->getMessage();
                }
            }
        }
    }
}

// Close the connection
$conn->close();
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="seller-theme.css">
    <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@300;400;600;700&display=swap" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
    <title>Profile Management</title>
</head>
<body class="seller-form-page profile-page">
	<style>
		 html, body {
			min-height: 100%;
			height: auto;
			margin: 0;
			overflow-x: hidden;
			overflow-y: auto;
	}
	.success-message {
        color: green;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }

    .error-message {
        color: red;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
    }


		body {
			 background-image: url('https://media.licdn.com/dms/image/v2/D5612AQHUgMx0-td3mQ/article-cover_image-shrink_720_1280/article-cover_image-shrink_720_1280/0/1712300078667?e=2147483647&v=beta&t=kEJoPg4J26Obn7AA9LaBhHGNdqTgq0y0KiRJGr3v_9w');
			 background-size: cover;
			 background-attachment: fixed;
			 margin: 0;
			 padding: 0;
			 display: flex;
			 flex-direction: column;
			 align-items: center;
		}

		header {
			background-color: #4665e2;
            color: white;
            width: 100%;
            padding: 30px 0px;
			background-image: url('https://media.istockphoto.com/id/1368776209/vector/petroleum-oil-refinery-complex-panorama-business-concept-finance-economy-polygonal.jpg?s=612x612&w=0&k=20&c=Ug005I9SoWDJRV30iF3LbI1zI1L5BUVgICoACrO6MUo=');
            text-align: center;
			font-size: 1.5em;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
			font-family: Times New Roman;
			z-index: 1000; /* Ensures it stays above other content */
		}

		.container {
			margin-top: 5px; /* Push below the header */
			margin-left: 200px; /* Push content to the right of the sidebar */
			padding: 20px;
			width: 300 px;
			height: calc(650px - 45px); /* Occupies the rest of the viewport below the header */
			overflow-y: auto; /* Enables scrolling within the container */
			background: rgba(255, 255, 255, 0); /* Optional: Add some contrast */
		}

/* Sidebar Styling */
		aside {
			background-image: url('https://media.istockphoto.com/id/1368776209/vector/petroleum-oil-refinery-complex-panorama-business-concept-finance-economy-polygonal.jpg?s=612x612&w=0&k=20&c=Ug005I9SoWDJRV30iF3LbI1zI1L5BUVgICoACrO6MUo=');
			width: 200px;
			color: #fff;
			padding: 40px 20px;
			min-height: 580px; /* Ensure the sidebar has a minimum height */
			background-size: cover;
			position: fixed; /* Keeps the sidebar fixed */
			top: 0; /* Position at the top */
			left: 0; /* Align to the left */
			z-index: 10; /* Make sure it's above other content */
			margin-top: 85px;
			transition: transform 0.3s ease; /* Smooth transition for showing/hiding */
		}
		aside ul {
			list-style: none;
		}

		aside ul li {
			margin: 30px 0;
		}

		aside ul li a {
			color: #fff;
			text-decoration: none;
			font-weight: bold;
			font-weight: 600;
		}

		aside ul li a:hover {
			text-decoration: underline;
		}

/* Style for the icon */
		li a {
			color: #fff; /* White text color */
			text-decoration: none; /* Remove underline */
			font-size: 16px; /* Adjust the font size */
			display: flex; /* Align the icon and text in a row */
			align-items: center; /* Vertically center the icon and text */
			padding: 4px 10px; /* Add some padding around the text */
			transition: background-color 0.3s ease; /* Smooth background color transition on hover */
			margin-left: -20px;
		}

		li a i {
			margin-right: 30px; /* Add space between the icon and the text */
			font-size: 15px; /* Set the size of the icon */
		}

		li a:hover {
			background-color: rgba(131, 237, 242, 0.22); /* Darker background on hover */
			border-radius: 5px; /* Rounded corners on hover */
		}

		li a:hover i {
			transform: scale(1.2); /* Slightly increase icon size */
		}

		li a:hover {
			font-weight: bold; /* Make the text bold on hover */
		}
		.logout-item a:hover {
			color: rgba(255, 0, 0, 0.38);
			
		}
		.icon-m a:hover {
			color: rgba(43, 247, 63, 0.83);
		}
/* Toggle Button Styling */
        .toggle-btn {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: #fff;
            color: #4665e2;
            border: 2px solid rgba(19, 255, 0, 0.22);
            padding: 10px 12px;
            cursor: pointer;
            font-size: 10px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0, 255, 38, 1);
			margin-left: 190px;
			margin-top: 20px;
			box-shadow: 0 60px 30px rgba(32, 230, 137, 0.49);
			
        }
/* Side Bar Options */
		 aside.hidden {
            transform: translateX(-100%); /* Moves the sidebar off-screen */
			transition: transform 0.3s ease; /* Smooth transition */
        }
		/* Add rotation effect to button */
		.toggle-btn.rotated {
			transform: rotate(180deg); /* Rotate 180 degrees when toggled */
		}
		 aside.sidebar-hidden {
            margin-left: 0;
			
        }

/* Registeration Container */
		.registration-container {
            background: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            padding: 20px;
            margin-top:5px; /* Ensure spacing below the header */
            width: 400px;
            text-align: center;
            font-family: 'Times New Roman', serif;
			
        }

        .registration-container h2 {
            margin-bottom: 20px;
            color: #4665e2;
            font-weight: 600;
        }

        .registration-container input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        
		
/* Input Container */
		.input-container {
			display: flex;
			flex-direction: column;
			position: relative; /* For positioning the icons */
			font-family: 'Times New Roman', serif;
		}
		
		.input-container label {
			font-family: 'Times New Roman', serif;
			font-size: 16px;
			font-weight: bold;
			color: #333;
			margin-right: 270px;
		}
		
		.input-container input,
		.input-container select,
		.input-container textarea {
			font-family: 'Times New Roman', serif;
			padding: 10px;
			font-size: 14px;
			border: 1px solid #ccc;
			border-radius: 5px;
			width: 100%;
			box-sizing: border-box;
			margin-top: 10px; /* Uniform spacing */

		}
		.input-container-D select{
			margin-top: 3px; /* Uniform spacing */
		}


		.input-container textarea {
			resize: vertical; /* Allow vertical resizing */
			margin-top: 10px; /* Uniform spacing */
		}
		
		
		.input-container input:focus,
		.input-container select:focus,
		.input-container textarea:focus {
			font-family: 'Times New Roman', serif;
			border-color: #4665e2;
			outline: none;
			box-shadow: 0 0 5px rgba(70, 101, 226, 0.5);
		}

	
		.input-container i {
			position: absolute;
			right: 15px;
			top: 50%;
			transform: translateY(-50%);
			font-size: 18px;
			color: rgba(0, 0, 0, 1);
			pointer-events: none; /* Prevent the icon from blocking clicks */
			margin-top: 10px; /* Uniform spacing */
		}
		
		.error-message {
			font-size: 12px;
			color: red;
			margin-top: 5px;
		}
	/* Phone number digit color change */
	
		#phone_number:invalid {
			border: 2px solid rgba(255, 0, 19, 1);
			color: rgba(255, 0, 19, 1);
		}

		#phone_number:valid {
			border: 2px  solid rgba(0, 255, 38, 1);
			color: rgba(0, 255, 38, 1);
		}
	 /* Error message styling */
		.error-message {
			color: red;
			font-size: 12px;
			margin-top: 5px;
			display: block;
		}
	/* Outlet Id Validation */
		 #outlet_id.invalid {
			border: 2px solid rgba(255, 0, 19, 1);
			color: rgba(255, 0, 19, 1);
		}
		 #outlet_id.valid {
			border: 2px solid rgba(0, 255, 61, 1);
			color: rgba(0, 255, 38, 1);
		}

		/* Error message styling */
		.error-message {
			color: red;
			font-size: 12px;
			margin-top: 5px;
			display: block;
		}
		

  	/* Email Validation */
		 #email.invalid {
			border: 2px solid red;
			color: rgba(255, 0, 24, 1);
		}
		 #email.valid {
			border: 2px solid rgba(19, 254, 75, 1);
			color: rgba(19, 254, 75, 1);
		}

		/* Error message styling */
		.error-message {
			color: red;
			font-size: 12px;
			margin-top: 5px;
			display: block;
		}
		
		
/* Style for the buttons container */
		.buttons {
			display: flex;
			gap: 15px;
			margin-top: 20px;
			margin-bottom: 15px;
		}

		/* Common button styling */
		button {
			padding: 10px 20px;
			font-size: 16px;
			border: none;
			cursor: pointer;
			transition: all 0.3s ease;
			border-radius: 5px;
		}

		/* Style for Save button */
		.save-button {
			background-color: rgba(57, 48, 218, 0.8);
			color: white;
			margin-left: 60px;
		}

		.save-button:hover {
			background-color: rgba(3, 237, 63, 0.8);
		}

		/* Style for Update button */
		.update-button {
			background-color: rgba(236, 0, 255, 1);
			color: white;
			margin-right: -2px;
		}

		.update-button:hover {
			background-color: rgba(207, 148, 255, 0.8);
		}

		/* Style for Delete button */
		.delete-button {
			background-color: rgba(238, 81, 125, 0.89);
			color: white;
			margin-right: 80px;
		}

		.delete-button:hover {
			background-color: rgba(255, 0, 0, 0.8);
		}

		/* Focus effect for buttons */
		button:focus {
			outline: none;
			box-shadow: 0 0 5px rgba(0, 0, 0, 0.2);
		}

        html body.profile-page {
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            grid-template-rows: 82px auto;
            align-items: stretch;
            min-height: 100vh;
            height: auto;
            overflow-x: hidden;
            overflow-y: auto;
            background: var(--gbg-bg);
            background-image: none;
            color: var(--gbg-text);
            font-family: Arial, Helvetica, sans-serif;
        }
        html body.profile-page > header {
            grid-column: 1 / -1;
            grid-row: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-sizing: border-box;
            width: 100%;
            min-height: 82px;
            padding: 16px 76px;
            border-bottom: 5px solid var(--gbg-amber);
            background:
                radial-gradient(circle at 85% 15%, rgba(245, 169, 0, 0.35), transparent 38%),
                radial-gradient(circle at 10% 90%, rgba(11, 155, 138, 0.3), transparent 40%),
                linear-gradient(135deg, var(--gbg-navy-mid), var(--gbg-navy-deep));
            color: var(--gbg-white);
            font-size: 1.2rem;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(5, 43, 88, 0.16);
            z-index: 30;
        }
        html body.profile-page .toggle-btn {
            position: absolute;
            top: 50%;
            left: 20px;
            margin: 0;
            padding: 11px 13px;
            transform: translateY(-50%);
            border: 0;
            border-radius: 9px;
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
            font-size: 16px;
            box-shadow: none;
        }
        html body.profile-page .toggle-btn:hover {
            background: var(--gbg-white);
            color: var(--gbg-navy);
        }
        html body.profile-page > aside {
            position: fixed;
            top: 82px;
            bottom: 0;
            left: 0;
            box-sizing: border-box;
            width: 240px;
            min-height: 0;
            margin: 0;
            padding: 28px 18px;
            overflow-y: auto;
            background: var(--gbg-navy-deep);
            color: var(--gbg-white);
            box-shadow: 4px 0 16px rgba(5, 43, 88, 0.12);
            z-index: 20;
        }
        html body.profile-page aside ul {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        html body.profile-page aside ul li {
            margin: 8px 0;
        }
        html body.profile-page aside ul li a {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
            padding: 12px;
            border-radius: 9px;
            color: var(--gbg-white);
            font-size: 15px;
            line-height: 1.35;
            text-decoration: none;
            transition: background-color 0.2s, color 0.2s;
        }
        html body.profile-page aside ul li a i {
            flex: 0 0 20px;
            margin: 0;
            text-align: center;
        }
        html body.profile-page aside ul li a:hover {
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
            text-decoration: none;
        }
        html body.profile-page > .container {
            grid-column: 2;
            grid-row: 2;
            justify-self: center;
            align-self: start;
            box-sizing: border-box;
            width: min(1120px, calc(100% - 48px));
            height: auto;
            margin: 32px auto;
            padding: 0;
            overflow: visible;
            background: transparent;
        }
        html body.profile-page .registration-container {
            box-sizing: border-box;
            width: 100%;
            max-width: none;
            margin: 0;
            padding: clamp(22px, 3vw, 36px);
            border: 1px solid var(--gbg-border);
            border-top: 5px solid var(--gbg-amber);
            border-radius: 16px;
            background: var(--gbg-white);
            text-align: left;
            box-shadow: 0 12px 30px rgba(5, 43, 88, 0.12);
        }
        html body.profile-page .registration-container h2 {
            margin: 0;
            color: var(--gbg-navy);
            font-size: clamp(1.35rem, 2.4vw, 1.8rem);
            text-align: left;
        }
        .profile-form-intro {
            margin: 8px 0 24px;
            color: var(--gbg-muted);
            line-height: 1.5;
        }
        html body.profile-page .profile-feedback {
            margin: 0 0 20px;
            padding: 14px 16px;
            border: 1px solid transparent;
            border-radius: 10px;
            font-weight: 700;
            line-height: 1.45;
        }
        html body.profile-page .profile-feedback.success {
            border-color: var(--gbg-teal);
            background: #e4f5f1;
            color: #075f54;
        }
        html body.profile-page .profile-feedback.error {
            border-color: #e1aaa7;
            background: #fff0ef;
            color: #842e2a;
        }
        html body.profile-page .lookup-message {
            display: block;
            min-height: 1.2em;
            margin-top: 5px;
            font-size: 0.82rem;
        }
        html body.profile-page .lookup-message[data-state="success"] {
            color: #075f54;
        }
        html body.profile-page .lookup-message[data-state="error"] {
            color: #a12622;
        }
        html body.profile-page .lookup-message[data-state="info"] {
            color: var(--gbg-muted);
        }
        html body.profile-page .registration-container form {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 22px;
        }
        html body.profile-page .input-container {
            min-width: 0;
            margin: 0;
        }
        html body.profile-page .input-container label {
            display: block;
            margin: 0 0 7px;
            color: var(--gbg-navy);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 0.93rem;
            text-align: left;
        }
        html body.profile-page .input-container input,
        html body.profile-page .input-container select,
        html body.profile-page .input-container textarea {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            margin: 0;
            padding: 12px 42px 12px 13px;
            border: 1.5px solid var(--gbg-border);
            border-radius: 9px;
            background: var(--gbg-white);
            color: var(--gbg-text);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 0.95rem;
        }
        html body.profile-page .input-container textarea {
            min-height: 112px;
            resize: vertical;
        }
        html body.profile-page .input-container input[readonly] {
            background: #f2f6fb;
            color: var(--gbg-navy);
            font-weight: 700;
        }
        html body.profile-page .stock-total-hint {
            margin-top: 5px;
            color: var(--gbg-muted);
            font-size: 0.8rem;
            line-height: 1.35;
        }
        html body.profile-page .input-container i {
            top: 49px;
            right: 14px;
            margin: 0;
            color: var(--gbg-navy-mid);
            font-size: 1rem;
        }
        html body.profile-page .input-container-wide {
            grid-column: 1 / -1;
        }
        html body.profile-page .input-container input:focus,
        html body.profile-page .input-container select:focus,
        html body.profile-page .input-container textarea:focus {
            border-color: var(--gbg-amber);
            outline: none;
            box-shadow: 0 0 0 3px rgba(245, 169, 0, 0.22);
        }
        html body.profile-page form #phone_number:invalid {
            border-color: var(--gbg-border);
            color: var(--gbg-text);
        }
        html body.profile-page form #phone_number.invalid,
        html body.profile-page form #outlet_id.invalid,
        html body.profile-page form #email.invalid {
            border-color: #a12622;
        }
        html body.profile-page form #phone_number.valid,
        html body.profile-page form #outlet_id.valid,
        html body.profile-page form #email.valid {
            border-color: var(--gbg-teal);
            color: var(--gbg-text);
        }
        html body.profile-page .buttons {
            grid-column: 1 / -1;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 12px;
            margin: 8px 0 0;
            padding: 0;
        }
        html body.profile-page .buttons button {
            min-width: 140px;
            margin: 0;
            padding: 12px 22px;
            border: 0;
            border-radius: 30px;
            color: var(--gbg-white);
            font-family: Arial, Helvetica, sans-serif;
            font-weight: 700;
        }
        html body.profile-page .buttons .save-button {
            background: var(--gbg-navy);
        }
        html body.profile-page .buttons .update-button {
            background: var(--gbg-teal);
        }
        html body.profile-page .buttons .delete-button {
            background: #a12622;
        }
        html body.profile-page .buttons .clear-button {
            background: #e8eef5;
            color: var(--gbg-navy);
        }
        html body.profile-page .buttons button:disabled {
            cursor: not-allowed;
            opacity: 0.55;
            filter: grayscale(0.35);
        }
        html body.profile-page .buttons button:hover {
            filter: brightness(1.08);
        }
        html body.profile-page > .container.sidebar-hidden {
            grid-column: 1 / -1;
        }
        @media (max-width: 820px) {
            html body.profile-page {
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: 72px auto;
            }
            html body.profile-page > header {
                min-height: 72px;
                padding: 14px 64px;
                font-size: 1.05rem;
                text-align: center;
            }
            html body.profile-page .toggle-btn {
                left: 12px;
            }
            html body.profile-page > aside {
                top: 72px;
                width: min(260px, 82vw);
            }
            html body.profile-page > .container {
                grid-column: 1;
                grid-row: 2;
                width: calc(100% - 32px);
                margin: 20px auto;
            }
            html body.profile-page > .container.sidebar-hidden {
                grid-column: 1;
            }
        }
        @media (max-width: 620px) {
            html body.profile-page .registration-container form {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }
            html body.profile-page .input-container-wide,
            html body.profile-page .buttons {
                grid-column: 1;
            }
            html body.profile-page .buttons button {
                flex: 1 1 100%;
            }
        }
    </style>	
    <header>
        <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span>Outlet Profile Management</span>
    </header>
     <aside id="aside">
        <ul>
			<li class="icon-m">
			<a href="manage.php"><i class="fas fa-home"></i> Home</a>
			</li>
			<li class="icon-m">
				<a href="profile.php"><i class="fas fa-user"></i> Profile Management</a>
			</li>
			<li class="icon-m">
				<a href="requested details.php"><i class="fas fa-envelope"></i> Request Management</a>
			</li>
			<li class="icon-m">
				<a href="Token Details.php"><i class="fas fa-coins"></i> Token Management</a>
			</li>
			<li class="logout-item">
				<a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
			</li>
          
			
        </ul>
    </aside>
	<div class="container" id="main-content">
        <div class="registration-container">
            <h2>Outlet Profile &amp; Stock</h2>
            <p class="profile-form-intro">Create or update outlet details, contact information, and inventory.</p>
            <?php if ($feedback_message !== ''): ?>
                <div class="profile-feedback <?= htmlspecialchars($feedback_type, ENT_QUOTES, 'UTF-8') ?>" role="<?= $feedback_type === 'error' ? 'alert' : 'status' ?>">
                    <?= htmlspecialchars($feedback_message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
			
            <form method="POST" action="profile.php" class="profile-form">
			
				<div class="input-container">
					<label for="outlet_id">Outlet ID NO</label>
					<input type="text" id="outlet_id" name="outlet_id" inputmode="numeric" pattern="[0-9]+" title="Enter a positive numeric outlet ID" placeholder="Enter Outlet Id" required>
					<i class="fas fa-id-card"></i>
                    <span class="lookup-message" id="outlet_id_error" aria-live="polite"></span>
				</div>
				
				<div class="input-container">
					<label for="outlet_name">Outlte Name</label>
					<input type="text" id="outlet_name" name="outlet_name" placeholder="Enter Outlet Name" required>
					 <i class="fas fa-store"></i>
				</div>
				
				<div class="input-container">
				<label for="phone_number">Phone Number</label>
				<input type="text" id="phone_number" name="phone_number" placeholder="Enter Phone Number" required 
					   pattern="(?:\+94\s?[0-9]{9}|[0-9]{10})" title="Enter a 10-digit local number or +94 followed by 9 digits">
				<i class="fas fa-phone"></i>
                <span class="error-message" id="phone_error" aria-live="polite"></span>
			</div>
				
				<div class="input-container">
					<label for="email">Official Email</label>
					<input type="email" id="email" name="email" placeholder="Enter Email" required>
					<i class="fas fa-envelope"></i>
                    <span class="error-message" id="email_error" aria-live="polite"></span>
				</div>
				
				
				<div class="input-container">
						<label for="district">Place of District </label>
						<select id="district" name="district" required>
							<option value="">-- Select a District --</option>		
							<option value="Ampara">Ampara</option>
							<option value="Anuradhapura">Anuradhapura</option>
							<option value="Badulla">Badulla</option>
							<option value="Batticaloa">Batticaloa</option>
							<option value="Colombo">Colombo</option>
							<option value="Galle">Galle</option>
							<option value="Gampaha">Gampaha</option>
							<option value="Hambantota">Hambantota</option>
							<option value="Jaffna">Jaffna</option>
							<option value="Kalutara">Kalutara</option>
							<option value="Kandy">Kandy</option>
							<option value="Kegalle">Kegalle</option>
							<option value="Kilinochchi">Kilinochchi</option>
							<option value="Kurunegala">Kurunegala</option>
							<option value="Mannar">Mannar</option>
							<option value="Matale">Matale</option>
							<option value="Matara">Matara</option>
							<option value="Monaragala">Monaragala</option>
							<option value="Mullaitivu">Mullaitivu</option>
							<option value="Nuwara Eliya">Nuwara Eliya</option>
							<option value="Polonnaruwa">Polonnaruwa</option>
							<option value="Puttalam">Puttalam</option>
							<option value="Ratnapura">Ratnapura</option>
							<option value="Trincomalee">Trincomalee</option>
							<option value="Vavuniya">Vavuniya</option>
						</select>
					<span class="error-message"></span>
					</div>
					
					<div class="input-container input-container-wide">
						<label for="outlet_address">Outlet Address</label>
						<textarea name="outlet_address" id="outlet_address" cols="30" rows="10" placeholder="Enter Outlate Address" required></textarea>
						<span class="error-message"></span>
					</div>
					
					<div class="input-container">
						<label for="full_gas_stock">Full Gas Stock (Total)</label>
						<input type="number" id="full_gas_stock" name="full_gas_stock" min="0" step="1" placeholder="Calculated from gas stock quantities" required readonly aria-describedby="full_gas_stock_hint">
					<i class="fas fa-boxes"></i>
                    <span class="stock-total-hint" id="full_gas_stock_hint">Automatically calculated when all gas-size stock values are entered.</span>
					</div>
				
					<div class="input-container">
						<label for="gas_stock_2_3kg">2.3KG Gas Stock</label>
							<input type="number" id="gas_stock_2_3kg" name="gas_stock_2_3kg" min="0" step="1" placeholder="Enter stock quantity" required>
						<i class="fas fa-boxes"></i>
					</div>
					<div class="input-container">
						<label for="gas_stock_5_0kg">5.0KG Gas Stock</label>
							<input type="number" id="gas_stock_5_0kg" name="gas_stock_5_0kg" min="0" step="1" placeholder="Enter stock quantity" required>
						<i class="fas fa-boxes"></i>
					</div>
					
					<div class="input-container">
						<label for="gas_stock_12_5kg">12.5KG Gas Stock</label>
							<input type="number" id="gas_stock_12_5kg" name="gas_stock_12_5kg" min="0" step="1" placeholder="Enter stock quantity" required>
						<i class="fas fa-boxes"></i>
					</div>
					
					<div class="input-container">
						<label for="gas_stock_37_5kg">37.5KG Gas Stock</label>
							<input type="number" id="gas_stock_37_5kg" name="gas_stock_37_5kg" min="0" step="1" placeholder="Enter stock quantity" required>
						<i class="fas fa-boxes"></i>
					</div>
					
					<div class="input-container">
						<label for="stock_status">All Stock Status </label>
						<select id="stock_status" name="stock_status" required>
							<option value="">-- Select a Stock Status --</option>
							<option value="In Stock">In Stock</option>
							<option value="Out of Stock">Out of Stock</option>
						</select>
						<span class="error-message"></span>
					</div>
					
					<div class="input-container">
						<label for="record_date">Record Update</label>
						<input type="date" id="record_date" name="record_date" required>
						
					</div>
                <div class="buttons form-actions" aria-label="Profile actions">
                    <button type="submit" class="save-button" name="save"><i class="fas fa-save" aria-hidden="true"></i> Save</button>
                    <button type="submit" class="update-button" name="update"><i class="fas fa-pen" aria-hidden="true"></i> Update</button>
                    <button type="submit" class="delete-button" name="delete" formnovalidate><i class="fas fa-trash" aria-hidden="true"></i> Delete</button>
                    <button type="reset" class="clear-button"><i class="fas fa-eraser" aria-hidden="true"></i> Clear</button>
                </div>
            </form>
        </div>
    </div>
    
	 <script>
        // Function to toggle the sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('aside');
            const mainContent = document.getElementById('main-content');
            if (sidebar) {
                sidebar.classList.toggle('hidden');
                mainContent.classList.toggle('sidebar-hidden');
            } else {
                console.error("Sidebar element not found");
            }
        }
    </script>
		<script>
			function deleteOutlet() {
			  const outletId = document.getElementById("outlet_id").value;

			  if (outletId === "") {
				alert("Please enter an outlet ID.");
				return;
			  }

			  // Sending AJAX request to backend to delete the record
			  const xhr = new XMLHttpRequest();
			  xhr.open("POST", "profile.php", true);
			  xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
			  xhr.onreadystatechange = function () {
				if (xhr.readyState === 4 && xhr.status === 200) {
				  const response = xhr.responseText;
				  alert(response); // Show success or error message
				}
			  };
			  xhr.send("outlet_id=" + outletId);
			}
		  </script>
		  
		  <script>
				document.getElementById("phone_number").addEventListener("input", function () {
					let phoneInput = this;
					let errorMessage = document.getElementById("phone_error");
					let phoneValue = phoneInput.value;

					// Regular expression to allow only digits and check for exactly 10 digits
					let phonePattern = /^(?:\+94\s?\d{9}|\d{10})$/;

					if (phonePattern.test(phoneValue)) {
						phoneInput.classList.add("valid");
						phoneInput.classList.remove("invalid");
						errorMessage.textContent = ""; // Clear error message
					} else {
						phoneInput.classList.add("invalid");
						phoneInput.classList.remove("valid");
						errorMessage.textContent = "Enter a 10-digit local number or +94 followed by 9 digits.";
					}
				});
			</script>
			<script>
				const outletIdInput = document.getElementById("outlet_id");
				const outletLookupMessage = document.getElementById("outlet_id_error");
				const saveButton = document.querySelector('button[name="save"]');
				const profileForm = document.querySelector(".profile-form");
				const gasStockFieldIds = [
					"gas_stock_2_3kg",
					"gas_stock_5_0kg",
					"gas_stock_12_5kg",
					"gas_stock_37_5kg"
				];
				const fullGasStockInput = document.getElementById("full_gas_stock");
				const fullGasStockHint = document.getElementById("full_gas_stock_hint");
				const outletDetailFields = [
					"outlet_name",
					"phone_number",
					"email",
					"district",
					"outlet_address",
					"full_gas_stock",
					"gas_stock_2_3kg",
					"gas_stock_5_0kg",
					"gas_stock_12_5kg",
					"gas_stock_37_5kg",
					"stock_status",
					"record_date"
				];
				let outletLookupTimer;
				let outletLookupSequence = 0;
				let loadedOutletId = "";

				function updateFullGasStock() {
					const stockValues = gasStockFieldIds.map(function (fieldId) {
						return document.getElementById(fieldId).value.trim();
					});

					if (stockValues.some(function (value) { return !/^\d+$/.test(value); })) {
						fullGasStockInput.value = "";
						fullGasStockHint.textContent = "Enter quantities for all four gas sizes to calculate the total.";
						return;
					}

					const total = stockValues.reduce(function (sum, value) {
						return sum + Number(value);
					}, 0);

					if (!Number.isSafeInteger(total) || total > 2147483647) {
						fullGasStockInput.value = "";
						fullGasStockHint.textContent = "The combined stock exceeds the supported total.";
						return;
					}

					fullGasStockInput.value = String(total);
					fullGasStockHint.textContent = "Calculated automatically from all four gas-size quantities.";
				}

				gasStockFieldIds.forEach(function (fieldId) {
					document.getElementById(fieldId).addEventListener("input", updateFullGasStock);
				});

				function setOutletLookupMessage(message, state) {
					outletLookupMessage.textContent = message;
					outletLookupMessage.dataset.state = state || "";
				}

				function clearLoadedOutletDetails() {
					outletDetailFields.forEach(function (fieldId) {
						const field = document.getElementById(fieldId);
						field.value = "";
						field.classList.remove("valid", "invalid");
					});
				}

				outletIdInput.addEventListener("input", function () {
					const outletId = outletIdInput.value.trim();
					const requestSequence = ++outletLookupSequence;
					clearTimeout(outletLookupTimer);

					if (loadedOutletId && outletId !== loadedOutletId) {
						clearLoadedOutletDetails();
						loadedOutletId = "";
					}

					if (outletId === "") {
						outletIdInput.classList.remove("valid", "invalid");
						saveButton.disabled = false;
						setOutletLookupMessage("", "");
						return;
					}

					if (!/^[0-9]+$/.test(outletId) || Number(outletId) < 1) {
						outletIdInput.classList.add("invalid");
						outletIdInput.classList.remove("valid");
						saveButton.disabled = true;
						setOutletLookupMessage("Outlet ID must be a positive number.", "error");
						return;
					}

					outletIdInput.classList.add("valid");
					outletIdInput.classList.remove("invalid");
					saveButton.disabled = true;
					setOutletLookupMessage("Checking outlet ID...", "info");

					outletLookupTimer = setTimeout(async function () {
						try {
							const response = await fetch("profile.php?lookup_outlet_id=" + encodeURIComponent(outletId), {
								headers: { "Accept": "application/json" },
								cache: "no-store"
							});
							const result = await response.json();

							if (requestSequence !== outletLookupSequence) return;
							if (!response.ok || result.error) {
								throw new Error(result.error || "The outlet lookup failed.");
							}

							if (result.found) {
								outletDetailFields.forEach(function (fieldId) {
									const field = document.getElementById(fieldId);
									field.value = result.outlet[fieldId] ?? "";
									field.classList.remove("valid", "invalid");
									if (fieldId === "phone_number" || fieldId === "email") {
										field.dispatchEvent(new Event("input", { bubbles: true }));
									}
								});
								updateFullGasStock();
								loadedOutletId = outletId;
								saveButton.disabled = true;
								setOutletLookupMessage("Existing outlet found. Details loaded; use Update to save changes.", "success");
							} else {
								saveButton.disabled = false;
								setOutletLookupMessage("No existing outlet found. Enter the details and use Save.", "info");
							}
						} catch (error) {
							if (requestSequence !== outletLookupSequence) return;
							saveButton.disabled = true;
							setOutletLookupMessage("Could not check outlet ID: " + error.message, "error");
						}
					}, 300);
				});

				profileForm.addEventListener("reset", function () {
					++outletLookupSequence;
					clearTimeout(outletLookupTimer);
					loadedOutletId = "";
					setTimeout(function () {
						saveButton.disabled = false;
						outletIdInput.classList.remove("valid", "invalid");
						setOutletLookupMessage("", "");
						updateFullGasStock();
					}, 0);
				});
			</script>
			<script>
				document.getElementById("email").addEventListener("input", function () {
					let emailInput = this;
					let errorMessage = document.getElementById("email_error");
					let emailValue = emailInput.value;

					let emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

					if (emailPattern.test(emailValue)) {
						emailInput.classList.add("valid");
						emailInput.classList.remove("invalid");
						errorMessage.textContent = ""; // Clear error message
					} else {
						emailInput.classList.add("invalid");
						emailInput.classList.remove("valid");
						errorMessage.textContent = "Enter a valid email address.";
					}
				});
			</script>
			
			<script>
			document.querySelector("form").addEventListener("submit", function(event) {
			if (event.submitter && event.submitter.name === "delete") {
				return;
			}
			let phoneInput = document.getElementById("phone_number").value;
			let outletIdInput = document.getElementById("outlet_id").value;
			
			if (!/^(?:\+94\s?\d{9}|\d{10})$/.test(phoneInput)) {
				alert("Enter a 10-digit local number or +94 followed by 9 digits.");
				event.preventDefault(); // Prevent form submission
			}
			if (!/^[0-9]+$/.test(outletIdInput) || Number(outletIdInput) < 1) {
				alert("Outlet ID must be a positive number.");
				event.preventDefault(); // Prevent form submission
			}
		});
		</script>
			

    
</body>
</html>
