<?php
include __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paths.php';
startAccountSession($conn);
requireAdminPage($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Use the order status route to update an order.');
}
?>



<!DOCTYPE html>
<html lang="en" data-type="software" data-motion="on">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="<?= htmlspecialchars(csrfToken()) ?>" />
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <meta name="theme-color" content="#152d21">
    <link rel="icon" href="../assets/images/home-logo.webp">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anton&amp;display=swap">
    <link rel="stylesheet" href="../assets/motion/motion.css">
    <script type="module" src="../assets/motion/motion.js"></script>
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
    <script defer src="../assets/js/admin.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <title>Store admin | Revalue</title>
</head>
<body>
    <a class="skip" href="#workspace">Skip to content</a>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
            <img src="../assets/images/home-logo.webp" alt="" />
            <span class="logo-text">RE-VALUE.PH</span> 
          </div>
            <button class="sidebar-toggle" id="sidebar-toggle" aria-expanded="false" aria-controls="navigation" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav" id="navigation" aria-label="Store admin">
            <button type="button" class="nav-item active" data-section="overview">
                <i class="fas fa-chart-line"></i>
                <span class="nav-text">Overview</span>
                </button>

            <button type="button" class="nav-item" data-section="orders">
                <i class="fas fa-shopping-bag"></i>
                <span class="nav-text">Orders</span>
                </button>

            <button type="button" class="nav-item" data-section="notifications">
                <i class="fas fa-bell"></i>
                <span class="nav-text">Notifications</span>
                </button>

            <button type="button" class="nav-item" data-section="products">
                <i class="fas fa-box"></i>
                <span class="nav-text">Products</span>
                </button>

            <button type="button" class="nav-item" data-section="messaging">
                <i class="fas fa-message"></i>
                <span class="nav-text">Messages</span>
                <!-- <span class="badge">3</span> -->
                </button>

            <button type="button" class="nav-item logout-item" data-section="logout">
                <i class="fas fa-right-from-bracket"></i>
                <span class="nav-text">Log out</span>
                </button>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content" id="workspace" tabindex="-1">
        <!-- Toast Container -->
        <header class="header">
            <div><p class="eyebrow">Store admin</p><h1 id="page-heading">Overview</h1></div>
            <a class="add-product" href="addProduct.php"><span aria-hidden="true">＋</span> Add product</a>
        </header>

        <!-- Overview Section -->
        <section class="content-section active" id="overview">
            <?php
            include __DIR__ . '/../config/db.php';

            // --- Get summary counts ---
            $completedOrders = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE status='Completed'")->fetch_assoc()['total'];
            $pendingOrders = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE status='Pending'")->fetch_assoc()['total'];
            $totalUsers = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];

            // --- Fetch last 25 orders ---
            $orders = $conn->query("
                SELECT o.*, u.Full_name
                FROM orders o
                JOIN users u ON o.user_id = u.id
                ORDER BY o.id DESC
                LIMIT 25
            ");
            ?>

           <!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card completed-card">
        <div class="stat-content">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
            <div class="stat-info">
                <strong class="stat-value"><?= $completedOrders ?></strong>
                <p class="stat-label">Completed orders</p>
            </div>
        </div>
    </div>

    <div class="stat-card pending-card">
        <div class="stat-content">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-info">
                <strong class="stat-value"><?= $pendingOrders ?></strong>
                <p class="stat-label">Pending orders</p>
            </div>
        </div>
    </div>

    <div class="stat-card users-card">
        <div class="stat-content">
            <div class="stat-header">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-info">
                <strong class="stat-value"><?= $totalUsers ?></strong>
                <p class="stat-label">Total users</p>
            </div>
        </div>
    </div>
</div>

            <!-- Recent Orders -->
<!-- Recent Orders -->
<div class="card recent-orders-card">
    <div class="card-header">
        <div class="card-title">
            <h2>Recent orders</h2>
            <a href="#orders" class="view-orders">View all orders →</a>
        </div>
    </div>

    <div class="table-container">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$orders->num_rows): ?><tr><td colspan="6">No orders yet.</td></tr><?php endif; ?>
                <?php while ($row = $orders->fetch_assoc()): ?>
                    <?php
                        // Set badge class based on status
                        $statusClass = match($row['status']) {
                        'Pending' => 'status-pending',
                        'Delivered' => 'status-delivered',
                        'Completed' => 'status-completed',
                        'Cancelled' => 'status-cancelled',
                        default => 'status-other',
                    };
                    ?>
                    <tr>
                        <td>#<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td>
                        <td>
                            <div class="customer-info">
                                <div class="customer-avatar"><?= htmlspecialchars(strtoupper(substr($row['Full_name'], 0, 2))) ?></div>
                                <span><?= htmlspecialchars($row['Full_name']) ?></span>
                            </div>
                        </td>
                        <td><strong>₱<?= number_format($row['total_amount'], 2) ?></strong></td>
                        <td>
    <span class="status-badge <?= $statusClass ?>" data-id="<?= $row['id'] ?>">
        <i class="fas fa-circle"></i>
        <?= htmlspecialchars($row['status']) ?>
    </span>
</td>
                        <td><?= date('M d, Y', strtotime($row['order_date'])) ?></td>
                        <td><?= date('h:i A', strtotime($row['order_date'])) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>


        </section>

        <!-- Orders Section -->
<section class="content-section" id="orders">
    <div class="filters">
        <input type="search" id="order-search" aria-label="Search orders" placeholder="Search orders, customers or products">
        <select id="order-status" aria-label="Order status"><option value="">All statuses</option><option>Pending</option><option>Delivered</option><option>Completed</option><option>Cancelled</option></select>
    </div>
    <p id="no-results" role="status" hidden>No matching orders.</p>

    <div class="card">
        <div class="table-container">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>User Name</th>
                        <th>Address</th>
                        <th>Products</th>
                        <th>Payment</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Order Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    include __DIR__ . '/../config/db.php';

                    // Removed email from SELECT
                    $query = "
                        SELECT 
                            o.id AS order_id,
                            o.total_amount,
                            o.status,
                            o.order_date,
                            o.product_names,
                            o.product_images,
                            o.payment_method,
                            o.payment_proof,
                            u.Full_name AS user_name,
                            u.address AS user_address
                        FROM orders o
                        JOIN users u ON o.user_id = u.id
                        ORDER BY o.order_date DESC
                    ";

                    $orders = $conn->query($query);

                    if ($orders && $orders->num_rows > 0) {
                        while ($order = $orders->fetch_assoc()) {
                            
                            $statusClass = match(strtolower($order['status'])) {
                                'pending' => 'status-pending',
                                'delivered' => 'status-delivered',
                                'completed' => 'status-completed',
                                'cancelled' => 'status-cancelled',
                                'canceled' => 'status-cancelled',
                                default => 'status-other',
                            };

                            $statusText = htmlspecialchars($order['status']);
                            $isCancelled = in_array(strtolower($order['status']), ['cancelled', 'canceled']);

                            $names = json_decode($order['product_names'], true);
                            $images = json_decode($order['product_images'], true);

                            $productHTML = '<div class="product-list">';
                            if (!empty($names) && !empty($images)) {
                                foreach ($names as $idx => $name) {
                                    $img = $images[$idx] ?? '';
                                    $productHTML .= "
                                        <div class='product-item'>
                                            <img src='" . htmlspecialchars(storedImageUrl($img)) . "' alt='" . htmlspecialchars($name) . "'>
                                            <span>" . htmlspecialchars($name) . "</span>
                                        </div>";
                                }
                            }
                            $productHTML .= "</div>";

                            $cancelButton = '';
                            if ($isCancelled) {
                                $cancelButton = "<button class='btn-cancel-order' disabled style='opacity: 0.5; cursor: not-allowed;'>
                                    <i class='fas fa-ban'></i> Cancelled
                                </button>";
                            } elseif ($order['status'] === 'Pending') {
                                $cancelButton = "<button class='btn-cancel-order' data-order-id='{$order['order_id']}' onclick='cancelOrder({$order['order_id']}, this)'>
                                    <i class='fas fa-times-circle'></i> Cancel
                                </button>";
                            }

                            // Payment method cell (clickable for online payments with proof)
                            $paymentMethod = $order['payment_method'] ?? 'Cash on Delivery';
                            $paymentProof  = $order['payment_proof'] ?? null;
                            $paymentCell   = htmlspecialchars($paymentMethod);

                            if (strtolower($paymentMethod) === 'online payment' && !empty($paymentProof)) {
                                $paymentCell = "<button type='button' class='payment-proof-link' data-proof='" . 
                                               htmlspecialchars(storedImageUrl($paymentProof), ENT_QUOTES, 'UTF-8') . 
                                               "' data-method='" . 
                                               htmlspecialchars($paymentMethod, ENT_QUOTES, 'UTF-8') . 
                                               "'>Online Payment</button>";
                            }

                            echo "
                            <tr>
                                <td><strong>#" . str_pad($order['order_id'], 5, '0', STR_PAD_LEFT) . "</strong></td>
                                <td>" . htmlspecialchars($order['user_name']) . "</td>
                                <td><span class='text-muted'>" . htmlspecialchars($order['user_address']) . "</span></td>
                                <td>$productHTML</td>
                                <td>$paymentCell</td>
                                <td><strong>₱" . number_format($order['total_amount'], 2) . "</strong></td>
                                <td>
                                    <span class='status-badge $statusClass' data-id='{$order['order_id']}'>
                                        <i class='fas fa-circle'></i> $statusText
                                    </span>
                                </td>
                                <td>" . date('M d, Y h:i A', strtotime($order['order_date'])) . "</td>
                                <td>$cancelButton</td>
                            </tr>";
                        }
                    } else {
                        echo "<tr><td colspan='9' class='text-center'>No orders found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Toast Elements -->
<div class="toast-overlay" id="toastOverlay"></div>
<div class="toast-container" id="toastContainer" role="dialog" aria-label="Store action" aria-live="polite"></div>

<!-- Payment Proof Modal -->
<div id="payment-proof-modal" class="notification-preview-modal" aria-hidden="true">
    <div class="notification-preview-dialog" role="dialog" aria-modal="true">
        <button type="button" class="notification-preview-close" id="payment-proof-close" aria-label="Close proof preview">&times;</button>
        <div class="notification-preview-header">
            <h3 id="payment-proof-title">Proof of Payment</h3>
            <p class="notification-preview-subtitle">Uploaded GCash receipt</p>
        </div>
        <div class="notification-preview-gallery" id="payment-proof-gallery">
            <img id="payment-proof-image" src="" alt="Proof of payment" class="notif-image" />
        </div>
    </div>
</div>

<!-- JS for Toast System and Order Status Updates -->
<script>
    // Define Toast System
    const Toast = {
        container: null,
        overlay: null,

        init() {
            this.container = document.getElementById('toastContainer');
            this.overlay = document.getElementById('toastOverlay');
            
            if (this.overlay) {
                this.overlay.addEventListener('click', () => this.hide());
            }
        },

        show(options) {
            const { type = 'info', title, message, actions = [] } = options;
            if (!this.container.classList.contains('show')) this.trigger = document.activeElement;
            this.container.innerHTML = '';

            const card = document.createElement('div');
            card.className = `toast-card ${type}`;

            const icons = {
                warning: '<i class="fas fa-exclamation-triangle"></i>',
                success: '<i class="fas fa-check-circle"></i>',
                error: '<i class="fas fa-times-circle"></i>',
                info: '<i class="fas fa-info-circle"></i>'
            };

            card.innerHTML = `
                <div class="toast-icon">${icons[type]}</div>
                ${title ? `<h2 class="toast-title">${title}</h2>` : ''}
                ${message ? `<p class="toast-message">${message}</p>` : ''}
                ${actions.length > 0 ? `
                    <div class="toast-actions">
                        ${actions.map((action, index) => `
                            <button class="toast-btn toast-btn-${action.style}" data-action="${index}">
                                ${action.label}
                            </button>
                        `).join('')}
                    </div>
                ` : ''}
            `;

            this.container.appendChild(card);

            actions.forEach((action, index) => {
                const btn = card.querySelector(`[data-action="${index}"]`);
                if (btn) btn.addEventListener('click', () => action.onClick && action.onClick());
            });

            document.body.style.overflow = 'hidden';

            setTimeout(() => {
                this.overlay.classList.add('show');
                this.container.classList.add('show');
                card.querySelector('button')?.focus();
            }, 10);
        },

        hide() {
            this.overlay.classList.remove('show');
            this.container.classList.remove('show');
            this.trigger?.focus({ preventScroll: true });
            document.body.style.overflow = '';
        },

        showLoading(message = 'Loading...') {
            this.container.innerHTML = `
                <div class="toast-card">
                    <div class="toast-loading">
                        <div class="toast-spinner"></div>
                        <span style="color: var(--muted-foreground); font-size: 1rem;">${message}</span>
                    </div>
                </div>
            `;
            
            document.body.style.overflow = 'hidden';
            
            setTimeout(() => {
                this.overlay.classList.add('show');
                this.container.classList.add('show');
            }, 10);
        },

        showSuccess(title, message, duration = 2000) {
            this.show({ type: 'success', title, message });
            if (duration) {
                setTimeout(() => this.hide(), duration);
            }
        },

        showSuccessWithLoading(title, message) {
            this.container.innerHTML = '';
            
            const card = document.createElement('div');
            card.className = 'toast-card success';
            card.innerHTML = `
                <div class="toast-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2 class="toast-title">${title}</h2>
                <p class="toast-message">${message}</p>
                <div class="toast-loading-bar">
                    <div class="toast-loading-progress"></div>
                </div>
            `;
            
            this.container.appendChild(card);
            
            document.body.style.overflow = 'hidden';
            
            setTimeout(() => {
                this.overlay.classList.add('show');
                this.container.classList.add('show');
            }, 10);
        }
    };

    async function requestOrderStatus(orderId, action) {
        const response = await fetch('../orders/status.php', {
            method: 'POST',
            body: new URLSearchParams({
                order_id: orderId,
                action,
                csrf_token: document.querySelector('meta[name="csrf-token"]').content
            })
        });
        return response.json();
    }

    function updateRecentOrders(orderId, newStatus) {
            const recentBadge = document.querySelector(`.recent-orders-card .status-badge[data-id='${orderId}']`);
            if (recentBadge) {
                recentBadge.innerHTML = `<i class='fas fa-circle'></i> ${newStatus}`;
                recentBadge.classList.remove("status-pending", "status-delivered", "status-completed", "status-cancelled", "status-other");
                
                let statusClass = "status-other";
                if (newStatus === "Delivered") {
                    statusClass = "status-delivered";
                } else if (newStatus === "Completed") {
                    statusClass = "status-completed";
                } else if (newStatus === "Cancelled" || newStatus === "Canceled") {
                    statusClass = "status-cancelled";
                } else if (newStatus === "Pending") {
                    statusClass = "status-pending";
                }
                
                recentBadge.classList.add(statusClass);
                recentBadge.style.cursor = "default";
            }
    }

    // Initialize when DOM is ready
    document.addEventListener("DOMContentLoaded", function() {
        Toast.init();

        // Handle Pending Badge Clicks
        document.querySelectorAll("#orders .status-badge.status-pending").forEach(badge => {
            const handleClick = function() {
                if (!this.classList.contains('status-pending')) return;
                const orderId = this.getAttribute("data-id");
                const badgeElement = this;

                // Show confirmation toast
                Toast.show({
                    type: 'info',
                    title: 'Update Order Status',
                    message: 'Mark this order as Delivered?',
                    actions: [
                        {
                            label: 'Cancel',
                            style: 'secondary',
                            onClick: () => Toast.hide()
                        },
                        {
                            label: 'Mark as Delivered',
                            style: 'primary',
                            onClick: () => {
                                // Show loading
                                Toast.showLoading('Updating order status...');

                                requestOrderStatus(orderId, 'deliver')
                                .then(response => {
                                    if (response.success) {
                                        // Show success with inline loading
                                        Toast.showSuccessWithLoading(
                                            'Order Updated Successfully',
                                            'Status has been changed to Delivered'
                                        );

                                        // Update badge after showing success
                                        setTimeout(() => {
                                            badgeElement.innerHTML = "<i class='fas fa-circle'></i> Delivered";
                                            decrementPending();
                                            badgeElement.classList.remove("status-pending");
                                            badgeElement.classList.add("status-delivered");
                                            badgeElement.style.cursor = "default";

                                            // Remove click listener
                                            badgeElement.removeEventListener("click", handleClick);
                                            document.querySelector(`#orders .btn-cancel-order[data-order-id='${orderId}']`)?.remove();

                                            updateRecentOrders(orderId, "Delivered");

                                            // Auto-hide toast after 3 seconds
                                            setTimeout(() => Toast.hide(), 3000);
                                        }, 500);
                                    } else {
                                        // Show error toast
                                        Toast.show({
                                            type: 'error',
                                            title: 'Update Failed',
                                            message: 'Error updating order status. Please try again.',
                                            actions: [
                                                {
                                                    label: 'Close',
                                                    style: 'secondary',
                                                    onClick: () => Toast.hide()
                                                }
                                            ]
                                        });
                                    }
                                })
                                .catch(err => {
                                    console.error(err);
                                    
                                    // Show error toast
                                    Toast.show({
                                        type: 'error',
                                        title: 'Connection Error',
                                        message: 'Error connecting to server. Please check your connection.',
                                        actions: [
                                            {
                                                label: 'Close',
                                                style: 'secondary',
                                                onClick: () => Toast.hide()
                                            }
                                        ]
                                    });
                                });
                            }
                        }
                    ]
                });
            };

            badge.addEventListener("click", handleClick);
        });

        // Payment proof modal logic for Online Payment
        const proofModal   = document.getElementById('payment-proof-modal');
        const proofImage   = document.getElementById('payment-proof-image');
        const proofClose   = document.getElementById('payment-proof-close');

        let proofTrigger;
        function openProofModal(src) {
            proofTrigger = document.activeElement;
            if (!proofModal || !proofImage) return;
            proofImage.src = src;
            proofModal.setAttribute('aria-hidden', 'false');
            proofModal.style.display = 'flex';
            document.getElementById('payment-proof-close').focus();
            document.body.style.overflow = 'hidden';
        }

        function closeProofModal() {
            if (!proofModal || !proofImage) return;
            proofModal.setAttribute('aria-hidden', 'true');
            proofModal.style.display = 'none';
            proofTrigger?.focus();
            proofImage.src = '';
            document.body.style.overflow = '';
        }

        if (proofClose) {
            proofClose.addEventListener('click', closeProofModal);
        }

        if (proofModal) {
            proofModal.addEventListener('click', function(e) {
                if (e.target === proofModal) {
                    closeProofModal();
                }
            });
        }

        document.querySelectorAll('.payment-proof-link').forEach(btn => {
            btn.addEventListener('click', function() {
                const src = this.getAttribute('data-proof');
                if (src) openProofModal(src);
            });
        });
    });

    // Cancel Order Function
    function cancelOrder(orderId, buttonElement) {
        // Show confirmation toast
        Toast.show({
            type: 'warning',
            title: 'Cancel Order',
            message: `Are you sure you want to cancel order #${String(orderId).padStart(5, '0')}? This action cannot be undone.`,
            actions: [
                {
                    label: 'No',
                    style: 'secondary',
                    onClick: () => Toast.hide()
                },
                {
                    label: 'Yes, Cancel Order',
                    style: 'primary',
                    onClick: () => {
                        // Show loading
                        Toast.showLoading('Cancelling order...');

                        requestOrderStatus(orderId, 'cancel')
                        .then(response => {
                            if (response.success) {
                                // Show success with inline loading
                                Toast.showSuccessWithLoading(
                                    'Order Cancelled',
                                    `Order #${String(orderId).padStart(5, '0')} has been cancelled successfully`
                                );

                                    setTimeout(() => {
                                                        Toast.hide();
                                                    }, 3000);

                                // Update UI after showing success
                                setTimeout(() => {
                                    // Update status badge
                                    const statusBadge = document.querySelector(`#orders .status-badge[data-id='${orderId}']`);
                                    if (statusBadge) {
                                        statusBadge.innerHTML = "<i class='fas fa-circle'></i> Cancelled";
                                        if (statusBadge.classList.contains("status-pending")) decrementPending();
                                        statusBadge.classList.remove("status-pending", "status-delivered", "status-completed", "status-other");
                                        statusBadge.classList.add("status-cancelled");
                                        statusBadge.style.cursor = "default";
                                    }

                                    // Update cancel button
                                    if (buttonElement) {
                                        buttonElement.disabled = true;
                                        buttonElement.style.opacity = '0.5';
                                        buttonElement.style.cursor = 'not-allowed';
                                        buttonElement.innerHTML = "<i class='fas fa-ban'></i> Cancelled";
                                        buttonElement.onclick = null;
                                    }

                                    // Update recent orders if exists
                                    updateRecentOrders(orderId, "Cancelled");

                                    // Auto-hide toast after 3 seconds
                                    setTimeout(() => Toast.hide(), 3000);
                                }, 500);
                            } else {
                                // Show error toast
                                Toast.show({
                                    type: 'error',
                                    title: 'Cancellation Failed',
                                    message: 'Error cancelling order. Refresh the page and try again.',
                                    actions: [
                                        {
                                            label: 'Close',
                                            style: 'secondary',
                                            onClick: () => Toast.hide()
                                        }
                                    ]
                                });
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            
                            // Show error toast
                            Toast.show({
                                type: 'error',
                                title: 'Connection Error',
                                message: 'Error connecting to server. Please check your connection.',
                                actions: [
                                    {
                                        label: 'Close',
                                        style: 'secondary',
                                        onClick: () => Toast.hide()
                                    }
                                ]
                            });
                        });
                    }
                }
            ]
        });
    }

    function handleLogout() {
        Toast.show({
            type: 'warning',
            title: 'Log out of Revalue?',
            actions: [
                { label: 'Stay signed in', style: 'secondary', onClick: () => Toast.hide() },
                { label: 'Log out', style: 'primary', onClick: () => location.assign('../account/logout.php') }
            ]
        });
    }
</script>




        <!-- Notifications Section -->
<!-- Notifications Section -->
<section class="content-section" id="notifications">
    <div class="section-header">
        
        <p class="section-subtitle">Orders customers have marked as received.</p>
    </div>

    <?php
    include __DIR__ . '/../config/db.php';

    $notificationStmt = $conn->prepare("
        SELECT 
            o.id,
            o.user_id,
            o.total_amount,
            o.order_date,
            o.status,
            o.product_names,
            o.product_images,
            o.product_sizes,
            o.proof_of_delivery,
            u.Full_name
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.status = 'Completed'
        ORDER BY o.order_date DESC
        LIMIT 12
    ");
    $notificationStmt->execute();
    $notifications = $notificationStmt->get_result();
    ?>

    <div class="notification-grid">
        <?php if ($notifications && $notifications->num_rows > 0): ?>
            <?php while ($notification = $notifications->fetch_assoc()): ?>
                <?php
                // Decode JSON fields
                $items = json_decode($notification['product_names'], true) ?: [];
                $images = json_decode($notification['product_images'], true) ?: [];
                $sizes = json_decode($notification['product_sizes'] ?? '[]', true) ?: [];

                // Determine preview image: proof_of_delivery > first product image > placeholder
                $previewImage = !empty($notification['proof_of_delivery'])
                    ? $notification['proof_of_delivery']
                    : ($images[0] ?? null);

                // Prepare item chips
                $itemChips = [];
                foreach ($items as $index => $itemName) {
                    $label = htmlspecialchars($itemName, ENT_QUOTES, 'UTF-8');
                    if (!empty($sizes[$index])) {
                        $label .= ' · Size ' . htmlspecialchars($sizes[$index], ENT_QUOTES, 'UTF-8');
                    }
                    $itemChips[] = $label;
                }
                $chipDisplay = array_slice($itemChips, 0, 3);

                // Encode for data attributes
                $encodedImages = htmlspecialchars(json_encode(array_map('storedImageUrl', $images), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                $encodedItems = htmlspecialchars(json_encode($items, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                ?>
                
                <article class="notification-card-clean">
                    <!-- Image Section -->
                    <div class="notif-image-section">
                        <?php if ($previewImage): ?>
                            <img src="<?php echo htmlspecialchars(storedImageUrl($previewImage), ENT_QUOTES, 'UTF-8'); ?>" 
                                 alt="Order preview" 
                                 class="notif-image" 
                                 loading="lazy" />
                        <?php else: ?>
                            <div class="notif-image-placeholder">
                                <i class="fas fa-image"></i>
                            </div>
                        <?php endif; ?>

                       
                    </div>


  



                    <!-- Content Section -->
                    <div class="notif-content-section">
                        <div class="notif-header">
                            <div>
                                <h3 class="notif-order-id">Order #<?php echo str_pad($notification['id'], 5, '0', STR_PAD_LEFT); ?></h3>
                                <p class="notif-customer"><?php echo htmlspecialchars($notification['Full_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                            <span class="notif-status-badge">
                                <i class="fas fa-check-circle"></i>
                            </span>
                        </div>

                        <div class="notif-items">
                            <?php if (!empty($chipDisplay)): ?>
                                <?php foreach (array_slice($chipDisplay, 0, 2) as $chip): ?>
                                    <span class="notif-item-tag"><?php echo $chip; ?></span>
                                <?php endforeach; ?>
                                <?php if (count($items) > 2): ?>
                                    <span class="notif-item-more">+<?php echo count($items) - 2; ?> more</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="notif-footer">
                            <div class="notif-info">
                                <span class="notif-amount">₱<?php echo number_format((float) $notification['total_amount'], 2); ?></span>
                                <span class="notif-date"><?php echo date('M d, Y', strtotime($notification['order_date'])); ?></span>
                            </div>
                           
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="notification-empty">
                <i class="fas fa-bell-slash"></i>
                <h3>No notifications yet</h3>
                <p>Completed orders will appear here once customers confirm receipt.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php
    if (isset($notificationStmt)) $notificationStmt->close();
    if (isset($conn)) $conn->close();
    ?>
</section>


<style>

</style>
        <div id="notification-preview-modal" class="notification-preview-modal" aria-hidden="true">
            <div class="notification-preview-dialog" role="dialog" aria-modal="true">
                <button type="button" class="notification-preview-close" aria-label="Close preview">&times;</button>
                <div class="notification-preview-header">
                    <h3 id="notification-preview-title">Order Photos</h3>
                    <p class="notification-preview-subtitle"></p>
                </div>
                <div class="notification-preview-gallery" id="notification-preview-gallery"></div>
                <div class="notification-preview-empty" id="notification-preview-empty">
                    <i class="fas fa-image"></i>
                    <p>No confirmation photos were provided for this order.</p>
                </div>
            </div>
        </div>

        <!-- Products Section -->
        <section class="content-section" id="products">
            

            <?php
            include __DIR__ . '/../config/db.php';
            $result = $conn->query("SELECT * FROM inventory ORDER BY id DESC");

            if ($result->num_rows > 0) {
                echo "<div class='products-grid'>";

                while ($row = $result->fetch_assoc()) {
                    echo "<div class='product-card'>";
                    echo "<div class='product-image-container'>";
                    echo "<img src='" . htmlspecialchars(storedImageUrl($row['image'])) . "' alt='" . htmlspecialchars($row['name']) . "' class='product-image' loading='lazy'>";
                    echo "<div class='product-overlay'>";
                    echo "<a href='editProduct.php?id=" . $row['id'] . "' class='overlay-btn' aria-label='Edit product'><i class='fas fa-edit'></i></a>";
                    echo "<a href='javascript:void(0);' onclick='showDeleteModal(" . $row['id'] . ")' class='overlay-btn danger' aria-label='Delete product'><i class='fas fa-trash'></i></a>";
                    echo "</div>";
                    echo "</div>";
                    echo "<div class='product-details'>";
                    echo "<h3 class='product-name'>" . htmlspecialchars($row['name']) . "</h3>";
                    echo "<div class='product-meta'>";
                    echo "<span class='product-category'><i class='fas fa-tag'></i> " . htmlspecialchars($row['category']) . "</span>";
                    echo "<span class='product-size'><i class='fas fa-ruler'></i> " . htmlspecialchars($row['size']) . "</span>";
                    echo "</div>";
                    echo "<div class='product-price'>₱" . number_format($row['price']) . "</div>";
                    echo "</div>";
                    echo "</div>";
                }

                echo "</div>";
            } else {
                echo "<div class='empty-state'>";
                echo "<i class='fas fa-box-open'></i>";
                echo "<p>No products found.</p>";
                
                echo "</div>";
            }
            $conn->close();
            ?>
        </section>


       <style>
.notification-toast-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

.notification-toast {
    background: white;
    padding: 16px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    margin-bottom: 10px;
    min-width: 300px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: toastSlideIn 0.3s ease-out;
}

.notification-toast.toast-success {
    border-left: 4px solid #22c55e;
}

.notification-toast.toast-error {
    border-left: 4px solid #ef4444;
}

.notification-toast.toast-warning {
    border-left: 4px solid #f59e0b;
}

.notification-toast-icon {
    font-size: 20px;
}

.notification-toast.toast-success .notification-toast-icon {
    color: #22c55e;
}

.notification-toast.toast-error .notification-toast-icon {
    color: #ef4444;
}

.notification-toast.toast-warning .notification-toast-icon {
    color: #f59e0b;
}

.notification-toast-content {
    flex: 1;
}

.notification-toast-title {
    font-weight: 600;
    margin-bottom: 4px;
}

.notification-toast-message {
    font-size: 14px;
    color: #6b7280;
}

.notification-toast-close {
    background: none;
    border: none;
    font-size: 20px;
    color: #9ca3af;
    cursor: pointer;
    padding: 0;
    line-height: 1;
}

@keyframes toastSlideIn {
    from {
        transform: translateX(400px);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.delete-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9998;
    align-items: center;
    justify-content: center;
}

.delete-modal-overlay.active {
    display: flex;
}

.delete-modal {
    background: white;
    border-radius: 12px;
    padding: 24px;
    max-width: 400px;
    width: 90%;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.delete-modal-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
}

.delete-modal-icon {
    font-size: 24px;
    color: #ef4444;
}

.delete-modal-title {
    font-size: 18px;
    font-weight: 600;
    margin: 0;
}

.delete-modal-body {
    color: #6b7280;
    margin-bottom: 24px;
}

.delete-modal-footer {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
}

.delete-modal-btn {
    padding: 8px 16px;
    border-radius: 6px;
    border: none;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}

.delete-modal-btn-cancel {
    background: #f3f4f6;
    color: #374151;
}

.delete-modal-btn-cancel:hover {
    background: #e5e7eb;
}

.delete-modal-btn-confirm {
    background: #ef4444;
    color: white;
}

.delete-modal-btn-confirm:hover {
    background: #dc2626;
}
</style>

<!-- Add this HTML before closing </body> tag -->
<div class="notification-toast-container" id="notificationToastContainer" role="status"></div>

<div class="delete-modal-overlay" id="deleteModal">
    <div class="delete-modal" role="dialog" aria-modal="true" aria-label="Delete product">
        <div class="delete-modal-header">
            <i class="fas fa-exclamation-triangle delete-modal-icon"></i>
            <h3 class="delete-modal-title">Delete Product</h3>
        </div>
        <div class="delete-modal-body">
            Are you sure you want to delete this product? This action cannot be undone.
        </div>
        <div class="delete-modal-footer">
            <button class="delete-modal-btn delete-modal-btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <form action="deleteProduct.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <input type="hidden" name="id" id="deleteProductId">
                <button type="submit" class="delete-modal-btn delete-modal-btn-confirm">Delete</button>
            </form>
        </div>
    </div>
</div>

<!-- Add this JavaScript before closing </body> tag -->
<script>
function showProductDeleteToast(title, message, type = 'success') {
    const container = document.getElementById('notificationToastContainer');
    const toast = document.createElement('div');
    toast.className = `notification-toast toast-${type}`;
    
    const iconMap = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-circle'
    };
    
    toast.innerHTML = `
        <i class="fas ${iconMap[type]} notification-toast-icon"></i>
        <div class="notification-toast-content">
            <div class="notification-toast-title">${title}</div>
            <div class="notification-toast-message">${message}</div>
        </div>
        <button class="notification-toast-close" aria-label="Dismiss" onclick="this.parentElement.remove()">×</button>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'toastSlideIn 0.3s ease-out reverse';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

let deleteTrigger;
function showDeleteModal(productId) {
    deleteTrigger = document.activeElement;
    document.getElementById('deleteProductId').value = productId;
    document.getElementById('deleteModal').classList.add('active');
    document.querySelector('.delete-modal-btn-cancel').focus();
}

function closeDeleteModal() {
    document.getElementById('deleteProductId').value = '';
    document.getElementById('deleteModal').classList.remove('active');
    deleteTrigger?.focus();
}

// Check for success/error messages from URL parameters
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('deleted') === 'success') {
    showProductDeleteToast('Success', 'Product deleted successfully', 'success');
    // Clean URL
    window.history.replaceState({}, document.title, window.location.pathname + '#products');
} else if (urlParams.get('deleted') === 'error') {
    showProductDeleteToast('Error', 'Failed to delete product', 'error');
    window.history.replaceState({}, document.title, window.location.pathname + '#products');
}
</script>

        <!-- Messages Section -->
        <section class="content-section" id="messaging">
           

            <div class="dm-container">
                <aside class="dm-sidebar">
                    <div class="dm-sidebar-header">
                        <h3>Conversations</h3>
                      
                    </div>
                    
                    <div id="dm-user-list" class="dm-user-list">
                        <div class="dm-loading">
                            <i class="fas fa-spinner fa-spin"></i>
                            <span>Loading conversations...</span>
                        </div>
                    </div>
                </aside>
                
                <section class="dm-chat">
                    <div id="dm-header" class="dm-chat-header">
                        <div class="chat-header-content">
                            <i class="fas fa-message"></i>
                            <span>Select a conversation</span>
                        </div>
                    </div>
                    <div id="dm-box" role="log" aria-label="Messages" class="dm-box">
                        <div class="dm-empty-state">
                            <i class="fas fa-comments"></i>
                            <p>Select a user to start messaging</p>
                        </div>
                    </div>
                    <form id="dm-form" class="dm-form">
                        <div class="dm-input-container">
                            <input id="dm-input" class="dm-input" aria-label="Message" disabled type="text" placeholder="Type your message..." autocomplete="off" />
                            <button type="submit" class="dm-send" aria-label="Send message" disabled>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </section>
    </main>

   

    <!-- Messaging Logic -->
    <script>
    (function(){
        const listEl = document.getElementById('dm-user-list');
        const boxEl = document.getElementById('dm-box');
        const headerEl = document.getElementById('dm-header');
        const formEl = document.getElementById('dm-form');
        const inputEl = document.getElementById('dm-input');
        if(!listEl || !boxEl || !headerEl || !formEl || !inputEl) return;

        let partnerId = 0;
        let lastId = 0;

        function appendMsg(m){
            const div = document.createElement('div');
            const isReceived = (m.sender_id === partnerId);
            div.className = isReceived ? 'message received' : 'message sent';
            div.textContent = m.body;
            boxEl.appendChild(div);
            boxEl.scrollTop = boxEl.scrollHeight;
        }

        const drafts = new Map();
        function fetchUsers(){
            listEl.innerHTML = '<div class="dm-loading"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            fetch('../chat/chat_users.php').then(r=>r.json()).then(data=>{
                if(!data.success){ 
                    listEl.innerHTML = '<div class="dm-error"><i class="fas fa-exclamation-circle"></i> Failed to load users</div>'; 
                    return; 
                }
                listEl.innerHTML = '';
                if(!data.users.length){ 
                    listEl.innerHTML = '<div class="dm-empty"><i class="fas fa-user-slash"></i> No users yet</div>'; 
                    return; 
                }
                data.users.forEach(u=>{
                    const item = document.createElement('button');
                    item.className = 'dm-user-item';
                    item.innerHTML = `
                        <div class="user-avatar"></div>
                        <div class="user-info">
                            <div class="user-name"></div>
                            
                        </div>
                    `;
                    const name = u.name || u.email;
                    item.querySelector('.user-avatar').textContent = name.substring(0, 2).toUpperCase();
                    item.querySelector('.user-name').textContent = name;
                    item.addEventListener('click', ()=>{
                        document.querySelectorAll('.dm-user-item').forEach(el => el.classList.remove('active'));
                        item.classList.add('active');
                        drafts.set(partnerId, inputEl.value);
                        partnerId = Number(u.id);
                        inputEl.disabled = false;
                        formEl.querySelector("button").disabled = false;
                        inputEl.value = drafts.get(partnerId) || "";
                        lastId = 0;
                        headerEl.innerHTML = `
                            <div class="chat-header-content">
                                <div class="user-avatar"></div>
                                <div class="user-info">
                                    <div class="user-name"></div>
                                    
                                </div>
                            </div>
                        `;
                        headerEl.querySelector('.user-avatar').textContent = name.substring(0, 2).toUpperCase();
                        headerEl.querySelector('.user-name').textContent = name;
                        boxEl.innerHTML = '';
                        fetchMessages();
                    });
                    listEl.appendChild(item);
                });
            }).catch(() => {
                listEl.innerHTML = '<button class="dm-user-item">Couldn’t load users. Try again</button>';
                listEl.firstElementChild.onclick = fetchUsers;
            });
        }

        function fetchMessages(){
            if(!partnerId || document.hidden || !document.querySelector('#messaging.active')) return;
            const requestedPartner = partnerId;
            fetch('../chat/chat_fetch.php?partner=' + requestedPartner + '&since=' + lastId)
                .then(r=>r.json())
                .then(data=>{
                    if(data.success && requestedPartner === partnerId){
                        data.messages.forEach(m=>{
                            if (m.id > lastId) {
                                appendMsg(m);
                                lastId = m.id;
                            }
                        });
                    }
                }).catch(() => {
                    if (requestedPartner === partnerId) headerEl.title = 'Connection interrupted. Retrying…';
                });
        }

        formEl.addEventListener('submit', function(e){
            e.preventDefault();
            if(!partnerId) return;
            const v = inputEl.value.trim();
            if(!v || !partnerId || inputEl.readOnly) return;
            const fd = new FormData();
            fd.append('message', v);
            fd.append('to', partnerId);
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
            const recipient = partnerId;
            inputEl.readOnly = true;
            listEl.inert = true;
            fetch('../chat/chat_send.php', { method:'POST', body: fd })
                .then(r=>r.json())
                .then(data => {
                    if (!data.success) throw new Error();
                    if (recipient === partnerId) inputEl.value = '';
                    fetchMessages();
                })
                .catch(() => showProductDeleteToast('Message not sent', 'Check your connection and try again.', 'error'))
                .finally(() => { inputEl.readOnly = false; listEl.inert = false; });
        });

        const inbox = document.getElementById('messaging');
        function loadInbox() {
            if (inbox.classList.contains('active') && !listEl.dataset.loaded) {
                listEl.dataset.loaded = 'true';
                fetchUsers();
            }
        }
        new MutationObserver(loadInbox).observe(inbox, { attributes: true, attributeFilter: ['class'] });
        loadInbox();
        setInterval(fetchMessages, 3000);
    })();
    </script>

</body>
</html>
