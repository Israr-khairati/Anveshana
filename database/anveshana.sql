-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 22, 2025 at 05:03 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `anveshana`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `travel_date` date NOT NULL,
  `people` int(11) NOT NULL,
  `destination_id` int(11) DEFAULT NULL,
  `destination_name` varchar(100) DEFAULT NULL,
  `package_id` int(11) DEFAULT NULL,
  `package_name` varchar(100) DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `destinations`
--

CREATE TABLE `destinations` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `highlight` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `gallery_images` text DEFAULT NULL,
  `region` varchar(255) DEFAULT NULL,
  `travel_type` varchar(255) DEFAULT NULL,
  `best_season` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `destinations`
--

INSERT INTO `destinations` (`id`, `name`, `highlight`, `description`, `cover_image`, `gallery_images`, `region`, `travel_type`, `best_season`) VALUES
(1, 'Delhi', 'Discover India\'s historic capital - where ancient monuments meet modern metropolis', 'Delhi, the capital city of India, is a vibrant metropolis blending ancient heritage with modernity. Rich in history and culture, Delhi has been the seat of powerful empires, including the Mughals and British Raj. It is home to several iconic monuments like the Red Fort, Qutub Minar, India Gate, and Humayun’s Tomb. The city is divided into two distinct parts: Old Delhi, with its bustling bazaars, narrow lanes, and historical landmarks; and New Delhi, a planned area designed by the British, featuring wide avenues, government buildings, and embassies.\r\n\r\nDelhi is not just a political capital but also a cultural and educational hub. It hosts diverse communities, religions, and cuisines, making it a true reflection of India’s unity in diversity. Chandni Chowk, one of the oldest markets, offers an authentic taste of Delhi’s street food and traditional shopping experience. The city also boasts modern infrastructure with metro connectivity, shopping malls, high-rise buildings, and growing industries.\r\n\r\nDespite challenges like pollution and traffic congestion, Delhi continues to attract tourists, students, and job seekers from across the country and the world. With its unique mix of past and present, Delhi stands as a symbol of India’s dynamic spirit and resilience.', '6877c72cb82ab.webp', '[\"687f5cd15d7c9.webp\",\"687f5cd15d8a7.jpg\",\"687f5cd15d956.jpg\",\"687f5cd15da29.jpg\",\"687f5cd15dc6d.jpg\",\"687f5cd15dd35.jpg\",\"687f5cd15de13.jpg\",\"687f5cd15df3d.jpg\"]', 'North', 'Cultural', 'Summer'),
(2, 'Mumbai', 'Explore India’s vibrant city of dreams – where Bollywood glamour meets financial power and coastal charm.', 'Mumbai, formerly known as Bombay, is the financial, commercial, and entertainment capital of India. Located on the west coast along the Arabian Sea, it is the capital of Maharashtra and the most populous city in the country. Known as the \"City of Dreams,\" Mumbai is home to Bollywood, India’s thriving film industry, and a hub for business, fashion, and culture.\r\n\r\nThe city showcases a unique blend of colonial architecture and modern skyscrapers. Iconic landmarks such as the Gateway of India, Marine Drive, Chhatrapati Shivaji Maharaj Terminus, and Elephanta Caves reflect its rich heritage. Mumbai is a melting pot of cultures and communities, where people from different backgrounds live and work together, embodying the spirit of unity and resilience.\r\n\r\nA city that never sleeps, Mumbai is famous for its fast-paced life, street food, vibrant nightlife, and local trains—the lifeline of the city. It also has thriving industries including finance, IT, textiles, and media. Despite challenges like overpopulation and flooding during monsoons, the spirit of Mumbaikars remains unshaken.\r\n\r\nWith its energy, diversity, and opportunities, Mumbai represents the aspirations of millions and continues to play a vital role in shaping modern India.', '687f5d8db47e6.jpg', '[\"687f5d8db4a70.avif\",\"687f5d8db4b60.jpg\",\"687f5d8db4c0d.jpg\",\"687f5d8db4cbe.jpg\",\"687f5d8db4e3b.jpg\",\"687f5d8db4fd4.jpg\",\"687f5d8db516d.jpg\",\"687f5d8db52fe.jpg\"]', 'North', 'Adventure', 'Summer'),
(3, 'Kerala', 'Experience nature’s paradise – where tranquil backwaters, lush greenery, and timeless traditions create God’s Own Country.', 'Kerala stands out for its high literacy rate, excellent healthcare, and social development. Its capital, Thiruvananthapuram, and major city, Kochi, are centers for tourism and culture. Traditional art forms like Kathakali and Mohiniyattam, as well as ancient Ayurvedic practices, reflect the state’s deep-rooted traditions.\r\n\r\nThe local cuisine, rich in spices, coconut, and seafood, is widely appreciated. Festivals like Onam add to Kerala’s charm. With its natural beauty and peaceful atmosphere, Kerala is a top travel destination in India.', '687f62c571227.jpg', '[\"687f62c571440.jpg\",\"687f62c574e5a.jpg\",\"687f62c575467.jpg\",\"687f62c575715.jpg\",\"687f62c575925.jpg\",\"687f62c578d15.jpg\",\"687f62c57a225.jpg\",\"687f62c57a626.jpg\"]', 'South', 'Cultural', 'Spring'),
(4, 'Rajashtan', 'Step into India’s royal legacy – where majestic forts, golden deserts, and vibrant culture bring history to life.', 'Rajasthan, the Land of Kings, is one of India’s most culturally rich and historically significant states. Located in the northwestern part of India, it is famous for its majestic forts, opulent palaces, vast deserts, and vibrant traditions. Cities like Jaipur (the Pink City), Udaipur (the City of Lakes), Jodhpur (the Blue City), and Jaisalmer (the Golden City) showcase the grandeur and legacy of Rajputana royalty.\r\n\r\nRajasthan is known for its colorful festivals, folk music, and traditional dance forms like Ghoomar and Kalbeliya. The Thar Desert, camel safaris, and sand dunes offer a unique desert experience, while architectural marvels like Amber Fort, Mehrangarh Fort, and City Palace reflect the state’s regal charm.\r\n\r\nRajasthani cuisine, with dishes like dal baati churma and gatte ki sabzi, adds a rich flavor to the experience. With its timeless beauty and royal heritage, Rajasthan is a must-visit destination in India.', '687f630a7a0f0.jpg', '[\"687f630a7a531.jpg\",\"687f630a7a659.jpg\",\"687f630a7a79a.jpg\",\"687f630a7a8d3.jpg\",\"687f630a7aa07.jpg\",\"687f630a7ab3f.jpg\",\"687f630a7ac82.jpg\",\"687f630a7adca.jpg\"]', 'North', 'Cultural', 'Summer'),
(5, 'Uttar Pradesh', '“Heartland of India – where heritage, spirituality, and history come alive.”', 'Uttar Pradesh (UP), located in northern India, is the country\'s most populous state and a land of deep cultural, spiritual, and historical significance. It is home to some of the world’s most famous landmarks, including the iconic Taj Mahal in Agra, a symbol of eternal love and one of the Seven Wonders of the World.\r\n\r\nThe state holds immense religious importance, with Varanasi, one of the oldest living cities in the world, located on the banks of the Ganga River. Prayagraj, known for the Kumbh Mela, and Ayodhya, the birthplace of Lord Rama, also attract millions of pilgrims and tourists.\r\n\r\nUP showcases rich Mughal and Rajput architecture, vibrant festivals, traditional music and dance, and diverse cuisine like kebabs, chaats, and sweets. Major cities like Lucknow, Kanpur, and Noida serve as political, industrial, and educational hubs. Uttar Pradesh beautifully blends heritage with progress, making it a vital part of India’s identity.', '687f6391b7113.jpg', '[\"687f6391b750e.jpg\",\"687f6391b77c0.jpg\",\"687f6391b79ac.jpg\",\"687f6391b8caa.jpg\",\"687f6391b90d6.jpg\",\"687f6391b94d1.jpg\",\"687f6391b992f.jpg\",\"687f6391b9faa.jpg\"]', 'North', 'Cultural', 'Winter'),
(6, 'Kashmir', '\"Paradise on Earth – where snow-capped peaks, serene valleys, and timeless beauty await.\"', 'Kashmir, often called \"Paradise on Earth\", is a breathtaking region located in the northernmost part of India, nestled within the Himalayas. Known for its snow-capped mountains, lush valleys, pristine lakes, and charming gardens, Kashmir is a haven for nature lovers and peace seekers. The capital cities, Srinagar and Jammu, offer a mix of natural beauty and spiritual depth.\r\n\r\nSrinagar\'s iconic Dal Lake, with its houseboats and shikaras, and the vibrant Mughal Gardens reflect the region’s elegance. The valley blooms with tulips in spring, turns golden in autumn, and becomes a winter wonderland during snowfall.\r\n\r\nKashmir is also famous for Pashmina shawls, dry fruits, Kashmiri kahwa, and rich Wazwan cuisine. Destinations like Gulmarg, Pahalgam, and Sonamarg are popular for trekking, skiing, and scenic beauty. With its serene landscapes and cultural richness, Kashmir remains one of India’s most mesmerizing travel destinations.', '687f63ce6f7ab.jpg', '[\"687f63ce6f9fa.jpg\",\"687f63ce6fd54.jpg\",\"687f63ce70138.jpg\",\"687f63ce70667.jpg\",\"687f63ce70a78.jpg\",\"687f63ce710a5.jpg\",\"687f63ce714f9.jpg\",\"687f63ce717c1.jpg\"]', 'North', 'Leisure', 'Winter'),
(7, 'Chennai', '\"Where tradition meets technology – the soulful rhythm of South India.\"', 'Chennai, the capital of Tamil Nadu, is a vibrant coastal city located on the southeastern coast of India, along the Bay of Bengal. Known as the Gateway to South India, Chennai is a perfect blend of ancient heritage and modern development. It is famous for its classical music, Bharatanatyam dance, temple architecture, and cultural festivals.\r\n\r\nThe city is home to iconic landmarks like Marina Beach, Kapaleeshwarar Temple, Santhome Basilica, and the Government Museum. It also hosts the world-famous Madras Music Season and is a major hub for Carnatic music and Tamil cinema (Kollywood).\r\n\r\nChennai is one of India’s major IT and automobile hubs, housing several global corporations and educational institutions. The city\'s cuisine, especially its dosas, idlis, and filter coffee, is beloved worldwide. With its warm hospitality, deep-rooted traditions, and cosmopolitan vibe, Chennai offers a unique and enriching Indian experience.', '687f6f73562bc.avif', '[\"687f6f73566a4.jpg\",\"687f6f735680c.jpg\",\"687f6f735692e.jpg\",\"687f6f7356a0b.webp\",\"687f6f7356b56.jpg\",\"687f6f7356cf4.webp\",\"687f6f7356dce.jpg\",\"687f6f7356f36.jpg\"]', 'South', 'Cultural', 'Summer');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `place_visited` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logins`
--

CREATE TABLE `logins` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `login_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logins`
--

-- (rows of logins removed)

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(11) NOT NULL,
  `package_name` varchar(255) NOT NULL,
  `destination` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `package_name`, `destination`, `price`, `description`, `image`) VALUES
(3, 'Best of Delhi(3 Nights/4 Days)', 'Delhi', 10000.00, 'Experience iconic monuments: Red Fort, Qutub Minar, Jama Masjid, Lotus Temple, India Gate, Akshardham, and more.\r\nIncludes hotel stays and local sightseeing.\r\nStarting from ₹10,000 per person on twin sharing', 'pkg_687fa3f261b2a2.62410337.jpg'),
(4, 'Golden Triangle (3 Nights/4 Days)', 'Delhi', 15000.00, 'Route: Delhi (1 day), Agra (1 day), Jaipur (2 days).\r\n\r\nSights include Taj Mahal, Agra Fort, Amber Fort, City Palace, and key Delhi landmarks.\r\n', 'pkg_687fa57e5bed06.97577173.jpg'),
(5, 'Delhi & Agra Getaway(3 Nights/4 Days)', 'Delhi', 12000.00, ' days Delhi, 1 day Agra (Taj Mahal, Agra Fort).\r\n\r\nSuitable for a relaxed pace focused on Delhi and Agra only.\r\nStarting from ₹8,000 per person (budget), up to ₹11,808 per person for packages with upgraded hotels', 'pkg_687fa5e31dfea1.77617814.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_id` varchar(128) DEFAULT NULL,
  `status` enum('pending','success','cancel') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

-- (rows of payments removed)

-- --------------------------------------------------------

--
-- Table structure for table `reels`
--

CREATE TABLE `reels` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `video_path` varchar(255) NOT NULL,
  `hashtags` varchar(255) DEFAULT NULL,
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `likes_count` int(11) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `status` varchar(50) DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reels`
--

-- (rows of reels removed)

-- --------------------------------------------------------

--
-- Table structure for table `reel_likes`
--

CREATE TABLE `reel_likes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reel_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `mobile` varchar(15) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

-- (rows of users removed)

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `destinations`
--
ALTER TABLE `destinations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `logins`
--
ALTER TABLE `logins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_transaction_id` (`transaction_id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `reels`
--
ALTER TABLE `reels`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reels_ibfk_1` (`user_id`);

--
-- Indexes for table `reel_likes`
--
ALTER TABLE `reel_likes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_reel_unique` (`user_id`,`reel_id`),
  ADD KEY `reel_id` (`reel_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `mobile` (`mobile`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `destinations`
--
ALTER TABLE `destinations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `logins`
--
ALTER TABLE `logins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `reels`
--
ALTER TABLE `reels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reel_likes`
--
ALTER TABLE `reel_likes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `logins`
--
ALTER TABLE `logins`
  ADD CONSTRAINT `logins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Constraints for table `reels`
--
ALTER TABLE `reels`
  ADD CONSTRAINT `reels_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
