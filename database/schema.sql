-- Revalue schema and sample product inventory.

SET NAMES utf8mb4;

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `size` varchar(10) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `size` varchar(3) NOT NULL,
  `price` int(12) NOT NULL,
  condition_grade varchar(12) DEFAULT NULL,
  wear_notes varchar(500) DEFAULT NULL,
  chest_width decimal(4,1) DEFAULT NULL,
  back_length decimal(4,1) DEFAULT NULL,
  sleeve_length decimal(4,1) DEFAULT NULL,
  waist_width decimal(4,1) DEFAULT NULL,
  rise decimal(4,1) DEFAULT NULL,
  inseam decimal(4,1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `sender_name` varchar(255) DEFAULT NULL,
  `receiver_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `payment_method` varchar(50) NOT NULL DEFAULT 'Cash on Delivery',
  `payment_proof` varchar(255) DEFAULT NULL,
  `product_names` text NOT NULL,
  `product_images` text NOT NULL,
  `product_sizes` text NOT NULL,
  `product_prices` text NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `proof_of_delivery` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `size` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(12) NOT NULL,
  `Full_name` varchar(25) NOT NULL,
  `E_mail` varchar(25) NOT NULL,
  `Pass` varchar(255) NOT NULL,
  `F_name` varchar(255) NOT NULL,
  `L_name` varchar(255) NOT NULL,
  `number` varchar(16) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `address2` varchar(255) DEFAULT NULL,
  `address3` varchar(255) DEFAULT NULL,
  `country` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `password_reset_hash` binary(32) DEFAULT NULL,
  `password_reset_requested_at` datetime DEFAULT NULL,
  `password_reset_version` int unsigned NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `created_at` (`created_at`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `E_mail` (`E_mail`);

ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(12) NOT NULL AUTO_INCREMENT;

ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_inventory` FOREIGN KEY (`product_id`) REFERENCES `inventory` (`id`) ON DELETE SET NULL;

INSERT INTO `inventory` (`id`, `name`, `image`, `category`, `size`, `price`) VALUES
(106, 'H&M Rap tee design', 'uploads/1763367613_H&M Rap tee design.jpg', 'modern', 'M', 350),
(107, 'Xlarge', 'uploads/1763367642_Xlarge.jpg', 'modern', 'L', 300),
(108, 'Xlarge Camou', 'uploads/1763368334_Xlarge Camou.jpg', 'vintage', 'XS', 400),
(109, 'Nautica', 'uploads/1763368360_Nautica.jpg', 'modern', 'XXL', 500),
(110, 'Kirsh x CareBears', 'uploads/1763368376_Kirsh x CareBears.jpg', 'modern', 'L', 499),
(114, 'Osit x 2012 tee', 'uploads/1763368611_1762090113_aifaceswap-27cc681a669c10471816057f6d08f8c7.jpg', 'vintage', 'M', 899),
(121, 'Wrangler Jorts', 'uploads/1763380895_468323912_17993102120718176_133498590810238816_n (1).jpg', 'pants', 'M', 399),
(122, 'Y2k Akademiks', 'uploads/1763380936_468148318_17993101886718176_639268249709211523_n (1).jpg', 'pants', 'L', 499),
(123, 'Ed Hardy Vintage', 'uploads/1763380986_468226359_17993101595718176_2246143113314232243_n (1).jpg', 'pants', 'S', 499),
(124, 'Textured Checkered Pants', 'uploads/1763381023_468264107_17993101148718176_3244216587281009698_n (1).jpg', 'pants', 'L', 299),
(125, 'Snake Print', 'uploads/1763381119_468123337_17993098280718176_6574339883731623371_n.jpg', 'pants', 'M', 399),
(126, 'Real Tree Cargo Pants', 'uploads/1763381161_468323913_17993096864718176_6873498347753779191_n.jpg', 'pants', 'XL', 599),
(127, 'Vtg Empyre Black', 'uploads/1763381212_466576827_17991823970718176_27312847498163817_n (1).jpg', 'pants', 'L', 699),
(128, 'The Haunted Mask Goosebumps', 'uploads/1763381260_466942956_17991824048718176_2126332151584878452_n (1).jpg', 'modern', 'L', 499),
(129, 'Cavempt portrait print', 'uploads/1763381298_466896888_17991823895718176_6324796329203580808_n (1).jpg', 'modern', 'XL', 299),
(130, 'Horror Movie Poster', 'uploads/1763381350_466730130_17991824051718176_724116604996009720_n.jpg', 'modern', 'M', 299),
(131, 'Fendi Box Logo', 'uploads/1763381480_466914480_17991822077718176_7326504328740451812_n.jpg', 'jackets', 'XL', 599);

CREATE TABLE IF NOT EXISTS store_settings (
  id tinyint unsigned NOT NULL PRIMARY KEY,
  demo_mode tinyint unsigned NOT NULL DEFAULT 1,
  revision int unsigned NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO store_settings (id, demo_mode, revision)
VALUES (1, 1, 1) ON DUPLICATE KEY UPDATE id = 1;
