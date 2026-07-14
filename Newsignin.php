<?php
$parent = '';
$dir = '';
require_once $parent . 'modules/function.php';
include_once $parent . 'assets/modules/link_list.php';

session_start();
$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
if (isset($_SESSION['user_id'])) {
    // header('location: dashboard.php');
    // exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <?= link_list() ?>
    <link href="<?= $parent ?>assets/css/boxicons/boxicons.min.css?key=<?= time(); ?>" rel="stylesheet" />
    <title>Sign In</title>

    <style>
        :root {
            --brand: #1f4bd8;
            --brand-600: #1a3fb6;
            --text: #0f172a;
            --muted: #6b7280;
            --card: #ffffff;
            --bg: #f8fafc;
            --ring: #dbeafe;
            --inp: #0f172a;
            --radius: 16px;
        }

        * {
            box-sizing: border-box
        }

        html,
        body {
            height: 100%;
            margin: 0;
            font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, "Helvetica Neue", Arial, "Noto Sans", "Apple Color Emoji", "Segoe UI Emoji";
            color: var(--text);
            background: var(--bg);
        }

        /* ===== LAYOUT ===== */
        .page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
        }

        /* Left hero */
        .hero {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: flex-end;
            padding: 64px;
            color: #fff;
            isolation: isolate;
        }

        .hero-bg,
        .hero-bg.next {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            filter: saturate(1.05);
            transform: scale(1.02);
            transition: opacity 1s ease;
            z-index: -3;
        }

        .hero-bg {
            opacity: 1;
        }

        .hero-bg.next {
            opacity: 0;
        }

        .hero-bg.show {
            opacity: 1;
        }

        .hero-bg.hide {
            opacity: 0;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            z-index: -2;
            background: linear-gradient(0deg, rgba(3, 7, 18, .65), rgba(3, 7, 18, .35));
            pointer-events: none;
        }

        .hero .headline {
            max-width: 680px;
        }

        .kicker {
            letter-spacing: .08em;
            font-weight: 600;
            opacity: .9;
            margin-bottom: .75rem;
        }

        .title {
            font-size: clamp(32px, 5vw, 56px);
            line-height: 1.05;
            font-weight: 800;
            margin: 0 0 12px 0;
        }

        /* Right auth panel */
        .auth {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
        }

        .card {
            width: min(560px, 92vw);
            background: var(--card);
            border-radius: var(--radius);
            box-shadow:
                0 10px 20px rgba(2, 6, 23, .06),
                0 4px 12px rgba(2, 6, 23, .04);
            padding: 40px 36px;
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .brand img {
            height: 75px;
            width: auto;
            object-fit: contain;
            border-radius: 100px;
            box-shadow:
                0 10px 20px rgba(2, 6, 23, .06),
                0 4px 12px rgba(2, 6, 23, .04);
        }

        .welcome {
            font-size: 28px;
            font-weight: 750;
            margin: 4px 0 6px;
        }

        .hint {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 22px;
        }

        /* Form */
        form {
            display: grid;
            gap: 14px;
        }

        .field {}

        .label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 6px;
        }

        /* Wrap input + icon together so icon centers to the input, not the label */
        .control {
            position: relative;
            display: block;
        }

        .input {
            width: 100%;
            height: 48px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #fff;
            padding: 0 44px 0 14px;
            /* right padding for icon */
            font-size: 15px;
            color: var(--inp);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .input:focus {
            border-color: var(--ring);
            box-shadow: 0 0 0 4px var(--ring);
        }

        .input::placeholder {
            color: #a3a3a3;
        }

        .input-icon,
        .icon-btn {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
        }

        .icon-btn {
            background: transparent;
            border: 0;
            padding: 0;
            cursor: pointer;
        }

        .row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 4px;
        }

        .row label {
            font-size: 13px;
            color: #374151;
            user-select: none;
            cursor: pointer;
        }

        .btn {
            height: 50px;
            border: 0;
            border-radius: 12px;
            background: var(--brand);
            color: #fff;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: transform .06s ease, background .15s ease;
        }

        .btn:hover {
            background: var(--brand-600);
        }

        .btn:active {
            transform: translateY(1px) scale(.998);
        }

        .auth-nav {
            position: fixed;
            left: 24px;
            top: 20px;
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
        }

        .auth-nav .logo {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 6px 14px rgba(0, 0, 0, .25);
            background: transparent;
        }

        .auth-nav .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .alert {
            margin-bottom: 8px;
        }

        @media (max-width: 1024px) {
            .page {
                grid-template-columns: 1fr;
            }

            .hero {
                display: none;
            }

            .auth {
                padding: 28px 16px;
            }
        }
    </style>
</head>

<body>
    <main class="page">
        <!-- Left hero panel (sliding remains intact) -->
        <section class="hero">
            <div class="hero-bg" id="heroCurrent"></div>
            <div class="hero-bg next" id="heroNext"></div>
            <div class="hero-overlay"></div>

            <div class="headline">
                <div class="kicker">MUNICIPALITY OF MAPANDAN</div>
                <p class="title">Kaakibat niyo ang Aktibo at Responsableng Liderato</p>
            </div>
        </section>

        <!-- Right login panel -->
        <section class="auth">
            <div class="card">
                <div class="brand">
                    <img src="<?= $dir ?>images/logo.png" alt="Brand">
                </div>
                <div class="txt-ctr welcome">MUNICIPALITY OF MAPANDAN</div>
                <?php
                if (isset($_GET['timeout']) && $_GET['timeout'] === 'true') {
                    alert_error('Session expired due to inactivity. Please sign in again.');
                }
                if (!empty($error)) {
                    alert_error(htmlspecialchars($error));
                }
                ?>
                <div class="hint">Please sign in to access your account.</div>
                <form action="controller/login/LoginAction.php" method="POST" autocomplete="on">

                    <div class="field">
                        <label class="label" for="input-email">Email Address</label>
                        <div class="control">
                            <input class="input" type="text" name="username" id="input-email" placeholder="name@example.com" required />
                            <i class="bx bx-user input-icon" aria-hidden="true"></i>
                        </div>
                    </div>

                    <div class="field" style="margin-bottom:6px;">
                        <label class="label" for="password-input">Password</label>
                        <div class="control">
                            <input class="input" type="password" name="psword" id="password-input" placeholder="••••••••" required />
                            <button type="button" id="toggle-password" class="icon-btn" aria-label="Show/Hide password">
                                <i class="bx bx-hide" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="row" style="margin-bottom:6px;">
                        <label><input type="checkbox" id="remember-me" name="remember_me" style="margin-right:8px;" /> Remember me</label>
                        <span></span>
                    </div>

                    <button class="btn" type="submit" name="submit" value="SIGN IN">Sign In</button>
                </form>
            </div>
        </section>
    </main>

    <?php if (isset($_SESSION['status']) && $_SESSION['status'] === 'pending') { ?>
        <div id="statusModal" class="modal" style="display:block;">
            <div class="modal-content">
                <div class="modal-header">
                    ACCESS RESTRICTED
                    <span class="close" onclick="document.getElementById('statusModal').style.display='none'">&times;</span>
                </div>
                <div class="modal-body">
                    <p><b>Your account is currently under review.</b></p>
                    <p>Please wait for the administrator to approve your request before accessing the dashboard.</p>
                    <p>If you believe this is a mistake or have any questions, please contact us at:
                        <a href="mailto:support@email.com">support@email.com</a>
                    </p>
                </div>
                <div class="modal-footer"></div>
            </div>
        </div>
        <?php unset($_SESSION['status']); ?>
    <?php } ?>

    <script>
        // Password show/hide
        (function() {
            const btn = document.getElementById('toggle-password');
            const input = document.getElementById('password-input');
            if (btn && input) {
                btn.addEventListener('click', () => {
                    const isPass = input.type === 'password';
                    input.type = isPass ? 'text' : 'password';
                    const icon = btn.querySelector('i');
                    icon.classList.toggle('bx-show', isPass);
                    icon.classList.toggle('bx-hide', !isPass);
                });
            }
        })();

        // Left pane slideshow (unchanged)
        (function() {
            const IMAGES = [
                'images/town-hall-bg.jpg',
                'images/slide-2.jpg',
                'images/slide-3.jpg'
            ];
            const SLIDE_MS = 6000;
            const FADE_MS = 1000;

            const cur = document.getElementById('heroCurrent');
            const nxt = document.getElementById('heroNext');
            if (!cur || !nxt || !IMAGES.length) return;

            IMAGES.forEach(src => {
                const i = new Image();
                i.src = src;
            });

            let idx = 0;
            cur.style.backgroundImage = `url('${IMAGES[idx]}')`;
            if (IMAGES.length === 1) return;

            const step = () => {
                const nextIdx = (idx + 1) % IMAGES.length;
                nxt.style.backgroundImage = `url('${IMAGES[nextIdx]}')`;
                nxt.classList.add('show');
                cur.classList.add('hide');
                setTimeout(() => {
                    cur.style.backgroundImage = nxt.style.backgroundImage;
                    nxt.classList.remove('show');
                    cur.classList.remove('hide');
                    idx = nextIdx;
                }, FADE_MS);
            };
            setInterval(step, SLIDE_MS);
        })();
    </script>
</body>

</html>