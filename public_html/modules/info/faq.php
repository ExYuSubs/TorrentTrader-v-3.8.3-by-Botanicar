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
#  Changes (18.11.2026, Font Awesome round 2):
#   - images/faq/updated.png and images/faq/new.png -> coloured badges with an icon
#   - contents: list with Font Awesome icons instead of nested <ul style=...>
#   - every question is a card; "Top" link is a small button with an arrow
#   - PHP 8.5: categories without questions and orphaned questions no longer give warnings
#

require_once("backend/functions.php");
dbconn();

stdhead(T_("FAQ"));

$faq_categ = array();

$res = SQL_Query_exec("SELECT `id`, `question`, `flag` FROM `faq` WHERE `type`='categ' ORDER BY `order` ASC");
while ($arr = mysqli_fetch_assoc($res)) {
	$faq_categ[$arr['id']]['title'] = $arr['question'];
	$faq_categ[$arr['id']]['flag']  = $arr['flag'];
}

$res = SQL_Query_exec("SELECT `id`, `question`, `answer`, `flag`, `categ` FROM `faq` WHERE `type`='item' ORDER BY `order` ASC");
while ($arr = mysqli_fetch_assoc($res)) {
	$faq_categ[$arr['categ']]['items'][$arr['id']] = array(
		'question' => $arr['question'],
		'answer'   => $arr['answer'],
		'flag'     => $arr['flag'],
	);
}

// questions whose category does not exist are not shown
foreach ($faq_categ as $id => $cat) {
	if (!array_key_exists("title", $cat))
		unset($faq_categ[$id]);
}

/** Badge for a question: flag 2 = updated, 3 = new. */
function faq_badge($flag) {
	if ($flag == "2")
		return " <span class='tt-badge tt-badge-info'><i class='fa-solid fa-rotate'></i>" . tt_t("FAQ_UPDATED", "Updated") . "</span>";
	if ($flag == "3")
		return " <span class='tt-badge tt-badge-success'><i class='fa-solid fa-star'></i>" . tt_t("FAQ_NEW", "New") . "</span>";
	return "";
}

if ($faq_categ) {

	//==| Contents
	begin_frame(T_("CONTENTS"));
	echo "<a id='top'></a>";
	echo "<div class='tt-grid'>";
	foreach ($faq_categ as $id => $cat) {
		if ($cat['flag'] != "1")
			continue;
		echo "<div class='tt-card'>";
		echo "<div class='tt-card-head'><i class='fa-solid fa-folder-open'></i><a href='#section$id'>" . stripslashes($cat['title']) . "</a></div>";
		echo "<ul class='tt-side-menu' style='border:0;border-radius:0'>";
		foreach ($cat['items'] ?? array() as $id2 => $item) {
			if ($item['flag'] == "0")
				continue;
			echo "<li><a href='#section$id2'><i class='fa-regular fa-circle-question'></i><span>" . stripslashes($item['question']) . faq_badge($item['flag']) . "</span></a></li>";
		}
		echo "</ul></div>";
	}
	echo "</div>";
	end_frame();

	//==| Questions and answers
	foreach ($faq_categ as $id => $cat) {
		if ($cat['flag'] != "1")
			continue;
		begin_frame(stripslashes($cat['title']));
		echo "<a id='section$id'></a>";
		foreach ($cat['items'] ?? array() as $id2 => $item) {
			if ($item['flag'] == "0")
				continue;
			echo "<div class='tt-card' id='section$id2'>";
			echo "<div class='tt-card-head'><i class='fa-regular fa-circle-question'></i><span>" . stripslashes($item['question']) . faq_badge($item['flag']) . "</span>"
				. "<span class='tt-spacer'></span><a href='#top' class='tt-icon-btn' title='Top'><i class='fa-solid fa-arrow-up'></i></a></div>";
			echo "<div class='tt-card-body'>" . stripslashes($item['answer']) . "</div>";
			echo "</div>";
		}
		end_frame();
	}
}

stdfoot();
?>
