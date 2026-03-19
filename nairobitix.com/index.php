<?php
require_once 'includes/header.php';

$category_filter = $_GET['category'] ?? '';

// Fetch unique categories for the filter
$cat_stmt = $pdo->query("SELECT DISTINCT category FROM events WHERE status = 'active' AND is_approved = 1 AND category IS NOT NULL AND category != ''");
$categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch active events for slider (top 3)
$slider_stmt = $pdo->query("SELECT * FROM events WHERE status = 'active' AND is_approved = 1 ORDER BY event_date ASC LIMIT 3");
$slider_events = $slider_stmt->fetchAll();

// Fetch events with optional category filtering
$query = "SELECT * FROM events WHERE status = 'active' AND is_approved = 1";
$params = [];

if ($category_filter) {
    $query .= " AND category = ?";
    $params[] = $category_filter;
}

$query .= " ORDER BY event_date ASC LIMIT 12";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="relative overflow-hidden">
    <div class="absolute inset-0 opacity-60 pointer-events-none" style="background: radial-gradient(circle at 858px 474px, rgba(124, 58, 237, 0.125) 0%, transparent 70%); mix-blend-mode: overlay; z-index: -1;"></div>

    <style>
        .category-filters {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin: 2rem 0 3rem;
        }
        .cat-btn {
            padding: 10px 20px;
            border-radius: 30px;
            background: #fff;
            color: #555;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 700;
            border: 1px solid #eee;
            transition: 0.3s;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
        }
        .cat-btn:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-2px);
        }
        .cat-btn.active {
            background: var(--primary-color);
            color: #fff;
            border-color: var(--primary-color);
            box-shadow: 0 8px 15px rgba(200, 16, 46, 0.2);
        }
        .cat-dropdown-container {
            display: none;
            max-width: 300px;
            margin: 2rem auto 3rem;
        }
        .cat-select {
            width: 100%;
            padding: 12px 20px;
            border-radius: 12px;
            border: 2px solid #eee;
            font-weight: 700;
            font-family: inherit;
            color: var(--secondary-color);
            background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") no-repeat right 15px center;
            background-size: 18px;
            appearance: none;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .category-filters { display: none; }
            .cat-dropdown-container { display: block; }
        }
    </style>

    <div class="hero-slider">
    <div class="swiper">
        <div class="swiper-wrapper">
            <?php if ($slider_events): ?>
                <?php foreach ($slider_events as $event): ?>
                    <div class="swiper-slide" style="background-image: url('<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>')">
                        <div class="slider-content">
                            <h1><?php echo htmlspecialchars($event['title']); ?></h1>
                            <p><?php echo date('M d, Y', strtotime($event['event_date'])); ?> @ <?php echo htmlspecialchars($event['location']); ?></p>
                            <a href="<?php echo BASE_URL . 'events/' . $event['slug']; ?>" class="btn btn-primary">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="swiper-slide" style="background-image: url('<?php echo BASE_URL; ?>assets/img/hero-bg.jpg')">
                    <div class="slider-content">
                        <h1>Your Gateway to Events</h1>
                        <p>Discover and book tickets for the best concerts, festivals, and travel experiences.</p>
                        <a href="<?php echo BASE_URL; ?>events" class="btn btn-primary">Browse Events</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
    </div>
</div>

<section class="featured-events">
    <div class="container">
        <div id="event-search-root"></div>
        <h2 style="text-align: center; margin: 4rem 0 1rem; font-size: 2.5rem; font-weight: 800;">Upcoming Events</h2>
        
        <div class="category-filters">
            <a href="./#events" class="cat-btn <?php echo !$category_filter ? 'active' : ''; ?>">All Events</a>
            <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo urlencode($cat); ?>#events" 
                   class="cat-btn <?php echo $category_filter === $cat ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="cat-dropdown-container">
            <select class="cat-select" onchange="location.href=this.value">
                <option value="./#events" <?php echo !$category_filter ? 'selected' : ''; ?>>All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="?category=<?php echo urlencode($cat); ?>#events" <?php echo $category_filter === $cat ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="events"></div>
        <div class="event-grid">
            <?php if ($events): ?>
                <?php foreach ($events as $event): ?>
                    <?php 
                    $event_url = BASE_URL . 'events/' . $event['slug'];
                    if (isset($_GET['ref'])) {
                        $event_url .= '?ref=' . htmlspecialchars($_GET['ref']);
                    }

                    // Fetch min price for display
                    $tt_stmt = $pdo->prepare("SELECT MIN(price) as min_price FROM ticket_types WHERE event_id = ?");
                    $tt_stmt->execute([$event['id']]);
                    $min_price = $tt_stmt->fetchColumn() ?: $event['price'];
                    ?>
                    
                    <a class="event-card-v2" href="<?php echo $event_url; ?>">
                        <div class="img-container">
                            <img src="<?php echo BASE_URL . 'uploads/events/' . $event['main_image']; ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                            
                            <div class="card-overlay-gradient"></div>
                            
                            <!-- USSD Badge -->
                            <div class="ussd-badge">
                                *713*33*<?php echo rand(100, 999); ?>#
                            </div>

                            <div class="card-bottom-info">
                                <!-- Date -->
                                <div class="date-box">
                                    <div class="day"><?php echo date('d', strtotime($event['event_date'])); ?></div>
                                    <div class="month"><?php echo date('M', strtotime($event['event_date'])); ?></div>
                                </div>
                                
                                <!-- Price -->
                                <div class="price-tag-v2">
                                    <div class="price-label">Tickets</div>
                                    <div class="price-value"><?php echo CURRENCY . ' ' . number_format($min_price, 0); ?>+</div>
                                </div>
                            </div>
                        </div>

                        <div class="info-section">
                            <p class="info-category"><?php echo htmlspecialchars($event['category'] ?: 'Upcoming Event'); ?></p>
                            <h3 class="info-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                            <p class="info-location">
                                <i class="fa-solid fa-location-dot"></i>
                                <span><?php echo htmlspecialchars($event['location']); ?></span>
                            </p>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; grid-column: 1 / -1;">No upcoming events found. Check back later!</p>
            <?php endif; ?>
        </div>
    </div>
</section>
</div>

<?php require_once 'includes/footer.php'; ?>
