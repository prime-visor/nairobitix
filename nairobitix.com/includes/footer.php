    </main>

    <footer>
        <style>
            .footer-calendar {
                background: rgba(255,255,255,0.03);
                border: 1px solid rgba(255,255,255,0.1);
                border-radius: 15px;
                padding: 1.2rem;
                min-width: 300px;
            }
            .calendar-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 1rem;
                font-weight: 800;
                color: var(--primary-color);
                font-size: 0.9rem;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .calendar-nav-btn {
                background: rgba(255,255,255,0.1);
                border: none;
                color: #fff;
                width: 24px;
                height: 24px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: 0.3s;
                text-decoration: none;
                font-size: 0.7rem;
            }
            .calendar-nav-btn:hover {
                background: var(--primary-color);
            }
            .calendar-nav-btn.disabled {
                opacity: 0.3;
                cursor: not-allowed;
                pointer-events: none;
            }
            .calendar-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 5px;
                text-align: center;
            }
            .calendar-day-name {
                font-size: 0.7rem;
                color: #555;
                font-weight: 700;
                padding-bottom: 5px;
            }
            .calendar-day {
                min-height: 35px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: flex-start;
                font-size: 0.75rem;
                border-radius: 8px;
                color: #888;
                padding: 4px 2px;
                position: relative;
                transition: 0.3s;
                background: rgba(255,255,255,0.02);
            }
            .has-event {
                background: var(--primary-color);
                color: #fff !important;
                font-weight: 600;
                cursor: pointer;
                box-shadow: 0 4px 10px rgba(200, 16, 46, 0.2);
            }
            .event-name {
                font-size: 0.55rem;
                line-height: 1.1;
                margin-top: 2px;
                display: inline-block;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                text-align: center;
                font-weight: 400;
                text-decoration: none;
                color: inherit;
            }
            .has-event:hover {
                transform: translateY(-2px);
                background: #fff;
                color: var(--primary-color) !important;
            }
            .today {
                border: 1px solid var(--accent-color);
                color: var(--accent-color);
            }
        </style>
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <a href="<?php echo BASE_URL; ?>" class="logo">Nairobi<span>Tix</span></a>
                    <p>Your Gateway to Events. Buy tickets for concerts, festivals, travel events, and tours.</p>
                    
                    <div style="margin-top: 2rem;">
                        <div class="footer-calendar">
                            <?php
                            // Determine the month and year to show
                            $current_month = isset($_GET['m']) ? (int)$_GET['m'] : null;
                            $current_year = isset($_GET['y']) ? (int)$_GET['y'] : null;

                            // Fetch unique months with events for navigation
                            $stmt = $pdo->query("SELECT DISTINCT DATE_FORMAT(event_date, '%Y-%m') as month_year FROM events WHERE status = 'active' ORDER BY month_year ASC");
                            $availableMonths = $stmt->fetchAll(PDO::FETCH_COLUMN);

                            // If not provided, find the nearest event month
                            if (!$current_month || !$current_year) {
                                $stmt = $pdo->query("SELECT event_date FROM events WHERE status = 'active' AND event_date >= NOW() ORDER BY event_date ASC LIMIT 1");
                                $nearest = $stmt->fetch();
                                if (!$nearest) {
                                    $stmt = $pdo->query("SELECT event_date FROM events WHERE status = 'active' ORDER BY event_date DESC LIMIT 1");
                                    $nearest = $stmt->fetch();
                                }
                                if ($nearest) {
                                    $dt = new DateTime($nearest['event_date']);
                                    $current_month = (int)$dt->format('m');
                                    $current_year = (int)$dt->format('Y');
                                } else {
                                    $current_month = (int)date('m');
                                    $current_year = (int)date('Y');
                                }
                            }

                            $currentKey = $current_year . '-' . str_pad($current_month, 2, '0', STR_PAD_LEFT);
                            $prevMonth = $nextMonth = null;
                            for ($i = 0; $i < count($availableMonths); $i++) {
                                if ($availableMonths[$i] == $currentKey) {
                                    if ($i > 0) {
                                        $parts = explode('-', $availableMonths[$i-1]);
                                        $prevMonth = ['m' => (int)$parts[1], 'y' => (int)$parts[0]];
                                    }
                                    if ($i < count($availableMonths) - 1) {
                                        $parts = explode('-', $availableMonths[$i+1]);
                                        $nextMonth = ['m' => (int)$parts[1], 'y' => (int)$parts[0]];
                                    }
                                    break;
                                }
                            }

                            // Fetch events for the selected month, sorted by day and then by creation time
                            $stmt = $pdo->prepare("SELECT title, slug, DAY(event_date) as day FROM events WHERE MONTH(event_date) = ? AND YEAR(event_date) = ? AND status = 'active' ORDER BY DATE(event_date) ASC, created_at ASC");
                            $stmt->execute([$current_month, $current_year]);
                            $eventsInMonth = [];
                            while ($row = $stmt->fetch()) {
                                $eventsInMonth[$row['day']][] = $row;
                            }

                            $displayDate = DateTime::createFromFormat('!m-Y', "$current_month-$current_year")->format('F Y');
                            ?>
                            <div class="calendar-header">
                                <a href="<?php echo $prevMonth ? "?m={$prevMonth['m']}&y={$prevMonth['y']}" : '#'; ?>" class="calendar-nav-btn <?php echo !$prevMonth ? 'disabled' : ''; ?>"><i class="fa fa-chevron-left"></i></a>
                                <span><i class="fa fa-calendar-alt"></i> <?php echo $displayDate; ?></span>
                                <a href="<?php echo $nextMonth ? "?m={$nextMonth['m']}&y={$nextMonth['y']}" : '#'; ?>" class="calendar-nav-btn <?php echo !$nextMonth ? 'disabled' : ''; ?>"><i class="fa fa-chevron-right"></i></a>
                            </div>
                            <div class="calendar-grid">
                                <?php
                                $days = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
                                foreach ($days as $day) echo "<div class='calendar-day-name'>$day</div>";
                                
                                $firstDay = date('w', strtotime("$current_year-$current_month-01"));
                                $daysInMonth = date('t', strtotime("$current_year-$current_month-01"));
                                $today = date('j');
                                $isCurrentMonth = ($current_month == date('m') && $current_year == date('Y'));

                                for ($i = 0; $i < $firstDay; $i++) echo "<div></div>";
                                
                                for ($d = 1; $d <= $daysInMonth; $d++) {
                                    $class = ($isCurrentMonth && $d == $today) ? 'today ' : '';
                                    $hasEvents = isset($eventsInMonth[$d]);
                                    if ($hasEvents) $class .= 'has-event';
                                    
                                    echo "<div class='calendar-day $class'>";
                                    echo "<span>$d</span>";
                                    if ($hasEvents) {
                                        $links = [];
                                        foreach ($eventsInMonth[$d] as $event) {
                                            $eventUrl = BASE_URL . "events/" . $event['slug'];
                                            $links[] = "<a href='$eventUrl' class='event-name' title='".htmlspecialchars($event['title'])."'>".htmlspecialchars($event['title'])."</a>";
                                        }
                                        echo implode('<span style="font-size: 0.5rem; vertical-align: middle; margin: 0 2px;">&</span>', $links);
                                    }
                                    echo "</div>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul class="footer-links-list">
                        <li><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li><a href="<?php echo BASE_URL; ?>events">Events</a></li>
                        <li><a href="<?php echo BASE_URL; ?>affiliate/">Affiliates</a></li>
                        <li><a href="<?php echo BASE_URL; ?>contact">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Legal</h4>
                    <ul class="footer-links-list">
                        <li><a href="<?php echo BASE_URL; ?>privacy">Privacy Policy</a></li>
                        <li><a href="<?php echo BASE_URL; ?>terms">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Follow Us</h4>
                    <div style="display: flex; gap: 15px; margin-top: 10px;">
                        <a href="#" style="color: #fff; font-size: 1.2rem;"><i class="fab fa-facebook"></i></a>
                        <a href="#" style="color: #fff; font-size: 1.2rem;"><i class="fab fa-instagram"></i></a>
                        <a href="#" style="color: #fff; font-size: 1.2rem;"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> NairobiTix. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Terms Acceptance Modal -->
    <?php if (!isset($_COOKIE['nairobitix_terms_accepted'])): ?>
    <div id="terms-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 9999; display: flex; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div style="background: #fff; max-width: 500px; width: 90%; padding: 3rem; border-radius: 24px; text-align: center; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);">
            <div style="background: rgba(200, 16, 46, 0.1); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;">
                <i class="fa fa-file-contract" style="font-size: 2.5rem; color: var(--primary-color);"></i>
            </div>
            <h2 style="font-weight: 800; margin-bottom: 1rem; color: #111;">Terms & Conditions</h2>
            <p style="color: #666; margin-bottom: 2rem; line-height: 1.6;">Before you continue using NairobiTix, please read and agree to our <a href="<?php echo BASE_URL; ?>terms" target="_blank" style="color: var(--primary-color); font-weight: 700; text-decoration: underline;">Terms of Service</a> and <a href="<?php echo BASE_URL; ?>privacy" target="_blank" style="color: var(--primary-color); font-weight: 700; text-decoration: underline;">Privacy Policy</a>.</p>
            
            <button onclick="acceptTerms()" class="btn btn-primary" style="width: 100%; padding: 18px; font-size: 1.1rem; border-radius: 12px; font-weight: 800;">
                Accept and Continue
            </button>
        </div>
    </div>
    <script>
        function acceptTerms() {
            // Set cookie for 30 days
            const date = new Date();
            date.setTime(date.getTime() + (30 * 24 * 60 * 60 * 1000));
            document.cookie = "nairobitix_terms_accepted=true; expires=" + date.toUTCString() + "; path=/";
            
            // Hide modal
            document.getElementById('terms-modal').style.display = 'none';
            // Enable scrolling
            document.body.style.overflow = 'auto';
        }
        // Disable scrolling while modal is open
        document.body.style.overflow = 'hidden';
    </script>
    <?php endif; ?>

    <!-- React and ReactDOM CDN -->
    <script src="https://unpkg.com/react@18/umd/react.production.min.js" crossorigin></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js" crossorigin></script>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <!-- Babel for JSX support in browser -->
    <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
    
    <script src="<?php echo BASE_URL; ?>assets/js/main.js" type="text/babel"></script>
    <script>
        // Initialize Swiper
        const swiper = new Swiper('.swiper', {
            loop: true,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
        });
    </script>
</body>
</html>
