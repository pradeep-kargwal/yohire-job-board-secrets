<?php
/**
 * Job Detail Page
 * Displays full details of a single job post
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'u970984668_autopost');
define('DB_USER', 'u970984668_autopost');
define('DB_PASS', 'YOUR_DB_PASSWORD_HERE');
define('DB_CHARSET', 'utf8mb4');
define('SITE_URL', 'https://yohire.in');

// Connect to database
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

// Get job ID from URL
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($job_id === 0) {
    header('Location: index.php');
    exit;
}

// Fetch job details
$stmt = $pdo->prepare(
    'SELECT id, title, slug, meta_description, raw_html, job_details, featured_image, apply_url, status, created_at
     FROM jobs
     WHERE id = ? AND status = "published"'
);
$stmt->execute([$job_id]);
$job = $stmt->fetch();

if (!$job) {
    header('HTTP/1.0 404 Not Found');
    die('Job not found');
}

// Helper functions
function format_date($date) {
    return date('F d, Y \a\t g:i A', strtotime($date));
}

function format_date_short($date) {
    return date('M d, Y', strtotime($date));
}

$smartlink_url = 'https://www.effectivecpmnetwork.com/xfixn0sr7w?key=c02b28ca3bd3ee17372422765d9b525d';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($job['title']); ?> - Fresh Job Listings</title>
    <meta name="description" content="<?php echo htmlspecialchars($job['meta_description'] ?? $job['title']); ?>">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Interstitial Modal Ad */
        .interstitial-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            z-index: 99998;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
            animation: interstitial-fade 0.25s ease-out;
        }
        .interstitial-overlay.is-open {
            display: flex;
        }
        @keyframes interstitial-fade {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        .interstitial-card {
            position: relative;
            width: 100%;
            max-width: 360px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            animation: interstitial-pop 0.3s cubic-bezier(0.2, 0.9, 0.3, 1.2);
        }
        @keyframes interstitial-pop {
            from { transform: translateY(20px) scale(0.96); opacity: 0; }
            to   { transform: translateY(0) scale(1);       opacity: 1; }
        }
        .interstitial-label {
            display: inline-block;
            background: #f1f3f4;
            color: #5f6368;
            font-size: 11px;
            font-weight: 500;
            padding: 4px 10px;
            border-radius: 4px;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            margin: 14px 16px 0;
        }
        .interstitial-close {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 50%;
            background: rgba(0,0,0,0.06);
            color: #3c4043;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease;
            z-index: 2;
        }
        .interstitial-close:hover { background: rgba(0,0,0,0.12); }
        .interstitial-close:focus { outline: 2px solid #1a73e8; outline-offset: 2px; }
        .interstitial-body {
            padding: 16px 20px 20px;
            text-align: center;
        }
        .interstitial-icon {
            font-size: 36px;
            margin: 6px 0 10px;
        }
        .interstitial-title {
            font-size: 18px;
            font-weight: 600;
            color: #202124;
            margin: 0 0 6px;
            line-height: 1.3;
        }
        .interstitial-text {
            font-size: 14px;
            color: #5f6368;
            margin: 0 0 16px;
            line-height: 1.45;
        }
        .interstitial-cta {
            display: inline-block;
            background: #1a73e8;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            padding: 11px 22px;
            border-radius: 8px;
            transition: background 0.15s ease, transform 0.1s ease;
        }
        .interstitial-cta:hover { background: #1558b8; }
        .interstitial-cta:active { transform: scale(0.98); }
        .interstitial-skip {
            display: block;
            margin-top: 10px;
            background: none;
            border: none;
            color: #5f6368;
            font-size: 12px;
            cursor: pointer;
            text-decoration: underline;
            width: 100%;
        }
        .interstitial-skip:hover { color: #202124; }
        body.interstitial-locked { overflow: hidden; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <h1>💼 Fresh Job Listings</h1>
                <p>Latest job opportunities for freshers</p>
            </div>
        </div>
    </header>

    <!-- Top Ad: 728x90 Banner -->
    <div class="ad-slot ad-slot-top" style="margin: 20px auto; text-align: center; width: 100%; max-width: 728px;">
        <script type="text/javascript">
            atOptions = {
                'key' : 'e14c5451f207f4729b7f95891e6c47e7',
                'format' : 'iframe',
                'height' : 90,
                'width' : 728,
                'params' : {}
            };
        </script>
        <script type="text/javascript" src="https://www.highperformanceformat.com/e14c5451f207f4729b7f95891e6c47e7/invoke.js"></script>
    </div>

    <main class="container">
        <section class="job-detail">
            <a href="index.php" class="back-link">← Back to All Jobs</a>

            <div class="detail-header">
                <h1 class="detail-title"><?php echo htmlspecialchars($job['title']); ?></h1>
                <div class="detail-meta">
                    <span class="meta-item">
                        📅 Posted: <strong><?php echo format_date_short($job['created_at']); ?></strong>
                    </span>
                    <span class="meta-item">
                        ⏰ Full date: <strong><?php echo format_date($job['created_at']); ?></strong>
                    </span>
                </div>
            </div>

            <?php if ($job['featured_image']): ?>
                <div class="job-image-large">
                    <img src="<?php echo htmlspecialchars($job['featured_image']); ?>" alt="<?php echo htmlspecialchars($job['title']); ?>">
                </div>
            <?php endif; ?>

            <!-- Native Banner 4:1 (editorial placement, blends with content) -->
            <div class="ad-slot ad-slot-native" style="margin: 24px 0;">
                <script async="async" data-cfasync="false" src="https://pl29463781.effectivecpmnetwork.com/3d08c05111efa6aba47aedc81e4fbfe4/invoke.js"></script>
                <div id="container-3d08c05111efa6aba47aedc81e4fbfe4"></div>
            </div>

            <div class="detail-content">
                <?php echo $job['raw_html']; ?>
            </div>

            <!-- Mid/Post-content Ad: 300x250 (decision point, before CTA) -->
            <div class="ad-slot ad-slot-mid" style="margin: 30px auto; text-align: center; width: 100%; max-width: 300px;">
                <script type="text/javascript">
                    atOptions = {
                        'key' : '630984b753ba197a18684b2399747e1d',
                        'format' : 'iframe',
                        'height' : 250,
                        'width' : 300,
                        'params' : {}
                    };
                </script>
                <script type="text/javascript" src="https://www.highperformanceformat.com/630984b753ba197a18684b2399747e1d/invoke.js"></script>
            </div>

            <div class="detail-actions">
                <?php if ($job['apply_url']): ?>
                    <a href="<?php echo htmlspecialchars($job['apply_url']); ?>"
                       target="_blank"
                       rel="noopener nofollow"
                       class="btn-primary">
                        Apply Now →
                    </a>
                <?php endif; ?>
                <a href="index.php" class="btn-secondary">← Back to All Jobs</a>
                <!-- Smartlink as a hyperlink button: extra earning slot -->
                <a href="<?php echo htmlspecialchars($smartlink_url); ?>"
                   target="_blank"
                   rel="noopener nofollow sponsored"
                   class="btn-secondary">
                    🔎 Browse More Job Opportunities
                </a>
            </div>
        </section>

        <!-- Bottom Ad: 728x90 Banner -->
        <div class="ad-slot ad-slot-bottom" style="margin: 30px auto; text-align: center; width: 100%; max-width: 728px;">
            <script type="text/javascript">
                atOptions = {
                    'key' : 'e14c5451f207f4729b7f95891e6c47e7',
                    'format' : 'iframe',
                    'height' : 90,
                    'width' : 728,
                    'params' : {}
                };
            </script>
            <script type="text/javascript" src="https://www.highperformanceformat.com/e14c5451f207f4729b7f95891e6c47e7/invoke.js"></script>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2026 Fresh Job Listings. Powered by AutoJobPost</p>
        </div>
    </footer>

    <!-- Interstitial Ad Modal (smartlink) -->
    <div id="interstitialAd"
         class="interstitial-overlay"
         role="dialog"
         aria-modal="true"
         aria-labelledby="interstitialTitle"
         aria-describedby="interstitialText">
        <div class="interstitial-card" role="document">
            <span class="interstitial-label">Sponsored</span>
            <button type="button"
                    class="interstitial-close"
                    aria-label="Close ad"
                    id="interstitialClose">&times;</button>
            <div class="interstitial-body">
                <div class="interstitial-icon" aria-hidden="true">🎯</div>
                <h2 class="interstitial-title" id="interstitialTitle">More Jobs Tailored For You</h2>
                <p class="interstitial-text" id="interstitialText">
                    Discover hand-picked opportunities matching your profile. Apply directly with one click.
                </p>
                <a href="<?php echo htmlspecialchars($smartlink_url); ?>"
                   target="_blank"
                   rel="noopener nofollow sponsored"
                   class="interstitial-cta"
                   id="interstitialCta">
                    See Recommended Jobs →
                </a>
                <button type="button" class="interstitial-skip" id="interstitialSkip">No thanks, continue reading</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var STORAGE_KEY = 'yh_interstitial_seen';
            var SHOW_DELAY_MS = 4500;       // how long after load to show
            var COOLDOWN_MS = 30 * 60 * 1000; // 30 minutes between shows

            var overlay = document.getElementById('interstitialAd');
            var closeBtn = document.getElementById('interstitialClose');
            var skipBtn = document.getElementById('interstitialSkip');
            var ctaBtn = document.getElementById('interstitialCta');
            if (!overlay) return;

            function shouldShow() {
                try {
                    var last = parseInt(localStorage.getItem(STORAGE_KEY) || '0', 10);
                    if (!last) return true;
                    return (Date.now() - last) > COOLDOWN_MS;
                } catch (e) {
                    return true;
                }
            }

            function markSeen() {
                try { localStorage.setItem(STORAGE_KEY, String(Date.now())); } catch (e) {}
            }

            function open() {
                overlay.classList.add('is-open');
                document.body.classList.add('interstitial-locked');
                markSeen();
                // Focus the close button for accessibility
                setTimeout(function () { closeBtn && closeBtn.focus(); }, 50);
            }

            function close() {
                overlay.classList.remove('is-open');
                document.body.classList.remove('interstitial-locked');
            }

            // Triggers
            closeBtn && closeBtn.addEventListener('click', close);
            skipBtn && skipBtn.addEventListener('click', close);

            // Click on backdrop (but not on the card) closes
            overlay.addEventListener('click', function (e) {
                if (e.target === overlay) close();
            });

            // Esc key closes
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && overlay.classList.contains('is-open')) close();
            });

            // CTA click also dismisses (user is leaving anyway)
            ctaBtn && ctaBtn.addEventListener('click', function () {
                setTimeout(close, 200);
            });

            if (shouldShow()) {
                setTimeout(open, SHOW_DELAY_MS);
            }
        })();
    </script>

    <!-- Secondary smartlink loader (matches index.php pattern) -->
    <script src="https://pl29466043.effectivecpmnetwork.com/58/f6/05/58f6059172be0c79f710ef633e25f181.js"></script>
</body>
</html>
