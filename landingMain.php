<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GasByGas | Welcome</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background: #f5f7fb;
            color: #092b52;
        }

        /* HEADER */
        header {
            height: 100px;
            background: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 5%;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            position: relative;
            z-index: 10;
        }

        .logo {
            font-size: 35px;
            font-weight: 800;
            color: #07366d;
        }

        .logo span {
            color: #f5a900;
        }

        .tagline {
            font-size: 13px;
            color: #53657c;
            margin-top: 4px;
            letter-spacing: 1px;
        }

        nav {
            display: flex;
            gap: 30px;
        }

        nav a {
            text-decoration: none;
            color: #092b52;
            font-weight: 600;
            font-size: 16px;
        }

        nav a:hover {
            color: #f5a900;
        }

        /* HERO SECTION */

        .hero {
            min-height: 610px;
            padding: 45px 5% 55px;
            text-align: center;

            /* CHANGE YOUR BACKGROUND IMAGE HERE */
            background-image:
                linear-gradient(
                    rgba(255,255,255,0.70),
                    rgba(255,255,255,0.70)
                ),
                url('images/gasbygas-background.jpg');

            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .hero h1 {
            font-size: 52px;
            font-weight: 800;
            margin-bottom: 12px;
            color: #082c55;
        }

        .hero h1 span {
            color: #f5a900;
        }

        .hero-description {
            font-size: 20px;
            color: #17365d;
            margin-bottom: 10px;
        }

        .hero-tagline {
            font-size: 23px;
            font-weight: bold;
            font-style: italic;
            margin: 18px 0 35px;
            color: #07366d;
        }

        .hero-tagline::after {
            content: "";
            display: block;
            width: 180px;
            height: 4px;
            background: #f5a900;
            margin: 12px auto 0;
            border-radius: 5px;
        }

        /* PORTAL CARDS */

        .portal-container {
            display: flex;
            justify-content: center;
            align-items: stretch;
            gap: 30px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .portal-card {
            width: 400px;
            background: #ffffff;
            border-radius: 17px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.18);
            transition: transform 0.3s ease;
        }

        .portal-card:hover {
            transform: translateY(-8px);
        }

        .portal-heading {
            background: linear-gradient(135deg, #064b91, #052b58);
            color: #ffffff;
            padding: 25px 20px;
            min-height: 215px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .portal-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .portal-heading h2 {
            font-size: 26px;
            margin-bottom: 10px;
        }

        .portal-heading p {
            font-size: 16px;
            line-height: 1.5;
        }

        .portal-content {
            padding: 22px 20px;
            min-height: 150px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .portal-content p {
            font-size: 16px;
            line-height: 1.6;
            color: #414d5c;
            margin-bottom: 20px;
        }

        .portal-btn {
            display: inline-block;
            background: #07366d;
            color: #ffffff;
            padding: 14px 27px;
            border-radius: 30px;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
            transition: 0.3s;
        }

        .portal-btn:hover {
            background: #f5a900;
            color: #082c55;
        }

        /* CUSTOMER CARD (amber) */
        .customer .portal-heading {
            background: linear-gradient(135deg, #ffbd24, #f39800);
            color: #082c55;
        }

        /* SELLER CARD (teal) */
        .seller .portal-heading {
            background: linear-gradient(135deg, #0b9b8a, #066a5f);
            color: #ffffff;
        }

        .seller .portal-btn {
            background: #0b8a7b;
            color: #ffffff;
        }

        .seller .portal-btn:hover {
            background: #f5a900;
            color: #082c55;
        }

        /* BENEFITS SECTION */

        .benefits {
            background: #ffffff;
            padding: 28px 5%;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .benefit {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            padding: 10px;
            border-right: 1px solid #cbd3df;
        }

        .benefit:last-child {
            border-right: none;
        }

        .benefit-icon {
            font-size: 35px;
        }

        .benefit h3 {
            font-size: 17px;
            margin-bottom: 5px;
        }

        .benefit p {
            font-size: 13px;
            color: #52647a;
        }

        /* FOOTER */

        footer {
            background: #052b58;
            border-top: 6px solid #f5a900;
            color: #ffffff;
            padding: 25px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
        }

        footer .footer-tagline {
            font-style: italic;
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 900px) {
            .benefits {
                grid-template-columns: repeat(2, 1fr);
            }

            .benefit:nth-child(2) {
                border-right: none;
            }
        }

        @media (max-width: 600px) {
            header {
                height: auto;
                padding: 20px;
                flex-direction: column;
                gap: 18px;
            }

            .logo {
                font-size: 29px;
            }

            nav {
                gap: 18px;
            }

            .hero {
                padding: 45px 15px;
            }

            .hero h1 {
                font-size: 35px;
            }

            .hero-description {
                font-size: 16px;
            }

            .portal-card {
                width: 100%;
                max-width: 400px;
            }

            .benefits {
                grid-template-columns: 1fr;
            }

            .benefit {
                border-right: none;
                border-bottom: 1px solid #ddd;
            }

            footer {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<!-- HEADER -->
<header>

    <div>
        <div class="logo">Gas<span>By</span>Gas</div>
        <div class="tagline">SAFE. RELIABLE. ON TIME.</div>
    </div>

</header>


<!-- MAIN HERO SECTION -->
<section class="hero">

    <h1>Welcome to <span>GasByGas</span></h1>

    <p class="hero-description">
        Your trusted LPG gas delivery partner for homes and businesses.
    </p>

    <div class="hero-tagline">
        Safe. Reliable. On Time.
    </div>

    <h2 style="margin-bottom: 25px;">
        Select Your Portal
    </h2>


    <!-- PORTAL OPTIONS -->
    <div class="portal-container">


        <!-- ADMIN PORTAL -->
        <div class="portal-card">

            <div class="portal-heading">

                <div class="portal-icon">⚙</div>

                <h2>Admin Portal</h2>

                <p>
                    Manage operations, monitor
                    performance and more.
                </p>

            </div>

            <div class="portal-content">

                <p>
                    Access the Head Office Admin Portal
                    to manage outlets, monitor operations
                    and generate reports.
                </p>

                <a href="landingHO.html" class="portal-btn">
                    Go to Admin Portal →
                </a>

            </div>

        </div>


        <!-- SELLER PORTAL -->
        <div class="portal-card seller">

            <div class="portal-heading">

                <div class="portal-icon">🏪</div>

                <h2>Seller Portal</h2>

                <p>
                    Powering Seamless Gas Distribution.
                </p>

            </div>

            <div class="portal-content">

                <p>
                    Gas Seller Access — Fast token issuance and outlet inventory control.
                </p>

                <a href="/gasbygas/Gas%20Sellers/loginmanager.php" class="portal-btn">
                    Go to Seller Portal →
                </a>

            </div>

        </div>


        <!-- CUSTOMER PORTAL -->
        <div class="portal-card customer">

            <div class="portal-heading">

                <div class="portal-icon">👥</div>

                <h2>Customer Portal</h2>

                <p>
                    Order gas, track deliveries
                    and manage your account.
                </p>

            </div>

            <div class="portal-content">

                <p>
                    Access the Customer Portal to place
                    gas orders, manage your account
                    and track your deliveries.
                </p>

                <a href="ConsumerCustomer%20Portal/GasByGas_Landing.html" class="portal-btn">
                    Go to Customer Portal →
                </a>

            </div>

        </div>

    </div>

</section>


<!-- BENEFITS SECTION -->
<section class="benefits" id="about">

    <div class="benefit">
        <div class="benefit-icon">🛡️</div>
        <div>
            <h3>Safety First</h3>
            <p>Your safety is our priority</p>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">🤝</div>
        <div>
            <h3>Reliable Service</h3>
            <p>On-time delivery, always</p>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">🎧</div>
        <div>
            <h3>Customer Support</h3>
            <p>We're here to help</p>
        </div>
    </div>

    <div class="benefit">
        <div class="benefit-icon">🌱</div>
        <div>
            <h3>Greener Tomorrow</h3>
            <p>Cleaner energy for a better future</p>
        </div>
    </div>

</section>


<!-- FOOTER -->
<footer id="contact">

    <p>© 2026 GasByGas. All Rights Reserved.</p>

    <p class="footer-tagline">
        Safe. Reliable. On Time.
    </p>

</footer>

</body>
</html>