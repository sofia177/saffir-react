<?php
// metroflow_subscriptions_offers.php - Pricing plans and offers
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/header.php';

$user = getCurrentUser();

$plans = [];
try {
    $now = date('Y-m-d H:i:s');
    $stmt = $db->prepare("
        SELECT * FROM subscription_plans 
        WHERE is_promotion = 0 
           OR (is_promotion = 1 
               AND (valid_until IS NULL OR valid_until > ?) 
               AND (max_subscriptions IS NULL OR current_subscriptions < max_subscriptions))
        ORDER BY price ASC
    ");
    $stmt->execute([$now]);
    $plans = $stmt->fetchAll();
} catch (PDOException $e) {}
?>

<div class="container animate-slide-in">
    <div style="text-align: center; margin-bottom: 56px;">
        <h1 style="margin-bottom: 16px;">Flexible Transit Subscriptions</h1>
        <p style="font-size: 1.1rem; color: var(--grey-600); max-width: 700px; margin: 0 auto;">
            Save money on your daily commutes in Annaba. Choose a subscription tier that matches your travel frequency and ride the metropolitan network cash-free.
        </p>
    </div>

    <!-- Pricing Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 32px; margin-bottom: 64px; align-items: stretch;">
        <?php foreach ($plans as $index => $plan): 
            $features = json_decode($plan['features'], true) ?: [];
            $isFeatured = ($index === 1);
            $borderTop = '6px solid var(--secondary)';
            if ($isFeatured) $borderTop = '3px solid var(--primary)';
            elseif ($index === 2) $borderTop = '6px solid var(--primary-container)';
            
            $planUrlName = urlencode($plan['name']);
        ?>
        <div class="card" style="display: flex; flex-direction: column; position: relative; <?php echo $isFeatured ? 'border: 3px solid var(--primary); transform: scale(1.03); box-shadow: var(--shadow-lg);' : "border-top: $borderTop;"; ?>">
            <?php if ($plan['is_promotion']): ?>
                <span class="badge badge-warning" style="position: absolute; top: 16px; right: 16px; animation: pulse-soft 2s infinite;"><i class="fa-solid fa-bolt"></i> Limited Offer!</span>
            <?php elseif ($index === 0): ?>
                <span class="badge badge-success" style="position: absolute; top: 16px; right: 16px;">Best Value</span>
            <?php endif; ?>
            
            <?php if ($isFeatured): ?>
            <div style="background-color: var(--primary); color: var(--white); text-align: center; padding: 6px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; border-top-left-radius: 6px; border-top-right-radius: 6px; margin: -25px -25px 20px -25px;">
                Most Popular
            </div>
            <?php endif; ?>
            
            <h3 style="font-size: 1.5rem; margin-bottom: 8px;"><?php echo htmlspecialchars($plan['name']); ?></h3>
            <p style="font-size: 0.85rem; color: var(--grey-600); margin-bottom: 24px;"><?php echo htmlspecialchars($plan['description']); ?></p>
            
            <div style="margin-bottom: 32px;">
                <span style="font-size: 2.5rem; font-weight: 800; color: var(--primary);"><?php echo number_format($plan['price']); ?> DA</span>
                <span style="color: var(--grey-600);">/ <?php echo $plan['duration_days']; ?> days</span>
            </div>
            
            <ul style="list-style: none; display: flex; flex-direction: column; gap: 16px; margin-bottom: 40px; font-size: 0.95rem;">
                <?php foreach($features as $f): ?>
                <li><i class="fa-solid fa-check" style="color: var(--secondary); margin-right: 8px;"></i> <?php echo htmlspecialchars($f); ?></li>
                <?php endforeach; ?>
            </ul>
            
            <div style="margin-top: auto;">
                <?php if ($user && $user['role'] === 'passenger'): ?>
                    <a href="saffir_interactive_dashboard.php?action=buy&plan=<?php echo $planUrlName; ?>&price=<?php echo $plan['price']; ?>&plan_id=<?php echo $plan['id']; ?>" class="btn <?php echo $isFeatured ? 'btn-primary' : 'btn-secondary'; ?>" style="width: 100%;">
                        <i class="fa-solid fa-cart-shopping"></i> Purchase Plan
                    </a>
                <?php elseif ($user): ?>
                    <button class="btn btn-light" style="width: 100%; cursor: not-allowed;" disabled>
                        Passenger Account Required
                    </button>
                <?php else: ?>
                    <a href="metroflow_join_us.php" class="btn btn-primary" style="width: 100%;">
                        Sign In to Purchase
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if ($plan['is_promotion'] && $plan['max_subscriptions'] > 0): ?>
                <div style="margin-top: 12px; text-align: center; font-size: 0.8rem; color: var(--error); font-weight: 600;">
                    <i class="fa-solid fa-fire"></i> Only <?php echo max(0, $plan['max_subscriptions'] - $plan['current_subscriptions']); ?> spots remaining!
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Security Information -->
    <div class="card glass-card" style="padding: 32px; text-align: center; max-width: 800px; margin: 0 auto 40px auto;">
        <h3 style="margin-bottom: 16px; display: flex; align-items: center; justify-content: center; gap: 10px;">
            <i class="fa-solid fa-shield-halved" style="color: var(--secondary);"></i>
            Secure Payments & Wallet Top-up
        </h3>
        <p style="font-size: 0.95rem; color: var(--grey-800); max-width: 600px; margin: 0 auto 20px auto;">
            SAFFIR uses a secure internal digital wallet. Top up your account balance anytime from your passenger portal and purchase passes with a single click. Security is fully compliant with local network safety guidelines.
        </p>
        <div style="display: flex; justify-content: center; gap: 24px; font-size: 1.5rem; color: var(--grey-300);">
            <i class="fa-brands fa-cc-visa"></i>
            <i class="fa-brands fa-cc-mastercard"></i>
            <i class="fa-solid fa-money-bill-transfer"></i>
            <span style="font-size: 0.95rem; font-weight: 700; color: var(--primary); display: inline-flex; align-items: center; border: 1px solid var(--grey-300); padding: 2px 6px; border-radius: 4px;">CIB / SATIM</span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
