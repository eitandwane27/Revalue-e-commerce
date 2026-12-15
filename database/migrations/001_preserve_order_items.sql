-- Run once on databases imported from the original November 18 export.
ALTER TABLE `order_items`
  DROP FOREIGN KEY `order_items_ibfk_2`,
  MODIFY `product_id` int(11) DEFAULT NULL,
  ADD CONSTRAINT `order_items_ibfk_inventory` FOREIGN KEY (`product_id`) REFERENCES `inventory` (`id`) ON DELETE SET NULL;
