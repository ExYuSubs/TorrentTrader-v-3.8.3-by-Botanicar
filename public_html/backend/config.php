<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#


//Access control
if (php_sapi_name() !== 'cli' && !isset($_SERVER['HTTP_HOST'])) {
    http_response_code(403);
    exit('Access denied.');
}

//Filesize stuff. DO NOT CHANGE THIS SECTION
// Guarded with defined(): config.php can be loaded more than once in one
// request (e.g. by the installer or a cron script). Defining a constant twice
// is a warning in PHP 8 and will be a fatal error in PHP 9.
if (!defined('KB')) define('KB', 1024);
if (!defined('MB')) define('MB', 1024 * KB);
if (!defined('GB')) define('GB', 1024 * MB);

$site_config = [];
// File size limits
$site_config['image_max_filesize'] = 1024 * KB;  // 1024 kB (kilobytes). Change as you need
$site_config['avatar_max_filesize'] = 4 * MB;   // 4 MB (megabytes). Change as you need

// Version number and stuff
$site_config['ttversion'] = '3.8.3'; //DONT CHANGE THIS!

// CLOUDFLARE TURNSTILE RECAPTCHA
$site_config['CLOUDSITEKEY'] = 'YOUR_OWN_CLOUDSITE_KEY'; // Cloudflare turnstile captcha Sitekey
$site_config['CLOUDSECRET'] = ''; // Cloudflare turnstile captcha Secretkey

// YOUTUBE API KEY CONFIG
$site_config["YOUTUBE_API_KEY"] = '';
$site_config['OMDB_API_KEY'] = ''; // https://www.omdbapi.com/apikey.aspx

// TMDB (The Movie Database)
$site_config['TMDB_API_KEY']    = '';          // v3 API key (https://www.themoviedb.org/settings/api)
$site_config['TMDB_READ_TOKEN'] = '';          // v4 "API Read Access Token" (if set, it is used instead of the v3 key)
$site_config['TMDB_LANGUAGE']   = 'hr-HR';     // language of descriptions / titles
$site_config['TMDB_REGION']     = 'HR';        // region for ratings like PG-13 / R / TV-MA
$site_config['TMDB_CACHE_TTL']  = 604800;      // cache time in seconds (7 days)

// Optional: "Add bookmark" button on the torrent details page.
// %d is replaced with the torrent ID. Empty = the button is not shown,
// e.g. 'bookmarks.php?torrent=%d' = the button is shown.
$site_config['BOOKMARK_URL']    = '';
$site_config['BOOKMARK_TABLE']  = 'bookmarks';
$site_config['BOOKMARK_COLUMN'] = 'torrentid';

// Optional: when the scrape of an external tracker returns nothing, show
// "fake" numbers (original behaviour). false = show only real numbers.
$site_config['FAKE_SCRAPE_FALLBACK'] = true;


// ===| Security (25.11.2026) |=========================================

// Key for the CSRF tokens. A long random string, never share it.
// Every installation needs its OWN value (this one was generated for __TT_DOMAIN__).
$site_config['CSRF_SECRET'] = '';

// Cloudflare in front of the site: the visitor IP is taken from the
// CF-Connecting-IP header ONLY when the request really comes from Cloudflare.
$site_config['USE_CLOUDFLARE'] = true;

// Extra proxies in front of PHP, besides 127.0.0.1 / ::1 and private networks
// (10.x, 172.16-31.x, 192.168.x), e.g. array('203.0.113.10', '2001:db8::/32').
$site_config['TRUSTED_PROXIES'] = array();

// ===| Admin panel (admincp.php) |=====================================

// Minimum class for single admincp actions (only the ones you want to change),
// e.g. array('peers' => 6, 'massmail' => 11). Defaults are in admincp.php ($ACP_ACL).
$site_config['ADMINCP_ACL'] = array();
// Class needed for an action that is not in the list
$site_config['ADMINCP_DEFAULT_CLASS'] = 8;

$site_config['BLOCKS_SHOW']  = 'index';          // index, list or all
$site_config['BLOCKS_PAGES'] = 'index, forums';  // used with 'list'

// Groups: from this class on, a member may edit groups that are equal to or
// higher than his own class (11 = Owner). Lower classes edit only lower groups.
$site_config['GROUPS_SUPER_CLASS'] = 11;
// Groups that can never be deleted (group_id)
$site_config['GROUPS_PROTECTED'] = array(1, 7);

// Who may delete / mass change (class)
$site_config['SITELOG_DELETE_CLASS']       = 10;  // delete site log entries
$site_config['SEARCHED_DELETE_CLASS']      = 10;  // delete searched words
$site_config['WARNINGS_REMOVE_CLASS']      = 10;  // remove warnings (Warned users)
$site_config['USERSEARCH_ACTIONS_CLASS']   = 10;  // enable / disable / unwarn in Advanced user search
$site_config['MESSAGESPY_DELETE_CLASS']    = 8;   // Message Spy: delete checked
$site_config['MESSAGESPY_DELETEALL_CLASS'] = 8;   // Message Spy: delete all

// Manual registration confirm: traffic a confirmed member gets (bytes)
$site_config['CONFIRMREG_UPLOAD']   = 5368709120;  // 5 GB
$site_config['CONFIRMREG_DOWNLOAD'] = 1073741824;  // 1 GB

// ===| Blocks (blocks-edit.php) |======================================

$site_config['BLOCKS_MANAGE_MIN_CLASS'] = 8;   // enable / move / rename blocks
$site_config['BLOCKS_UPLOAD_MIN_CLASS'] = 11;  // upload new block files (= PHP code!)

// ===| Member edit (admin-modtasks.php) |==============================

$site_config['ADMIN_PASSWORD_MIN_LENGTH'] = 6;        // new password set by staff / Add user
$site_config['WARNING_MAX_DAYS']          = 3650;     // longest warning
$site_config['AVATAR_FETCH_TIMEOUT']      = 5;        // seconds for the avatar check
$site_config['AVATAR_MAX_BYTES']          = 2097152;  // 2 MB


// NEW MEMEBER UPLOAD RATIO AND INVITES
$site_config['new_member_upload_ratio'] = 5 * GB; // upload credit for new members, change the number as you need
$site_config['new_member_invites'] = 0 ; // Every new user will get 0 invites to start with as a default. Change as you need

// UPLOAD AVATAR
$site_config['AVATARUPLOAD'] = true;      // Enable / Disable upload avatar
$site_config['avatar_dir'] = '/avatars';   // Dir where avatars are stored. chmod 777

$site_config['SITENAME'] = 'Tracker';					//Site Name
$site_config['SITEEMAIL'] = 'noreply@example.com';		//Emails will be sent from this address
$site_config['SITEURL'] = 'http://localhost';	//Main Site URL
$site_config['default_language'] = "1";						//DEFAULT LANGUAGE ID
$site_config['default_theme'] = "1";						//DEFAULT THEME ID
$site_config['CHARSET'] = "utf-8";						//Site Charset
$site_config['announce_list'] = "$site_config[SITEURL]/announce.php"; //seperate via comma
$site_config['MEMBERSONLY'] = true;							//MAKE MEMBERS SIGNUP
$site_config['MEMBERSONLY_WAIT'] = false;					//ENABLE WAIT TIMES FOR BAD RATIO
$site_config['ALLOWEXTERNAL'] = true;		//Enable Uploading of external tracked torrents
$site_config['UPLOADERSONLY'] = false;		//Limit uploading to uploader group only
$site_config['INVITEONLY'] = false;			//Only allow signups via invite
$site_config['ENABLEINVITES'] = false;		// Enable invites regardless of INVITEONLY setting
$site_config['CONFIRMEMAIL'] = false;		//Enable / Disable Signup confirmation email
$site_config['ACONFIRM'] = false;			//Enable / Disable ADMIN CONFIRM ACCOUNT SIGNUP
$site_config['ANONYMOUSUPLOAD'] = false;		//Enable / Disable anonymous uploads
$site_config['PASSKEYURL'] =  "$site_config[SITEURL]/announce.php?passkey=%s"; // Announce URL to use for passkey
$site_config['UPLOADSCRAPE'] = true; // Scrape external torrents on upload? If using mega-scrape.php you should disable this
$site_config['FORUMS'] = true; // Enable / Disable Forums
$site_config['FORUMS_GUESTREAD'] = false; // Allow / Disallow Guests To Read Forums
$site_config["OLD_CENSOR"] = false; // Use the old change to word censor set to true otherwise use the new one.  

// Forum settings
$site_config['FORUM_TOPICS_PER_PAGE'] = 20;
$site_config['FORUM_POSTS_PER_PAGE']  = 15;
$site_config['FORUM_POST_INTERVAL']   = 15;   // seconds between two posts
$site_config['FORUM_EDIT_MINUTES']    = 0;    // 0 = authors can always edit 
$site_config['FORUM_ADMIN_CLASS'] = 7;

//==| Minimum class can view Staff members
$site_config["VIEW_STAFF_MEMBERS"] = 5;  	// Write the class number ID

//==| Ratio-Free Tracker
$site_config["ratiofree_enable"] = false;	// Enable/Disable Ratio-Free

$site_config['maxusers'] = 500; // Max # of enabled accounts
$site_config['maxusers_invites'] = $site_config['maxusers'] + 500; // Max # of enabled accounts when inviting

$site_config['currency_symbol'] = '&euro;'; // Currency symbol (HTML allowed)

//AGENT BANS (MUST BE AGENT ID, USE FULL ID FOR SPECIFIC VERSIONS)
$site_config['BANNED_AGENTS'] = "-AZ21, -BC, LIME";

//PATHS, ENSURE THESE ARE CORRECT AND CHMOD TO 777 (ALSO ENSURE TORRENT_DIR/images is CHMOD 777)
$site_config['torrent_dir'] = getcwd().'/uploads';
$site_config['nfo_dir'] = getcwd().'/uploads';
$site_config['blocks_dir'] = getcwd().'/blocks';


//BitBucket config

$site_config['BITBUCKET_DIR'] = 'bbimages';                     // folder za slike (u public_html)
$site_config['MAX_UPLOAD_FILESIZE'] = 2 * 1024 * 1024;          // max: 2 MB
$site_config['MAX_BITBUCKET_SIZE_USER'] = 10 * 1024 * 1024;     // total: 10 MB
$site_config['MAX_BITBUCKET_SIZE_UPLOADER'] = 50 * 1024 * 1024; // total (userclass 5+): 50 MB

// Allowed image types
$site_config['allowed_image_types'] = [
    "image/gif" => ".gif",    // GIF format
    "image/jpeg" => ".jpg",   // Standard JPEG format
    "image/png" => ".png",    // PNG format
    "image/webp" => ".webp"   // Modern WebP format
];

$site_config['SITE_ONLINE'] = true;									//Turn Site on/off
$site_config['OFFLINEMSG'] = 'Site is down for a little while';	

$site_config['WELCOMEPMON'] = true;			//Auto PM New members
$site_config['WELCOMEPMMSG'] = 'Thank you for registering at our tracker! Please remember to keep your ratio at 1.00 or greater :)';

$site_config['SITENOTICEON'] = true;
$site_config['SITENOTICE'] = "<center> Welcome To TorrentTrader v {$site_config['ttversion']} </center>";

$site_config['UPLOADRULES'] = 'You should also include a .nfo file wherever possible<br />Try to make sure your torrents are well-seeded for at least 24 hours<br />Do not re-release material that is still active';

//Setup Site Blocks
$site_config['LEFTNAV'] = true; //Left Column Enable/Disable
$site_config['RIGHTNAV'] = true; // Right Column Enable/Disable
$site_config['MIDDLENAV'] = true; // Middle Column Enable/Disable
$site_config['SHOUTBOX'] = true; //enable/disable shoutbox
$site_config['NEWSON'] = true;
$site_config['DONATEON'] = true;
$site_config['DISCLAIMERON'] = true;

// Class Colors
$site_config["CLASS_USER"] = 'true';                          // Enable class colors in catalog
$site_config['siteowner_color'] = '#0deab7';				// Owner
$site_config['system_color'] = '#c41b1b';				// System
$site_config['coder_color'] = '#0c7699';				// Coder
$site_config['team_leader_color'] = '#FF2000';			// Team Leader
$site_config['administrator_color'] = '#9172EC';		// Administrator
$site_config['super_moderator_color'] = '#9bd4e5';		// Super Moderator
$site_config['moderator_color'] = '#009000';			// Moderator
$site_config['uploader_color'] = '#00A49E';				// Uploader
$site_config['vip_color'] = '#f2ee07';					// VIP
$site_config['elite_user_color'] = '#F68700';			// Elite User
$site_config['power_user_color'] = '#BD8B00';			// Power User
$site_config['user_color'] = '#856A00';					// User

//WAIT TIME VARS
$site_config['WAIT_CLASS'] = '1,2';		//Classes wait time applies to, comma seperated
$site_config['GIGSA'] = '1';			//Minimum gigs
$site_config['RATIOA'] = '0.50';		//Minimum ratio
$site_config['WAITA'] = '24';			//If neither are met, wait time in hours

$site_config['GIGSB'] = '3';			//Minimum gigs
$site_config['RATIOB'] = '0.65';		//Minimum ratio
$site_config['WAITB'] = '12';			//If neither are met, wait time in hours

$site_config['GIGSC'] = '5';			//Minimum gigs
$site_config['RATIOC'] = '0.80';		//Minimum ratio
$site_config['WAITC'] = '6';			//If neither are met, wait time in hours

$site_config['GIGSD'] = '7';			//Minimum gigs
$site_config['RATIOD'] = '0.95';		//Minimum ratio
$site_config['WAITD'] = '2';			//If neither are met, wait time in hours

//CLEANUP AND ANNOUNCE SETTINGS
$site_config['PEERLIMIT'] = '10000';			//LIMIT NUMBER OF PEERS GIVEN IN EACH ANNOUNCE
$site_config['autoclean_interval'] = '600';		//Time between each auto cleanup (Seconds)
$site_config['LOGCLEAN'] = 28 * 86400;			// How often to delete old entries. (Default: 28 days)
$site_config['announce_interval'] = '900';		//Announce Interval (Seconds)
$site_config['signup_timeout'] = '259200';		//Time a user stays as pending before being deleted(Seconds)
$site_config['maxsiteusers'] = '10000';			//Maximum site members
$site_config['max_dead_torrent_time'] = '21600';//Time until torrents that are dead are set invisible (Seconds)

//AUTO RATIO WARNING
$site_config["ratiowarn_enable"] = true; //Enable/Disable auto ratio warning
$site_config["ratiowarn_minratio"] = 0.4; //Min Ratio
$site_config["ratiowarn_mingigs"] = 5;  //Min GB Downloaded
$site_config["ratiowarn_daystowarn"] = 14; //Days to ban

// category = Category Image/Name, name = Torrent Name, dl = Download Link, uploader, comments = # of comments, completed = times completed, size, seeders, leechers, health = seeder/leecher ratio, external, wait = Wait Time (if enabled), rating = Torrent Rating, added = Date Added, nfo = link to nfo (if exists)
$site_config["torrenttable_columns"] = "category,name,added,size,seeders,leechers,completed,comments,external";
// size, speed, added = Date Added, tracker, completed = times completed
$site_config["torrenttable_expand"] = "";

// Caching settings
$site_config["cache_type"] = "disk"; // disk = Save cache to disk, memcache = Use memcache, apc = Use APC, xcache = Use XCache
$site_config["cache_memcache_host"] = "localhost"; // Host memcache is running on
$site_config["cache_memcache_port"] = 16661; // Port memcache is running on
$site_config['cache_dir'] = getcwd().'/cache'; // Cache dir (only used if type is "disk"). Must be CHMOD 777


//Gmail settings
 $site_config["mail_type"] = "pear";
 $site_config["mail_smtp_host"] = "smtp.gmail.com"; // SMTP server hostname
 $site_config["mail_smtp_port"] = "465"; // SMTP server port
 $site_config["mail_smtp_ssl"] = true; // true to use SSL
 $site_config["mail_smtp_auth"] = true; // true to use auth for SMTP
 $site_config["mail_smtp_user"] = ""; // SMTP username/gmail address
 $site_config["mail_smtp_pass"] = ""; // SMTP password


// ===| General |=======================================================
// Time zone of the date fields in the admin forms (announcements, freeleech events)
$site_config['SITE_TIMEZONE'] = 'Europe/Berlin';

// ===| Donations - common |============================================
$site_config['DONATE_CURRENCY']        = 'EUR';   // currency of all donations (PayPal payments in another currency are ignored)
$site_config['DONATE_GOAL_AMOUNT']     = 100;       // monthly goal on donate.php (0 = no goal bar)
$site_config['DONATE_VIP_CLASS']       = 3;       // group_id that donors get (VIP = 3; lower classes only, staff keeps its class)
$site_config['DONATE_VIP_REMIND_DAYS'] = 3;       // PM X days before VIP ends (0 = no reminder)
$site_config['DONATE_LIFETIME_AMOUNT'] = 200;       // permanent VIP from this total (0 = off), e.g. 100
$site_config['DONATE_LIFETIME_CLASS']  = 4;       // class for permanent VIP (default = DONATE_VIP_CLASS)
$site_config['DONATE_BONUS_COLUMN']    = 'seedbonus'; // users column for bonus points ('' = no bonus points)
$site_config['DONATE_PUBLIC_LIST']     = 20;      // how many donors (who allowed it) are shown on donate.php (0 = list off)
$site_config['DONATE_ADMIN_CLASS']     = 8;       // who manages donations in the admin panel

// ===| Donations - PayPal |============================================
$site_config['PAYPAL_ENABLED'] = true;           // true = PayPal buttons on donate.php + IPN listener active
$site_config['PAYPAL_EMAIL']   = '';              // e-mail of YOUR PayPal account (receiver)
$site_config['PAYPAL_SANDBOX'] = false;           // true = PayPal test system (sandbox) for testing

// ===| Donations - Patreon |===========================================
$site_config['PATREON_ENABLED']        = true;   // true = Patreon button on donate.php + webhook active
$site_config['PATREON_URL']            = '';      // your Patreon page, e.g. https://www.patreon.com/yourname
$site_config['PATREON_WEBHOOK_SECRET'] = '';      // "secret" of the webhook from the Patreon creator portal
$site_config['PATREON_CURRENCY']       = '';   // currency of your Patreon tiers

// ===| Owner image host |==============================================
$site_config['IMGHOST_OWNER_CLASS'] = 11;                     // who may use it
$site_config['IMGHOST_DIR']         = 'uploads/owner-images'; // folder (relative to the site root, must be writable)
$site_config['IMGHOST_MAX_MB']      = 5;                      // max. size per image
$site_config['IMGHOST_MAX_FILES']   = 20;                     // max. images per upload

// ===| Upload bonus |==================================================
$site_config['UPLOAD_BONUS_CLASS']  = 8;     // who may give / remove upload
$site_config['UPLOAD_BONUS_MAX_GB'] = 1000;  // max. GB in one action

// ===| Announcements |=================================================
$site_config['ANNOUNCE_CLASS'] = 8;          // who manages announcements

// ===| Freeleech manager |=============================================
$site_config['FREELEECH_CLASS'] = 7;         // who may set freeleech and events

// ===| Inactive users |================================================
$site_config['INACTIVE_CLASS']              = 8;     // who may open the page
$site_config['INACTIVE_DAYS']               = 90;    // inactive = not seen for X days
$site_config['INACTIVE_MAX_CLASS']          = 3;     // only members up to this class are listed / handled automatically
$site_config['INACTIVE_AUTO_MAIL']          = false; // true = reminder e-mail automatically (maintenance)
$site_config['INACTIVE_REMIND_REPEAT_DAYS'] = 30;    // a new reminder at the earliest after X days
$site_config['INACTIVE_MAILS_PER_RUN']      = 30;    // max. e-mails per maintenance run
$site_config['INACTIVE_AUTO_DISABLE_DAYS']  = 0;     // disable X days after a reminder without login (0 = never)

// ===| Snatch lists |==================================================
$site_config['SNATCHLIST_CLASS']         = 7;   // staff list of all snatches
$site_config['SNATCH_HNR_CLEAR_CLASS']   = 8;   // who may remove H&R marks there
$site_config['SNATCH_VIEW_OTHERS_CLASS'] = 6;   // who may open snatched.php?id=<user> of another member
$site_config['SNATCH_SEED_HOURS']        = 72;  // seed goal per torrent (progress bar)

// ---- Limiting the message length (added 01.12.2026) ----
$site_config['PM_MAX_BODY'] = 2000;   // most characters in one private message

// ---- Hit & Run (added 27.11.2026) ----
$site_config['HNR_ENABLED']      = true;  // false = whole H&R system off
$site_config['HNR_SEED_HOURS']   = 48;    // hours of seeding per finished download
$site_config['HNR_DAYS']         = 14;    // ... within this many days after the download finished
$site_config['HNR_RATIO']        = 1.0;   // OR upload this many x the torrent size on that torrent
$site_config['HNR_WARN_HOURS']   = 12;    // one warning PM after this many hours without seeding
$site_config['HNR_MAX']          = 3;     // this many active H&R = no new downloads
$site_config['HNR_EXEMPT_CLASS'] = 5;     // this class and higher have no H&R (0 = nobody exempt)

// ---- Seed bonus (added 27.11.2026) ----
$site_config['BONUS_PER_HOUR']     = 1;   // points per seeded hour per torrent (0 = off)
$site_config['BONUS_MAX_TORRENTS'] = 20;  // at most this many torrents earn points at the same time
$site_config['BONUS_RARE_SEEDERS'] = 2;   // torrent with this many seeders or fewer ...
$site_config['BONUS_RARE_FACTOR']  = 2;   // ... earns this many times more


// ---- Thanks before download (added 27.11.2026) ----
$site_config['THANKS_REQUIRED'] = true;  // false = thanks is optional, download always open
$site_config['THANKS_RSS_FREE'] = true;  // RSS / passkey downloads need no thanks


// ---- Seed bonus shop (added 27.11.2026) - price 0 = item not offered ----
$site_config['BONUS_PRICE_UP1']    = 100;   // 1 GB upload
$site_config['BONUS_PRICE_UP10']   = 900;   // 10 GB upload
$site_config['BONUS_PRICE_INVITE'] = 500;   // one invite
$site_config['BONUS_PRICE_FL24']   = 400;   // personal freeleech 24 h
$site_config['BONUS_PRICE_HNR']    = 300;   // remove one Hit & Run
$site_config['BONUS_PRICE_VIP7']   = 1000;  // VIP 7 days (class DONATE_VIP_CLASS)
$site_config['BONUS_PRICE_TITLE']  = 2000;  // custom title
$site_config['BONUS_GIFT_MIN']     = 10;    // smallest gift to another member
$site_config['BONUS_VIEW_OTHERS_CLASS'] = 6; // staff from this class can open seedbonus.php?id=X

// ---- buying invites ----
$site_config['BONUS_INVITE_MAX']       = 2;    // invites a member can buy ...
$site_config['BONUS_INVITE_PERIOD']    = 30;   // ... within this many days
$site_config['BONUS_INVITE_MIN_CLASS'] = 1;    // lowest class that can buy invites
$site_config['BONUS_INVITE_MIN_DAYS']  = 30;   // account at least this many days old
$site_config['BONUS_INVITE_MIN_RATIO'] = 1.0;  // ratio at least (checked after 1 GB downloaded)
$site_config['BONUS_INVITE_BAD_DAYS']  = 180;  // invited members of the last N days are checked


// ---- Download slots (added 27.11.2026) ----
// start slots per class; a class that is not listed has no limit
// (classes: 1 User, 2 Power User, 3 VIP, 4 Uploader, 5+ staff)
$site_config['SLOTS_ENABLED']       = true;
$site_config['SLOTS_CLASS']         = array(1 => 4, 2 => 6);
$site_config['SLOTS_STEP_DAYS']     = 14;    // every 14 days ...
$site_config['SLOTS_STEP']          = 2;     // ... +2 slots
$site_config['SLOTS_STEP_MIN_DONE'] = 2;     // if at least 2 finished downloads were seeded to the end, no H&R, no warning
$site_config['SLOTS_MAX_EXTRA']     = 8;     // at most 8 extra slots (User: 4 -> 12)
$site_config['SLOTS_HNR_BASE']      = true;  // with an active H&R only the start slots count
$site_config['SLOTS_EDIT_CLASS']    = 5;     // moderators and higher can set slots by hand
$site_config['SLOTS_STAFF_FORM']    = true; // set to true after admin-modtasks.php is updated

// ---- Double upload "x2" (added 27.11.2026) ----
$site_config['DOUBLEUP_FACTOR']     = 2;     // upload on x2 torrents counts this many times

// staff with edit_torrents can always set it; 0 = nobody else
$site_config['DOUBLEUP_SET_CLASS'] = 0;   // e.g. 4 = uploaders too (they also profit from it while seeding)

// ---- Side blocks ----
$site_config['ONLINE_NOW_MINUTES']  = 15;    // "Online users" block: active in the last N minutes
$site_config['SEEDWANTED_EXTERNAL'] = false; // "Seeders wanted" block: also external torrents


// ---- Site settings page (added 27.11.2026) ----
// lowest class that can open Admin CP -> Site settings (only here, never in the panel)
$site_config['SITE_SETTINGS_CLASS'] = 7;

// ---- Snow effect (added 27.11.2026) - optional, can also be set in Admin CP -> Site settings -> Blocks ----
$site_config['SNOW_MODE'] = 'auto';  // 'auto' = only in the season, 'on' = always, 'off' = never
$site_config['SNOW_FROM'] = 1201;    // season start MMDD (01 December)
$site_config['SNOW_TO']   = 115;     // season end MMDD (15 January)

// Password hashing - Once set, cannot be changed without all users needing to reset their passwords
   $site_config["passhash_method"] = "argon2id";
//$site_config["passhash_method"] = "argon2"; // argon2. Modern hashing
