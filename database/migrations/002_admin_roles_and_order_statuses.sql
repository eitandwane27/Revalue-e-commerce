ALTER TABLE `users`
    ADD COLUMN `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer';

UPDATE `orders`
SET `status` = CASE LOWER(TRIM(`status`))
    WHEN 'pending' THEN 'Pending'
    WHEN 'delivered' THEN 'Delivered'
    WHEN 'received' THEN 'Completed'
    WHEN 'completed' THEN 'Completed'
    WHEN 'canceled' THEN 'Cancelled'
    WHEN 'cancelled' THEN 'Cancelled'
END
WHERE LOWER(TRIM(`status`)) IN ('pending', 'delivered', 'received', 'completed', 'canceled', 'cancelled');
