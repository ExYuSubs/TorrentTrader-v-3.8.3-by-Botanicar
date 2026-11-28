<?php http_response_code(404); exit; ?>
-- TorrentTrader 3.8.3 - tables of the installer (20261128_1605)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;
DROP TABLE IF EXISTS `ajshoutbox`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ajshoutbox` (
  `id` mediumint(9) NOT NULL AUTO_INCREMENT,
  `uid` mediumint(9) NOT NULL,
  `date` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `name` text NOT NULL,
  `text` mediumtext NOT NULL,
  UNIQUE KEY `id` (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `announce`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announce` (
  `id` int(20) unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) NOT NULL,
  `torrent` int(10) unsigned NOT NULL,
  `seeders` int(10) unsigned NOT NULL DEFAULT 0,
  `leechers` int(10) unsigned NOT NULL DEFAULT 0,
  `times_completed` int(10) unsigned NOT NULL DEFAULT 0,
  `online` enum('yes','no') NOT NULL DEFAULT 'yes',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `announcement_reads`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcement_reads` (
  `ann_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `read_at` datetime NOT NULL,
  PRIMARY KEY (`ann_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `announcements`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `body` text NOT NULL COMMENT 'safe HTML',
  `style` enum('info','success','warning','danger') NOT NULL DEFAULT 'info',
  `min_class` int(11) NOT NULL DEFAULT 0,
  `max_class` int(11) NOT NULL DEFAULT 0 COMMENT '0 = no upper limit',
  `starts` datetime DEFAULT NULL,
  `ends` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `bans`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `added` datetime DEFAULT NULL,
  `addedby` int(10) unsigned NOT NULL DEFAULT 0,
  `comment` varchar(255) NOT NULL DEFAULT '',
  `first` varchar(39) DEFAULT NULL,
  `last` varchar(39) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `first_last` (`first`,`last`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `bitbucket`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bitbucket` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(255) NOT NULL DEFAULT '',
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `originalname` varchar(255) NOT NULL DEFAULT '',
  `added` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `blocks`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `blocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `named` varchar(255) NOT NULL DEFAULT '',
  `name` varchar(255) NOT NULL DEFAULT '',
  `position` varchar(10) NOT NULL DEFAULT '',
  `description` varchar(255) NOT NULL DEFAULT '',
  `enabled` tinyint(3) NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `bonus_log`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonus_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  `points` decimal(10,1) NOT NULL DEFAULT 0.0,
  `item` varchar(40) NOT NULL DEFAULT '',
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`,`added`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `bookmarks`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookmarks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `torrentid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL DEFAULT '',
  `sort_index` int(10) unsigned NOT NULL DEFAULT 0,
  `image` varchar(255) NOT NULL DEFAULT '',
  `fa_icon` varchar(50) NOT NULL DEFAULT 'fa-folder',
  `fa_color` varchar(7) NOT NULL DEFAULT '',
  `subcat` char(3) NOT NULL DEFAULT 'no',
  `parent_cat` varchar(15) NOT NULL DEFAULT '',
  `sub_sort` char(3) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_cat-name` (`parent_cat`,`name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `censor`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `censor` (
  `word` varchar(25) NOT NULL DEFAULT '',
  `censor` varchar(25) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `comments`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user` int(10) unsigned NOT NULL DEFAULT 0,
  `torrent` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `text` text NOT NULL,
  `news` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user` (`user`),
  KEY `torrent` (`torrent`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `completed`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `completed` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(10) NOT NULL DEFAULT 0,
  `torrentid` int(10) NOT NULL DEFAULT 0,
  `date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `userid_torrentid` (`userid`,`torrentid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `countries`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `countries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `domain` char(3) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `donation_tiers`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_tiers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL DEFAULT '',
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'minimum amount for this tier',
  `vip_days` int(11) NOT NULL DEFAULT 0,
  `upload_gb` int(11) NOT NULL DEFAULT 0,
  `bonus_points` int(11) NOT NULL DEFAULT 0,
  `freeleech_days` int(11) NOT NULL DEFAULT 0,
  `icon` varchar(50) NOT NULL DEFAULT 'fa-star' COMMENT 'Font Awesome icon',
  `color` varchar(7) NOT NULL DEFAULT '#f1c40f',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `donations`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `donations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '0 = not matched to a member yet',
  `provider` enum('paypal','patreon','manual') NOT NULL DEFAULT 'manual',
  `txn_id` varchar(128) NOT NULL COMMENT 'payment id from the provider (unique, stops double booking)',
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'EUR',
  `payer_email` varchar(255) NOT NULL DEFAULT '',
  `payer_name` varchar(255) NOT NULL DEFAULT '',
  `status` enum('completed','refunded','pending') NOT NULL DEFAULT 'completed',
  `tier_id` int(10) unsigned NOT NULL DEFAULT 0,
  `applied` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = rewards were given',
  `note` varchar(255) NOT NULL DEFAULT '',
  `raw` mediumtext DEFAULT NULL COMMENT 'original notification (for checking)',
  `created` datetime NOT NULL,
  `applied_at` datetime DEFAULT NULL,
  `added_by` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'staff member for manual entries',
  PRIMARY KEY (`id`),
  UNIQUE KEY `txn` (`provider`,`txn_id`),
  KEY `user_id` (`user_id`),
  KEY `created` (`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `email_bans`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_bans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(11) DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `addedby` int(10) unsigned NOT NULL DEFAULT 0,
  `comment` varchar(255) NOT NULL DEFAULT '',
  `mail_domain` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `external_trackers`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `external_trackers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) NOT NULL,
  `recommended` tinyint(1) NOT NULL DEFAULT 0,
  `sort_index` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `url` (`url`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `faq`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `faq` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` set('categ','item') NOT NULL DEFAULT 'item',
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `flag` set('0','1','2','3') NOT NULL DEFAULT '1',
  `categ` int(10) NOT NULL DEFAULT 0,
  `order` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `files`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `torrent` int(10) unsigned NOT NULL,
  `path` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `filesize` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `torrent` (`torrent`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_alerts`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_alerts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL,
  `from_id` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('reply','quote','mention','reaction','best') NOT NULL,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `topicid` int(10) unsigned NOT NULL DEFAULT 0,
  `extra` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  `seen` enum('yes','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`id`),
  KEY `user_seen` (`userid`,`seen`),
  KEY `topic_type` (`topicid`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_forums`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_forums` (
  `sort` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `description` varchar(200) DEFAULT NULL,
  `minclassread` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `minclasswrite` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `guest_read` enum('yes','no') DEFAULT 'yes',
  `category` tinyint(2) NOT NULL DEFAULT 0,
  `icon` varchar(40) NOT NULL DEFAULT '',
  `color` varchar(7) NOT NULL DEFAULT '',
  `parent_id` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_post_history`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_post_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `postid` int(10) unsigned NOT NULL,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `edited` datetime NOT NULL,
  `body` longtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `postid` (`postid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_posts`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `topicid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `editedby` int(10) unsigned NOT NULL DEFAULT 0,
  `editedat` datetime DEFAULT NULL,
  `deleted` enum('yes','no') NOT NULL DEFAULT 'no',
  `deleted_by` int(10) unsigned NOT NULL DEFAULT 0,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `topicid` (`topicid`),
  KEY `userid` (`userid`),
  KEY `topic_list` (`topicid`,`deleted`,`id`),
  KEY `user_added` (`userid`,`added`),
  FULLTEXT KEY `body` (`body`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_prefixes`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_prefixes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name_en` varchar(30) NOT NULL,
  `name_bs` varchar(30) NOT NULL DEFAULT '',
  `color` varchar(7) NOT NULL DEFAULT '#4c9be8',
  `sort` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_reactions`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_reactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `postid` int(10) unsigned NOT NULL,
  `userid` int(10) unsigned NOT NULL,
  `type` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `post_user` (`postid`,`userid`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_readposts`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_readposts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `topicid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpostread` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_topic` (`userid`,`topicid`),
  KEY `topicid` (`topicid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_topics`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_topics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `subject` varchar(120) NOT NULL DEFAULT '',
  `locked` enum('yes','no') NOT NULL DEFAULT 'no',
  `forumid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `moved` enum('yes','no') NOT NULL DEFAULT 'no',
  `sticky` enum('yes','no') NOT NULL DEFAULT 'no',
  `views` int(10) NOT NULL DEFAULT 0,
  `prefix_id` int(10) unsigned NOT NULL DEFAULT 0,
  `best_post_id` int(10) unsigned NOT NULL DEFAULT 0,
  `deleted` enum('yes','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`),
  KEY `subject` (`subject`),
  KEY `lastpost` (`lastpost`),
  KEY `forum_list` (`forumid`,`deleted`,`sticky`,`lastpost`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forum_watch`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forum_watch` (
  `userid` int(10) unsigned NOT NULL,
  `topicid` int(10) unsigned NOT NULL,
  `added` datetime NOT NULL,
  PRIMARY KEY (`userid`,`topicid`),
  KEY `topicid` (`topicid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `forumcats`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forumcats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `sort` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `freeleech_events`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `freeleech_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `starts` datetime NOT NULL,
  `ends` datetime NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `status` enum('pending','active','done','cancelled') NOT NULL DEFAULT 'pending',
  `created_by` int(10) unsigned NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `groups`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groups` (
  `group_id` int(10) NOT NULL AUTO_INCREMENT,
  `level` varchar(50) NOT NULL DEFAULT '',
  `Color` varchar(7) NOT NULL DEFAULT '#856A00',
  `view_torrents` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_torrents` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_torrents` enum('yes','no') NOT NULL DEFAULT 'no',
  `view_users` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_users` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_users` enum('yes','no') NOT NULL DEFAULT 'no',
  `view_news` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_news` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_news` enum('yes','no') NOT NULL DEFAULT 'no',
  `can_upload` enum('yes','no') NOT NULL DEFAULT 'no',
  `can_download` enum('yes','no') NOT NULL DEFAULT 'yes',
  `view_forum` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_forum` enum('yes','no') NOT NULL DEFAULT 'yes',
  `delete_forum` enum('yes','no') NOT NULL DEFAULT 'no',
  `control_panel` enum('yes','no') NOT NULL DEFAULT 'no',
  `staff_page` enum('yes','no') NOT NULL DEFAULT 'no',
  `staff_public` enum('yes','no') NOT NULL DEFAULT 'no',
  `staff_sort` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `can_pp` enum('yes','no') NOT NULL DEFAULT 'no',
  `can_fp` enum('yes','no') NOT NULL DEFAULT 'yes',
  PRIMARY KEY (`group_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
DROP TABLE IF EXISTS `guests`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `guests` (
  `ip` varchar(39) NOT NULL DEFAULT '',
  `time` decimal(20,0) unsigned NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `inactive_notices`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inactive_notices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `sent_at` datetime NOT NULL,
  `type` enum('mail','disable') NOT NULL DEFAULT 'mail',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `iplog`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `iplog` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `lastused` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `timesused` int(10) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
DROP TABLE IF EXISTS `languages`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `languages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uri` varchar(255) NOT NULL DEFAULT '',
  `name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `log`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `added` datetime DEFAULT NULL,
  `txt` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `added` (`added`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender` int(10) unsigned NOT NULL DEFAULT 0,
  `receiver` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `msg` text DEFAULT NULL,
  `unread` enum('yes','no') NOT NULL DEFAULT 'yes',
  `poster` bigint(20) unsigned NOT NULL DEFAULT 0,
  `subject` text NOT NULL DEFAULT '',
  `location` enum('in','out','both','draft','template') NOT NULL DEFAULT 'in',
  PRIMARY KEY (`id`),
  KEY `receiver` (`receiver`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `news`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(11) NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `body` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `added` (`added`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `owner_images`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `owner_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(255) NOT NULL COMMENT 'path inside the image folder, e.g. 2026/11/ab12cd.png',
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `mime` varchar(50) NOT NULL DEFAULT '',
  `size` int(10) unsigned NOT NULL DEFAULT 0,
  `width` int(10) unsigned NOT NULL DEFAULT 0,
  `height` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `added` (`added`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `peers`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `peers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `torrent` int(10) unsigned NOT NULL DEFAULT 0,
  `peer_id` varbinary(20) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `port` smallint(5) unsigned NOT NULL DEFAULT 0,
  `uploaded` bigint(20) unsigned NOT NULL DEFAULT 0,
  `downloaded` bigint(20) unsigned NOT NULL DEFAULT 0,
  `to_go` bigint(20) unsigned NOT NULL DEFAULT 0,
  `seeder` enum('yes','no') NOT NULL DEFAULT 'no',
  `started` datetime DEFAULT NULL,
  `last_action` datetime DEFAULT NULL,
  `connectable` enum('yes','no') NOT NULL DEFAULT 'yes',
  `client` varchar(60) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `passkey` varchar(32) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `torrent_peer` (`torrent`,`peer_id`),
  KEY `userid_seeder` (`userid`,`seeder`,`last_action`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `pollanswers`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pollanswers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pollid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `selection` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `pollid` (`pollid`),
  KEY `selection` (`selection`),
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `polls`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `polls` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `added` datetime DEFAULT NULL,
  `question` varchar(255) NOT NULL DEFAULT '',
  `option0` varchar(40) NOT NULL DEFAULT '',
  `option1` varchar(40) NOT NULL DEFAULT '',
  `option2` varchar(40) NOT NULL DEFAULT '',
  `option3` varchar(40) NOT NULL DEFAULT '',
  `option4` varchar(40) NOT NULL DEFAULT '',
  `option5` varchar(40) NOT NULL DEFAULT '',
  `option6` varchar(40) NOT NULL DEFAULT '',
  `option7` varchar(40) NOT NULL DEFAULT '',
  `option8` varchar(40) NOT NULL DEFAULT '',
  `option9` varchar(40) NOT NULL DEFAULT '',
  `option10` varchar(40) NOT NULL DEFAULT '',
  `option11` varchar(40) NOT NULL DEFAULT '',
  `option12` varchar(40) NOT NULL DEFAULT '',
  `option13` varchar(40) NOT NULL DEFAULT '',
  `option14` varchar(40) NOT NULL DEFAULT '',
  `option15` varchar(40) NOT NULL DEFAULT '',
  `option16` varchar(40) NOT NULL DEFAULT '',
  `option17` varchar(40) NOT NULL DEFAULT '',
  `option18` varchar(40) NOT NULL DEFAULT '',
  `option19` varchar(40) NOT NULL DEFAULT '',
  `sort` enum('yes','no') NOT NULL DEFAULT 'yes',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `ratings`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ratings` (
  `torrent` int(11) NOT NULL AUTO_INCREMENT,
  `user` int(10) unsigned NOT NULL DEFAULT 0,
  `rating` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  PRIMARY KEY (`torrent`,`user`),
  KEY `user` (`user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `reports`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `addedby` int(10) unsigned NOT NULL DEFAULT 0,
  `votedfor` int(10) unsigned NOT NULL DEFAULT 0,
  `votedfor_xtra` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('torrent','user','forum','comment','other') NOT NULL DEFAULT 'torrent',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `dealtby` int(10) unsigned NOT NULL DEFAULT 0,
  `dealtwith` tinyint(1) NOT NULL DEFAULT 0,
  `complete` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `rules`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `text` text NOT NULL,
  `public` enum('yes','no') NOT NULL DEFAULT 'yes',
  `class` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `searched_words`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `searched_words` (
  `searched_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `searched_by` int(10) unsigned NOT NULL DEFAULT 0,
  `text` varchar(255) NOT NULL DEFAULT '',
  `id` int(11) NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
DROP TABLE IF EXISTS `seedbonus`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `seedbonus` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `descr` text DEFAULT NULL,
  `cost` decimal(10,1) NOT NULL DEFAULT 0.0,
  `value` bigint(20) NOT NULL DEFAULT 0,
  `type` enum('invite','traffic','other') NOT NULL DEFAULT 'other',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `shoutbox`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `shoutbox` (
  `msgid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user` varchar(50) NOT NULL DEFAULT '0',
  `message` text DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `userid` int(8) unsigned NOT NULL DEFAULT 0,
  `room` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`msgid`),
  UNIQUE KEY `msgid` (`msgid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `skey` varchar(64) NOT NULL,
  `svalue` text NOT NULL,
  `updated_by` int(10) unsigned NOT NULL DEFAULT 0,
  `updated` datetime NOT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `snatched`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `snatched` (
  `sid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tid` int(11) unsigned NOT NULL DEFAULT 0,
  `uid` int(11) unsigned NOT NULL DEFAULT 0,
  `stime` int(11) unsigned NOT NULL DEFAULT 0,
  `utime` int(11) unsigned NOT NULL DEFAULT 0,
  `ltime` int(11) unsigned NOT NULL DEFAULT 0,
  `ctime` int(11) unsigned NOT NULL DEFAULT 0,
  `seed_last` int(11) unsigned NOT NULL DEFAULT 0,
  `warned_at` int(11) unsigned NOT NULL DEFAULT 0,
  `hnr_at` int(11) unsigned NOT NULL DEFAULT 0,
  `uload` bigint(20) unsigned NOT NULL DEFAULT 0,
  `dload` bigint(20) unsigned NOT NULL DEFAULT 0,
  `completed` enum('0','1') NOT NULL DEFAULT '0',
  `hnr` enum('no','yes') NOT NULL DEFAULT 'no',
  `done` enum('yes','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`sid`),
  UNIQUE KEY `tid_uid` (`tid`,`uid`),
  KEY `completed` (`completed`),
  KEY `tid` (`tid`),
  KEY `uid` (`uid`),
  KEY `uid_hnr` (`uid`,`hnr`),
  KEY `hnr_check` (`completed`,`done`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `sqlerr`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sqlerr` (
  `id` int(10) unsigned NOT NULL,
  `txt` text NOT NULL DEFAULT '',
  `time` datetime DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `stylesheets`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stylesheets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uri` varchar(255) NOT NULL DEFAULT '',
  `name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `tasks`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `task` varchar(20) NOT NULL DEFAULT '',
  `last_time` int(10) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `teams`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `owner` int(10) NOT NULL DEFAULT 0,
  `info` mediumtext DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  UNIQUE KEY `id` (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `text_repair_log`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `text_repair_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tbl` varchar(32) NOT NULL,
  `col` varchar(32) NOT NULL,
  `rowid` int(10) unsigned NOT NULL,
  `oldtext` longtext NOT NULL,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tbl_row` (`tbl`,`rowid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `thanks`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `thanks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `torrent` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `torrent_user` (`torrent`,`userid`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `torrentlang`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `torrentlang` (
  `id` int(10) unsigned NOT NULL,
  `name` varchar(30) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `sort_index` int(10) unsigned NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `torrents`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `torrents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `info_hash` varchar(40) DEFAULT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `filename` varchar(255) NOT NULL DEFAULT '',
  `save_as` varchar(255) NOT NULL DEFAULT '',
  `descr` text NOT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `poster2` varchar(255) DEFAULT NULL,
  `category` int(10) unsigned NOT NULL DEFAULT 0,
  `size` bigint(20) unsigned NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `type` enum('single','multi') NOT NULL DEFAULT 'single',
  `numfiles` int(10) unsigned NOT NULL DEFAULT 0,
  `comments` int(10) unsigned NOT NULL DEFAULT 0,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `times_completed` int(10) unsigned NOT NULL DEFAULT 0,
  `leechers` int(10) unsigned NOT NULL DEFAULT 0,
  `seeders` int(10) unsigned NOT NULL DEFAULT 0,
  `last_action` datetime DEFAULT NULL,
  `visible` enum('yes','no') NOT NULL DEFAULT 'yes',
  `banned` enum('yes','no') NOT NULL DEFAULT 'no',
  `owner` int(10) unsigned NOT NULL DEFAULT 0,
  `anon` enum('yes','no') NOT NULL DEFAULT 'no',
  `numratings` int(10) unsigned NOT NULL DEFAULT 0,
  `ratingsum` int(10) unsigned NOT NULL DEFAULT 0,
  `nfo` enum('yes','no') NOT NULL DEFAULT 'no',
  `announce` varchar(255) NOT NULL DEFAULT '',
  `external` enum('yes','no') NOT NULL DEFAULT 'no',
  `torrentlang` int(10) unsigned NOT NULL DEFAULT 1,
  `freeleech` enum('0','1') NOT NULL DEFAULT '0',
  `imdb` varchar(80) DEFAULT NULL,
  `freeleech_until` datetime DEFAULT NULL COMMENT 'timed freeleech ends at (NULL = no end)',
  `freeleech_event` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = freeleech comes from a site-wide event',
  `doubleup` enum('no','yes') NOT NULL DEFAULT 'no',
  `doubleup_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `doubleup` (`doubleup`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `torrents_thanks`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `torrents_thanks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `torrent` int(10) unsigned NOT NULL,
  `user` int(10) unsigned NOT NULL,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `torrent_user` (`torrent`,`user`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `upload_bonus_log`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `upload_bonus_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `target` varchar(255) NOT NULL DEFAULT '' COMMENT 'user name(s), class list or "all"',
  `amount` bigint(20) NOT NULL DEFAULT 0 COMMENT 'bytes, negative = removed',
  `affected` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'number of members',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `added_by` int(10) unsigned NOT NULL DEFAULT 0,
  `added` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
DROP TABLE IF EXISTS `uploadapp`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `uploadapp` (
  `id` int(10) unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `userid` int(10) NOT NULL DEFAULT 0,
  `applied` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `grpacct` tinyint(1) NOT NULL DEFAULT 0,
  `grpname` varchar(100) NOT NULL DEFAULT '',
  `grpdes` varchar(4) NOT NULL DEFAULT '',
  `content` varchar(700) NOT NULL,
  `comment` varchar(700) NOT NULL,
  `seeding` tinyint(1) NOT NULL DEFAULT 0,
  `othergrps` tinyint(1) NOT NULL DEFAULT 0,
  `seedtime` varchar(100) NOT NULL DEFAULT '',
  `modcomments` mediumtext NOT NULL,
  `votes` mediumtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `users`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(40) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL DEFAULT '',
  `secret` varchar(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `email` varchar(80) NOT NULL DEFAULT '',
  `status` enum('pending','confirmed') NOT NULL DEFAULT 'pending',
  `added` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_access` datetime DEFAULT NULL,
  `editsecret` varchar(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `privacy` enum('strong','normal','low') NOT NULL DEFAULT 'normal',
  `stylesheet` int(10) DEFAULT 1,
  `language` varchar(20) NOT NULL DEFAULT '1',
  `info` text DEFAULT NULL,
  `acceptpms` enum('yes','no') NOT NULL DEFAULT 'yes',
  `ip` varchar(39) NOT NULL DEFAULT '',
  `class` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `avatar` varchar(100) NOT NULL DEFAULT '',
  `uploaded` bigint(20) unsigned NOT NULL DEFAULT 0,
  `downloaded` bigint(20) unsigned NOT NULL DEFAULT 0,
  `title` varchar(30) NOT NULL DEFAULT '',
  `donated` int(5) unsigned NOT NULL DEFAULT 0,
  `country` int(10) unsigned NOT NULL DEFAULT 0,
  `notifs` varchar(100) NOT NULL DEFAULT '',
  `enabled` varchar(10) NOT NULL DEFAULT 'yes',
  `modcomment` text DEFAULT NULL,
  `gender` varchar(6) NOT NULL DEFAULT '',
  `client` varchar(25) NOT NULL DEFAULT '',
  `age` int(3) NOT NULL DEFAULT 0,
  `warned` char(3) NOT NULL DEFAULT 'no',
  `signature` varchar(200) NOT NULL DEFAULT '',
  `last_browse` int(11) NOT NULL DEFAULT 0,
  `forumbanned` char(3) NOT NULL DEFAULT 'no',
  `invited_by` int(10) NOT NULL DEFAULT 0,
  `invitees` varchar(100) NOT NULL DEFAULT '',
  `invites` smallint(5) NOT NULL DEFAULT 0,
  `invitedate` datetime DEFAULT NULL,
  `commentpm` enum('yes','no') NOT NULL DEFAULT 'yes',
  `passkey` varchar(32) NOT NULL DEFAULT '',
  `page` text DEFAULT NULL,
  `team` int(10) unsigned NOT NULL DEFAULT 0,
  `tzoffset` int(4) DEFAULT 0,
  `hideshoutbox` enum('yes','no') NOT NULL DEFAULT 'no',
  `lasttime` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `seedtime` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `vipuntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `oldclass` int(10) unsigned NOT NULL DEFAULT 0,
  `seedbonus` decimal(10,1) NOT NULL DEFAULT 0.0,
  `birthday` date DEFAULT '0000-00-00',
  `uploadbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `uploadbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `forumbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `commentbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `commentbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `pmbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `pmbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `mailbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `mailbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `downloadbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `downloadbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `shoutboxbanned` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `shoutboxbanneduntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `browser` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unknown Browser',
  `os` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unknown OS Platform',
  `agent` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unknown Agent',
  `hideshoutboxuntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `donor` enum('yes','no') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `total_donated` int(10) unsigned NOT NULL DEFAULT 0,
  `donoruntil` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `reputation` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `support` enum('yes','no') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `supportfor` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rangclass` int(10) unsigned NOT NULL DEFAULT 0,
  `vip_until` datetime DEFAULT NULL COMMENT 'VIP from donations ends at (NULL = no donor VIP)',
  `vip_old_class` int(11) NOT NULL DEFAULT 0 COMMENT 'class before donor VIP (restored when VIP ends)',
  `vip_reminded` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = PM about VIP ending was sent',
  `donor_total` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'sum of all donations',
  `donor_lifetime` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = permanent VIP (total over the limit)',
  `donor_public` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = member allows his name in the public donor list',
  `patreon_email` varchar(255) NOT NULL DEFAULT '' COMMENT 'e-mail used on Patreon (for matching payments)',
  `freeleech_until` datetime DEFAULT NULL COMMENT 'personal freeleech (donors) ends at',
  `slots_extra` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT 'extra slots earned by seeding',
  `slots_step_at` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'unix time of the last extra slot step',
  `slots_override` smallint(5) unsigned DEFAULT NULL COMMENT 'set by staff: NULL = rules, 0 = no limit, N = N slots',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci PACK_KEYS=0;
DROP TABLE IF EXISTS `warnings`;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `warnings` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `userid` int(10) NOT NULL DEFAULT 0,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `added` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `expiry` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `warnedby` int(10) NOT NULL DEFAULT 0,
  `type` varchar(30) NOT NULL DEFAULT '',
  `active` enum('yes','no') DEFAULT 'yes',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `groups` DISABLE KEYS */;
INSERT INTO `groups` (`group_id`, `level`, `Color`, `view_torrents`, `edit_torrents`, `delete_torrents`, `view_users`, `edit_users`, `delete_users`, `view_news`, `edit_news`, `delete_news`, `can_upload`, `can_download`, `view_forum`, `edit_forum`, `delete_forum`, `control_panel`, `staff_page`, `staff_public`, `staff_sort`, `can_pp`, `can_fp`) VALUES (1,'Watcher','#A0A0A0','no','no','no','no','no','no','no','no','no','no','no','yes','no','no','no','no','no',11,'no','yes'),
(2,'User','#0094FF','yes','no','no','no','no','no','yes','no','no','yes','yes','yes','no','no','no','no','no',10,'yes','yes'),
(4,'VIP','#EBEF00','yes','no','no','yes','no','no','yes','no','no','yes','yes','yes','no','no','no','yes','no',8,'yes','yes'),
(5,'Uploader','#00A49E','yes','no','no','no','no','no','yes','no','no','yes','yes','yes','no','no','yes','yes','no',7,'yes','yes'),
(6,'Moderator','#6dacad','yes','yes','no','yes','yes','no','yes','yes','no','yes','yes','yes','yes','no','yes','yes','yes',6,'yes','yes'),
(7,'Super Moderator','#9bd4e5','yes','yes','no','yes','no','no','yes','yes','yes','yes','yes','yes','yes','no','yes','yes','yes',5,'yes','yes'),
(8,'Administrator','#9172ec','yes','yes','yes','yes','yes','no','yes','yes','yes','yes','yes','yes','yes','yes','yes','no','no',4,'yes','yes'),
(3,'Power User','#F68700','yes','no','no','no','no','no','yes','no','no','yes','yes','yes','no','no','no','no','no',9,'yes','yes'),
(9,'Team Leader','#FF2000','yes','yes','yes','yes','yes','no','yes','yes','yes','yes','yes','yes','yes','yes','yes','no','no',3,'yes','yes'),
(10,'Coder','#ff9900','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','no','no',2,'yes','yes'),
(11,'Owner','#FF00DC','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','no','no',1,'yes','yes'),
(12,'System','#c41b1b','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','yes','no','no',1,'yes','yes');
/*!40000 ALTER TABLE `groups` ENABLE KEYS */;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `stylesheets` DISABLE KEYS */;
INSERT INTO `stylesheets` (`id`, `uri`, `name`) VALUES (1,'default','default');
/*!40000 ALTER TABLE `stylesheets` ENABLE KEYS */;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `languages` DISABLE KEYS */;
INSERT INTO `languages` (`id`, `uri`, `name`) VALUES (1,'english.php','English');
/*!40000 ALTER TABLE `languages` ENABLE KEYS */;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `blocks` DISABLE KEYS */;
INSERT INTO `blocks` (`id`, `named`, `name`, `position`, `description`, `enabled`, `sort`) VALUES (1,'donate','donate','right','Description here...',1,1),
(2,'invite','invite','right','Description here...',1,3),
(3,'Main Navigation','navigate','left','Description here...',1,3),
(4,'Login Block','login','left','Description here...',0,0),
(5,'rss','rss','right','Description here...',0,0),
(6,'latestuploads','latestuploads','right','Description here...',1,2),
(7,'advancestats','advancestats','left','Description here...',1,4),
(8,'serverload','serverload','right','Description here...',1,5),
(9,'usersonline','usersonline','right','Description here...',1,7),
(10,'Main Category','maincats','left','Description here...',1,2),
(11,'simplesearch','simplesearch','right','Description here...',1,6),
(12,'advancesearch','advancesearch','right','Description here...',0,0),
(13,'latestimages','latestimages','right','Description here...',0,0),
(14,'mostactivetorrents','mostactivetorrents','left','Description here...',0,0),
(15,'scrollingnews','scrollingnews','left','Description here...',0,0),
(16,'newestmember','newestmember','left','Description here...',0,0),
(17,'polls','polls','left','Description here...',1,5),
(18,'seedwanted','seedwanted','left','Description here...',0,0),
(19,'Theme & Language','themelang','left','Description here...',0,0),
(20,'Powered By','poweredby','right','Description here...',1,4),
(21,'latestforumpost','latestforumpost','middle','',0,1),
(22,'User account','account','left','',1,1);
/*!40000 ALTER TABLE `blocks` ENABLE KEYS */;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `countries` DISABLE KEYS */;
INSERT INTO `countries` (`id`, `name`, `domain`) VALUES (1,'Sweden','SE'),
(2,'United States of America','US'),
(3,'Russia','RU'),
(4,'Finland','FI'),
(5,'Canada','CA'),
(6,'France','FR'),
(7,'Germany','DE'),
(8,'China','CN'),
(9,'Italy','IT'),
(10,'Denmark','DK'),
(11,'Norway','NO'),
(12,'United Kingdom','UK'),
(13,'Ireland','IE'),
(14,'Poland','PL'),
(15,'Netherlands','NL'),
(16,'Belgium','BE'),
(17,'Japan','JP'),
(18,'Brazil','BR'),
(19,'Argentina','AR'),
(20,'Australia','AU'),
(21,'New Zealand','NZ'),
(23,'Spain','ES'),
(24,'Portugal','PT'),
(25,'Mexico','MX'),
(26,'Singapore','SG'),
(29,'South Africa','ZA'),
(30,'South Korea','KR'),
(31,'Jamaica','JM'),
(32,'Luxembourg','LU'),
(33,'Hong Kong','HK'),
(34,'Belize','BZ'),
(35,'Algeria','DZ'),
(36,'Angola','AO'),
(37,'Austria','AT'),
(38,'Bosnia and Hercegovina','BA'),
(39,'Western Samoa','WS'),
(40,'Malaysia','MY'),
(41,'Dominican Republic','DO'),
(42,'Greece','GR'),
(43,'Guatemala','GT'),
(44,'Israel','IL'),
(45,'Pakistan','PK'),
(46,'Czech Republic','CZ'),
(47,'Serbia','YU'),
(48,'Seychelles','SC'),
(49,'Taiwan','TW'),
(50,'Puerto Rico','PR'),
(51,'Chile','CL'),
(52,'Cuba','CU'),
(53,'Congo','CG'),
(54,'Afghanistan','AF'),
(55,'Turkey','TR'),
(56,'Uzbekistan','UZ'),
(57,'Switzerland','CH'),
(58,'Kiribati','KI'),
(59,'Philippines','PH'),
(60,'Burkina Faso','BF'),
(61,'Nigeria','NG'),
(62,'Iceland','IS'),
(63,'Nauru','NR'),
(64,'Slovenia','SI'),
(65,'Albania','AL'),
(66,'Turkmenistan','TM'),
(67,'Bosnia Herzegovina','BA'),
(68,'Andorra','AD'),
(69,'Lithuania','LT'),
(70,'India','IN'),
(71,'Netherlands Antilles','AN'),
(72,'Ukraine','UA'),
(73,'Venezuela','VE'),
(74,'Hungary','HU'),
(75,'Romania','RO'),
(76,'Vanuatu','VU'),
(77,'Vietnam','VN'),
(78,'Trinidad &amp; Tobago','TT'),
(79,'Honduras','HN'),
(80,'Kyrgyzstan','KG'),
(81,'Ecuador','EC'),
(82,'Bahamas','BS'),
(83,'Peru','PE'),
(84,'Cambodia','KH'),
(85,'Barbados','BB'),
(86,'Bangladesh','BD'),
(87,'Laos','LA'),
(88,'Uruguay','UY'),
(89,'Antigua Barbuda','AG'),
(90,'Paraguay','PY'),
(92,'Union of Soviet Socialist Republics','SU'),
(93,'Thailand','TH'),
(94,'Senegal','SN'),
(95,'Togo','TG'),
(96,'North Korea','KP'),
(97,'Croatia','HR'),
(98,'Estonia','EE'),
(99,'Colombia','CO'),
(100,'England','GB'),
(101,'Egypt','EG');
/*!40000 ALTER TABLE `countries` ENABLE KEYS */;


/*M!999999\- enable the sandbox mode */ 

/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET TIME_ZONE='+00:00' */;

/*!40000 ALTER TABLE `torrentlang` DISABLE KEYS */;
INSERT INTO `torrentlang` (`id`, `name`, `image`, `sort_index`) VALUES (1,'English','english.gif',1),
(2,'French','french.jpg',1),
(3,'German','german.jpg',1),
(4,'Italian','italian.jpg',1),
(5,'Japanese','japanese.jpg',1),
(6,'Spanish','spanish.jpg',1),
(7,'Russian','russian.jpg',1);
/*!40000 ALTER TABLE `torrentlang` ENABLE KEYS */;


SET FOREIGN_KEY_CHECKS = 1;
