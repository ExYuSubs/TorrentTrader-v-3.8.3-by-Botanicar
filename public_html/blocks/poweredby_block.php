<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#
#
#  29.11.2026 - every logo sits in its own navy carbon button (200 x 90 px),
#  in the colours of the theme:
#   - the logo is scaled to fit and centred, never stretched
#   - hover: the button lifts and gets a blue frame
#   - dark logos ('glow' => true) get a thin light outline so they stay
#     readable on the dark carbon
#  New logo: add one line to $tt_powered_by below.
#

begin_block("Powered By");

// link, picture, title, light outline for dark logos
$tt_powered_by = array(
	array('url' => 'http://www.php.net',       'img' => 'https://i.postimg.cc/k5qvQhVq/php85.png',     'title' => 'PHP Hypertext Preprocessor', 'glow' => true),
	array('url' => 'https://www.mysql.com/',   'img' => 'https://i.postimg.cc/nzKh3zt6/mysql.png',     'title' => 'My SQL',                     'glow' => false),
	array('url' => 'https://torrenttrader.uk', 'img' => '../images/logo.webp',                         'title' => 'TorrentTrader basic point',  'glow' => false),
	array('url' => 'https://ft.netmicro.org',  'img' => 'https://i.postimg.cc/FKYsBhJm/BM-logo.png',   'title' => 'MicroMonkey homepage',       'glow' => true),
	array('url' => 'https://exyusubs.com',     'img' => 'https://i.postimg.cc/wTCQmf0z/EYB-logon.png', 'title' => 'Botanicar homepage',         'glow' => false),
);
?>
<style>
.tt-pb{display:flex;flex-direction:column;align-items:center;gap:8px;padding:10px 0}
.tt-pb a{position:relative;width:200px;max-width:100%;height:50px;box-sizing:border-box;display:flex;align-items:center;justify-content:center;padding:6px 8px;border-radius:8px;
	background:radial-gradient(ellipse at 50% 40%,rgba(120,170,255,.10),transparent 70%),
		repeating-linear-gradient(45deg,rgba(255,255,255,.04) 0 2px,transparent 2px 5px),
		repeating-linear-gradient(-45deg,rgba(0,0,20,.30) 0 2px,transparent 2px 5px),
		linear-gradient(160deg,#1d3260,#14254a 55%,#0d1a36);
	border:1px solid #2a4170;
	box-shadow:inset 0 1px 0 rgba(160,200,255,.10),inset 0 -2px 6px rgba(0,0,0,.45),0 4px 12px rgba(0,0,0,.35);
	transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease}
.tt-pb a img{display:block;max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain;
	filter:drop-shadow(0 2px 4px rgba(0,0,0,.5));transition:filter .2s ease}
.tt-pb a.tt-pb-glow img{filter:drop-shadow(0 0 1px rgba(255,255,255,.95)) drop-shadow(0 0 1px rgba(255,255,255,.95)) drop-shadow(0 0 6px rgba(255,255,255,.25))}
.tt-pb a:hover,.tt-pb a:focus-visible{transform:translateY(-2px);border-color:#4c9be8;outline:none;
	box-shadow:inset 0 1px 0 rgba(255,255,255,.08),0 0 0 3px rgba(76,155,232,.18),0 8px 18px rgba(0,0,0,.45)}
.tt-pb a:hover img{filter:drop-shadow(0 2px 6px rgba(76,155,232,.35)) brightness(1.08)}
.tt-pb a.tt-pb-glow:hover img{filter:drop-shadow(0 0 1px rgba(255,255,255,.95)) drop-shadow(0 0 1px rgba(255,255,255,.95)) drop-shadow(0 0 8px rgba(76,155,232,.45))}
@media (prefers-reduced-motion:reduce){.tt-pb a,.tt-pb a img{transition:none}.tt-pb a:hover{transform:none}}
</style>

<div class="tt-pb">
<?php foreach ($tt_powered_by as $pb): ?>
	<a href="<?php echo htmlspecialchars($pb['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"<?php echo $pb['glow'] ? ' class="tt-pb-glow"' : ''; ?> title="<?php echo htmlspecialchars($pb['title'], ENT_QUOTES, 'UTF-8'); ?>">
		<img src="<?php echo htmlspecialchars($pb['img'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pb['title'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
	</a>
<?php endforeach; ?>
</div>

<?php
end_block();
?>
