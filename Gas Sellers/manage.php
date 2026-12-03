<?php
// Start session
session_start();

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: loginmanager.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@300;400;600;700&display=swap" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="seller-theme.css">
    <title>Main Management</title>
</head>
<body class="manage-page">
	<style>
		 html, body {
			height: 100%;
			margin: 0;
			verflow: hidden;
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
			z-index: 20; /* Make sure it's above other content */
		}

		.container {
			display: flex;
			flex-direction: row;
			margin: 20px;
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
		aside img {
			width: 100px; /* Set the width of the profile picture */
			height: 100px; /* Set the height */
			border-radius: 50%; /* Makes the image circular */
			margin-bottom: 20px; /* Adds spacing below the picture */
			border: 2px solid #fff; /* Optional border for styling */
			margin-left: 40px;
			border: 2px solid rgba(17, 246, 33, 0.8); /* Adds a subtle border */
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

/* Main Content Styling */
		main {
			width: 400px;
			background: rgba(51, 101, 197, 0.38);
			padding: 20px;
			border-radius: 5px;
			box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
			margin-top: 160px;
			padding: 60px;
			margin-left: 160px;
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
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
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

        html body.manage-page {
            min-height: 100vh;
            height: auto;
            margin: 0;
            padding: 0;
            display: grid;
            grid-template-columns: 240px minmax(0, 1fr);
            grid-template-rows: 82px minmax(0, 1fr);
            align-items: stretch;
            background: var(--gbg-bg);
            background-image: none;
            color: var(--gbg-text);
            font-family: Arial, Helvetica, sans-serif;
        }
        html body.manage-page > header {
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
            font-size: 1.25rem;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(5, 43, 88, 0.16);
            z-index: 30;
        }
        html body.manage-page .toggle-btn {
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
        html body.manage-page .toggle-btn:hover {
            background: var(--gbg-white);
            color: var(--gbg-navy);
        }
        html body.manage-page > aside {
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
        html body.manage-page aside img {
            display: block;
            width: 88px;
            height: 88px;
            margin: 0 auto 28px;
            border: 3px solid var(--gbg-amber);
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }
        html body.manage-page aside ul {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        html body.manage-page aside ul li {
            margin: 8px 0;
        }
        html body.manage-page aside ul li a {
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
        html body.manage-page aside ul li a i {
            flex: 0 0 20px;
            margin: 0;
            text-align: center;
        }
        html body.manage-page aside ul li a:hover {
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
            text-decoration: none;
        }
        html body.manage-page > main {
            grid-column: 2;
            grid-row: 2;
            align-self: center;
            justify-self: center;
            box-sizing: border-box;
            width: min(760px, calc(100% - 48px));
            min-height: 240px;
            margin: 40px auto;
            padding: clamp(28px, 5vw, 56px);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e1e7f0;
            border-top: 6px solid var(--gbg-amber);
            border-radius: 16px;
            background: var(--gbg-white);
            color: var(--gbg-text);
            text-align: center;
            box-shadow: 0 12px 30px rgba(5, 43, 88, 0.12);
        }
        html body.manage-page > main h1 {
            max-width: 100%;
            margin: 0;
            color: var(--gbg-navy);
            font-size: clamp(1.6rem, 3vw, 2.4rem);
            line-height: 1.25;
            overflow-wrap: anywhere;
        }
        html body.manage-page > main.sidebar-hidden {
            grid-column: 1 / -1;
        }
        @media (max-width: 720px) {
            html body.manage-page {
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: 72px minmax(0, 1fr);
            }
            html body.manage-page > header {
                min-height: 72px;
                padding: 14px 64px;
                font-size: 1.05rem;
                text-align: center;
            }
            html body.manage-page .toggle-btn {
                left: 12px;
            }
            html body.manage-page > aside {
                top: 72px;
                width: min(260px, 82vw);
            }
            html body.manage-page > main {
                grid-column: 1;
                grid-row: 2;
                width: calc(100% - 32px);
                min-height: 200px;
                margin: 24px auto;
            }
            html body.manage-page > main.sidebar-hidden {
                grid-column: 1;
            }
        }
        html body.manage-page > main.dashboard-main {
            width: min(1120px, calc(100% - 64px));
            min-height: 0;
            margin: auto;
            padding: 48px 24px;
            display: block;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            text-align: left;
        }
        .dashboard-intro {
            margin-bottom: 30px;
            text-align: center;
        }
        .dashboard-kicker {
            margin: 0 0 10px;
            color: var(--gbg-teal);
            font-size: 0.78rem;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }
        html body.manage-page .dashboard-intro h1 {
            margin: 0;
            color: var(--gbg-navy);
            font-size: clamp(1.8rem, 3.2vw, 2.6rem);
            line-height: 1.2;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
        }
        .flip-card {
            display: block;
            min-width: 0;
            min-height: 270px;
            color: inherit;
            text-decoration: none;
            perspective: 1100px;
        }
        .flip-card:focus-visible {
            outline: 3px solid var(--gbg-amber);
            outline-offset: 5px;
            border-radius: 18px;
        }
        .flip-card-inner {
            position: relative;
            display: block;
            width: 100%;
            min-height: 270px;
            height: 100%;
            transform-style: preserve-3d;
            transition: transform 0.65s cubic-bezier(0.2, 0.75, 0.25, 1);
        }
        .flip-card:hover .flip-card-inner,
        .flip-card:focus .flip-card-inner {
            transform: rotateY(180deg);
        }
        .flip-card-face {
            position: absolute;
            inset: 0;
            box-sizing: border-box;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 28px;
            border-radius: 17px;
            text-align: center;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            box-shadow: 0 12px 26px rgba(5, 43, 88, 0.12);
        }
        .flip-card-front {
            border: 1px solid #e1e7f0;
            border-top: 5px solid var(--gbg-amber);
            background: var(--gbg-white);
        }
        .flip-card-icon {
            width: 72px;
            height: 72px;
            margin-bottom: 20px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fff3d4;
            color: var(--gbg-navy);
            font-size: 1.8rem;
        }
        .flip-card-title {
            color: var(--gbg-navy);
            font-size: 1.18rem;
            font-weight: 800;
        }
        .flip-card-description {
            margin-top: 10px;
            color: var(--gbg-muted);
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .flip-card-back {
            transform: rotateY(180deg);
            border-top: 5px solid var(--gbg-teal);
            background: linear-gradient(145deg, var(--gbg-navy-mid), var(--gbg-navy-deep));
            color: var(--gbg-white);
        }
        .flip-card-back strong {
            margin-bottom: 12px;
            color: var(--gbg-white);
            font-size: 1.25rem;
        }
        .flip-card-back span {
            max-width: 25ch;
            line-height: 1.55;
        }
        .flip-card-action {
            margin-top: 22px;
            padding: 9px 16px;
            border-radius: 30px;
            background: var(--gbg-amber);
            color: var(--gbg-navy-deep);
            font-size: 0.9rem;
            font-weight: 800;
        }
        @media (max-width: 980px) {
            .dashboard-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 720px) {
            html body.manage-page > main.dashboard-main {
                width: calc(100% - 32px);
                margin: 24px auto;
                padding: 30px 0;
            }
        }
        @media (max-width: 560px) {
            .dashboard-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }
            .flip-card,
            .flip-card-inner {
                min-height: 230px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .flip-card-inner {
                transition: none;
            }
        }
    </style>	
    <header>
        <button class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span>Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
    </header>
     <aside id="aside">
		  <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQVovyqEqNX_c5Bm4fEalIlBF-Yj034GuqtTKNem_fnRzJVdpPLVa_kEUjXbvOq8xPacnM&usqp=CAU" alt="Profile Picture">
        <ul>
			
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
	
    <main id="main-content" class="dashboard-main">
        <!-- Main content will be inserted here -->
        <?php
        // Content injection point
        if (isset($content)) {
            echo $content;
        } else {
        ?>
            <section class="dashboard-intro" aria-labelledby="dashboard-title">
                <p class="dashboard-kicker">GasByGas manager portal</p>
                <h1 id="dashboard-title">What would you like to manage?</h1>
            </section>
            <div class="dashboard-grid">
                <a class="flip-card" href="profile.php" aria-label="Open Profile Management">
                    <span class="flip-card-inner">
                        <span class="flip-card-face flip-card-front">
                            <span class="flip-card-icon" aria-hidden="true"><i class="fas fa-user"></i></span>
                            <span class="flip-card-title">Profile Management</span>
                            <span class="flip-card-description">Update outlet details and stock information.</span>
                        </span>
                        <span class="flip-card-face flip-card-back" aria-hidden="true">
                            <strong>Profile Management</strong>
                            <span>Keep outlet contact details, address, and inventory up to date.</span>
                            <span class="flip-card-action">Open profile <i class="fas fa-arrow-right"></i></span>
                        </span>
                    </span>
                </a>
                <a class="flip-card" href="requested details.php" aria-label="Open Request Management">
                    <span class="flip-card-inner">
                        <span class="flip-card-face flip-card-front">
                            <span class="flip-card-icon" aria-hidden="true"><i class="fas fa-envelope"></i></span>
                            <span class="flip-card-title">Request Management</span>
                            <span class="flip-card-description">Review customer gas requests and dates.</span>
                        </span>
                        <span class="flip-card-face flip-card-back" aria-hidden="true">
                            <strong>Request Management</strong>
                            <span>Find customer requests and follow up on their delivery needs.</span>
                            <span class="flip-card-action">Open requests <i class="fas fa-arrow-right"></i></span>
                        </span>
                    </span>
                </a>
                <a class="flip-card" href="Token Details.php" aria-label="Open Token Management">
                    <span class="flip-card-inner">
                        <span class="flip-card-face flip-card-front">
                            <span class="flip-card-icon" aria-hidden="true"><i class="fas fa-coins"></i></span>
                            <span class="flip-card-title">Token Management</span>
                            <span class="flip-card-description">Search and review issued gas tokens.</span>
                        </span>
                        <span class="flip-card-face flip-card-back" aria-hidden="true">
                            <strong>Token Management</strong>
                            <span>Look up token details, statuses, and customer information.</span>
                            <span class="flip-card-action">Open tokens <i class="fas fa-arrow-right"></i></span>
                        </span>
                    </span>
                </a>
            </div>
        <?php
        }
        ?>
    </main>
	 <script>
        // Function to toggle the sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('aside');
            const mainContent = document.getElementById('main-content');
            if (sidebar) {
                sidebar.classList.toggle('hidden');
                if (mainContent) mainContent.classList.toggle('sidebar-hidden');
            } else {
                console.error("Sidebar element not found");
            }
        }
    </script>
    
</body>
</html>
