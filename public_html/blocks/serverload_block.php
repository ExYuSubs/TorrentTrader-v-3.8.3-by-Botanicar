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
#  Changes (18.11.2026, same font size everywhere):
#   - "font:normal 11px Tahoma" and <font color> removed; values are shown in a
#     label / value list with the theme's font, size and colours (ui.css)
#   - PHP 8.5: no warnings when "uptime", /etc/lsb-release or /proc/meminfo
#     give an unexpected answer (values show "--")
#
#  Changes (27.11.2026, side block look - ui.css section 20):
#   - load now / 5 min / 15 min as three tiles
#   - CPU bar (load of the last minute divided by the number of CPU cores
#     from /proc/cpuinfo) and RAM bar; green up to 60%, yellow up to 85%,
#     red above
#   - uptime as a row, operating system in a dotted note
#


// SERVER LOAD BLOCK
if (get_user_class() >= 6)
{
	begin_block(T_("SERVER_LOAD"));

	if (strtoupper(substr(PHP_OS, 0, 3)) == "WIN") {
		if (!class_exists("COM"))
			echo "COM support not available.";
		else {
			function mkprettytime2($s){
				foreach (array("60:sec","60:min","24:hour","1:day") as $x) {
					$y = explode(":", $x);
					if ($y[0] > 1) {
						$v = $s % $y[0];
						$s = floor($s / $y[0]);
					} else
						$v = $s;
					$t[$y[1]] = $v;
				}

				if ($t['week'] > 1 || $t['week'] == 0) $wk = " weeks";
				else $wk = " week";
				if ($t['day'] > 1 || $t['day'] == 0) $day = " days";
				else $day = " day";
				if ($t['hour'] > 1 || $t['hour'] == 0) $hr = " hrs";
				else $hr = " hr";
				if ($t['min'] > 1 || $t['min'] == 0) $min = " mins";
				else $min = " min";
				if ($t['sec'] > 1 || $t['sec'] == 0) $sec = " secs";
				else $sec = " sec";

				if ($t["month"])
					return "{$t['month']}$mth {$t['week']}$wk {$t['day']}$day ".sprintf("%d$hr %02d$min %02d$sec", $t["hour"], $t["min"], $t["sec"], $f["month"]);
				if ($t["week"])
					return "{$t['week']}$wk {$t['day']}$day ".sprintf("%d$hr %02d$min %02d$sec", $t["hour"], $t["min"], $t["sec"], $f["month"]);
				if ($t["day"])
					return "{$t['day']}$day ".sprintf("%d$hr %02d$min %02d$sec", $t["hour"], $t["min"], $t["sec"]);
				if ($t["hour"])
					return sprintf("%d$hr %02d$min %02d$sec", $t["hour"], $t["min"], $t["sec"]);
				if ($t["min"])
					return sprintf("%d$min %02d$sec", $t["min"], $t["sec"]);
				return $t["sec"].$sec;
			}

			if (version_compare(PHP_VERSION, '5.0.0', '<'))
				require("backend/serverload4.php");
			else
				require("backend/serverload5.php");
		}
	} else {
		// Users and load information ("--" when uptime cannot be read)
		$up = "--";
		$users = array("NA", "--");
		$loadnow = $load5 = $load15 = "--";
		$reguptime = @exec("uptime");
		if ($reguptime) {
			if (preg_match("/up (.*), *(\d) (users?), .*: (.*), (.*), (.*)/", $reguptime, $uptime)) {
				$up = preg_replace("!(\d\d):(\d\d)!", '\1h\2m', $uptime[1]);
				$users[0] = $uptime[2];
				$users[1] = $uptime[3];
				$loadnow = $uptime[4];
				$load5 = $uptime[5];
				$load15 = $uptime[6];
			}
		} else {
			$up = "--";
			$users[0] = "NA";
			$users[1] = "--";
			$loadnow = "NA";
			$load5 = "--";
			$load15 = "--";
		}

		// Operating system
		$temp = @file_get_contents("/proc/version");
		if ($temp) {

			$osarray = explode(" ", $temp);

			$distros = array(
				"Gentoo", "/etc/gentoo-release",
				"Fedora Core", "/etc/fedora-release",
				"Slackware", "/etc/slackware-version",
				"Cobalt", "/etc/cobalt-release",
				"Debian", "/etc/debian_version",
				"Mandrake", "/etc/mandrake-release",
				"Mandrake", "/etc/mandrakelinux-release",
				"Yellow Dog", "/etc/yellowdog-release",
				"Red Hat", "/etc/redhat-release",
				"Arch Linux", "/etc/arch-release"
			);

			$distro = "";
			if (file_exists("/etc/lsb-release")) {
				$lsb = file_get_contents("/etc/lsb-release");
				$distro = preg_match('!DISTRIB_DESCRIPTION="(.*)"!', $lsb, $m) ? $m[1] : "";
			} else do {
				if (file_exists($distros[1])) {
					$distro = file_get_contents($distros[1]);
					$distro = "$distros[0] ".preg_replace("/[^0-9]*([0-9.]+)[^0-9.]{0,1}.*/", "\\1", $distro);
					break;
				}
				array_shift($distros); array_shift($distros);
			} while (count($distros));

			if (!$distro) {
				$distro = "Unknown Distro";
			}

			$operatingsystem = "$distro ($osarray[0] $osarray[2])";

		} else {
			$operatingsystem = "(N/A)";
		}

		// RAM usage
		$meminfo = (string) @file_get_contents("/proc/meminfo");
		$memKb = static function ($name) use ($meminfo) {
			return preg_match("!^" . $name . ":\s*(\d+) kB!m", $meminfo, $m) ? (int) $m[1] * 1024 : 0;
		};
		$memtotalB = $memKb("MemTotal");
		$memused  = mksize(max(0, $memtotalB - $memKb("MemFree") - $memKb("Buffers") - $memKb("Cached")));
		$memtotal = mksize($memtotalB);

		$h = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };

		// CPU: load of the last minute / number of cores (no value -> no bar)
		$cores = max(1, (int) preg_match_all('/^processor\s*:/m', (string) @file_get_contents("/proc/cpuinfo")));
		$cpupct = is_numeric($loadnow) ? min(100, (int) round((float) $loadnow / $cores * 100)) : null;
		$rampct = $memtotalB > 0 ? min(100, (int) round(max(0, $memtotalB - $memKb("MemFree") - $memKb("Buffers") - $memKb("Cached")) / $memtotalB * 100)) : null;
		$level = static function ($pct) {
			return $pct === null ? 'var(--text-muted)' : ($pct < 60 ? 'var(--success)' : ($pct < 85 ? 'var(--warning)' : 'var(--danger)'));
		};
		$meter = static function ($icon, $label, $value, $pct) use ($level) {
			$c = $level($pct);
			return "<div><div class='sb-row' style='border:0;padding-bottom:3px'><span class='sb-ring is-xs' style='--c:$c'><i class='fa-solid $icon'></i></span><span class='sb-lbl'>$label</span><b>$value</b></div>"
				. ($pct !== null ? "<div class='sb-meter' style='--c:$c'><span style='width:$pct%'></span></div>" : "") . "</div>";
		};

		echo "<div class='sb'>";
		echo "<div class='sb-tiles'>"
			. "<div class='sb-tile' style='--c:" . $level($cpupct) . "'><i class='fa-solid fa-gauge'></i><b>" . $h($loadnow) . "</b><span title='" . T_("CURRENT_LOAD") . "'>" . tt_t("SB_LOAD_NOW", "now") . "</span></div>"
			. "<div class='sb-tile' style='--c:var(--info)'><i class='fa-solid fa-gauge-simple'></i><b>" . $h($load5) . "</b><span title='" . T_("LOAD_5_MINS") . "'>" . tt_t("SB_LOAD_5", "5 min") . "</span></div>"
			. "<div class='sb-tile' style='--c:var(--link)'><i class='fa-solid fa-gauge-simple-high'></i><b>" . $h($load15) . "</b><span title='" . T_("LOAD_15_MINS") . "'>" . tt_t("SB_LOAD_15", "15 min") . "</span></div>"
			. "</div>";
		echo $meter('fa-microchip', "<span title='$cores " . tt_t("SB_CORES", "cores") . "'>" . tt_t("SB_CPU_LOAD", "CPU") . "</span>", $cpupct === null ? "--" : "$cpupct%", $cpupct);
		echo $meter('fa-memory', "<span title='" . T_("RAM_USED") . "'>" . tt_t("SB_RAM", "RAM") . "</span>", $memused . " / " . $memtotal, $rampct);
		echo "<div class='sb-rows'><div class='sb-row'><span class='sb-ring is-xs'><i class='fa-regular fa-clock'></i></span><span class='sb-lbl'>" . T_("UPTIME") . "</span><b>" . $h($up) . "</b></div></div>";
		echo "<div class='sb-note' title='" . T_("OPERATING_SYSTEM") . "'><i class='fa-brands fa-linux'></i>" . $h($operatingsystem) . "</div>";
		echo "</div>";

	}
	end_block();
}
?>