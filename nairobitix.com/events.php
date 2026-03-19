<?php
$page_title = 'Explore Events';
require_once 'includes/header.php';

// Fetch active events
$stmt = $pdo->query("SELECT * FROM events WHERE status = 'active' AND is_approved = 1 ORDER BY event_date ASC");
$events = $stmt->fetchAll();
?>

<div class="container" style="padding: 4rem 1.5rem;">
    <h1 style="text-align: center; margin-bottom: 2rem; font-weight: 800;">Find Your Next Experience</h1>
    
    <div class="search-bar" style="max-width: 600px; margin: 0 auto 3rem; position: relative;">
        <input type="text" id="event-search-input" placeholder="Search for events, locations, or categories..." style="width: 100%; padding: 16px 20px 16px 50px; border: 2px solid var(--primary-color); border-radius: 30px; font-size: 1.1rem; box-shadow: 0 10px 25px rgba(200,16,46,0.1); outline: none;">
        <i class="fa fa-search" style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--primary-color); font-size: 1.2rem;"></i>
    </div>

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

<?php require_once 'includes/footer.php'; ?>
