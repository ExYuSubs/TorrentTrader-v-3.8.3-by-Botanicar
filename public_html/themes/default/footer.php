<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#       Theme: default           #
#================================#

function_exists('T_') or die;

			if ($site_config["MIDDLENAV"]){
				middleblocks();
			} //MIDDLENAV ON/OFF END
			?>
          </td>
          <!-- END MAIN COLUM -->
          <?php if ($site_config["RIGHTNAV"]){ ?>
          <!-- START RIGHT COLUMN -->
          <td valign="top" width="250">
		  <?php rightblocks(); ?>
          </td>
          <!-- END RIGHT COLUMN -->
          <?php } ?>
        </tr>
    </table>
  </div>
<!-- End Content -->
      <?php
      // Content a page gives to the footer (the start page: the disclaimer),
      // centred between the blocks and "Powered by".
      if (!empty($GLOBALS["tt_footer_before"])) {
          echo "<div class='tt-footer-before' style='max-width:1260px;margin:24px auto 30px;padding:0 12px'>" . $GLOBALS["tt_footer_before"] . "</div>";
      }
      ?>
      <!-- START FOOTER CODE -->
      <div class='credits'>
        <?php
        printf (T_("POWERED_BY_TT")."", $site_config["ttversion"]);
        if (!$site_config["MEMBERSONLY"] || $CURUSER) {
        print ("<br /><a href=\"https://www.torrenttrader.uk\" target=\"_blank\">www.torrenttrader.uk</a> -|- <a href='rss.php'>".T_("RSS_FEED")."</a> -|- <a href='rss.php?custom=1'>".T_("FEED_INFO")."</a><br />");
        }
        ?>
      </div>
      <!-- END FOOTER CODE -->
</div>
<!-- JS -->

<script src="<?php echo $site_config["SITEURL"]; ?>/themes/default/js/toggle.js?v=2"></script>

<!-- ===== SEARCH MODAL ===== -->
<div class="sm-overlay" id="searchModal" aria-hidden="true">
  <div class="sm-box" role="dialog" aria-modal="true" aria-labelledby="smTitle">
    <div class="sm-head">
      <h5 class="sm-title" id="smTitle"><i class="fa fa-search"></i> <?php echo T_("SEARCH_TORRENTS");?> </h5>
      <button type="button" class="sm-close" data-sm-close aria-label="CLOSE">&times;</button>
    </div>

    <form action="torrents-search.php" method="get">
      <div class="sm-body">
        <input type="text" name="search" class="sm-input" id="smSearchInput"
               placeholder="Search in torrents..." required>

        <div class="sm-row">
          <div class="sm-col">
            <select name="cat" class="sm-select">
              <option value="0"> ALL CATEGORIES </option>
              <?php
              $cats = genrelist();
              foreach ($cats as $c) {
                  echo "<option value='".(int)$c["id"]."'>".htmlspecialchars($c["parent_cat"].": ".$c["name"])."</option>";
              }
              ?>
            </select>
          </div>
          <div class="sm-col">
            <select name="incldead" class="sm-select">
              <option value="0"> ACTIVE TORRENTS </option>
              <option value="1"> INCLUDE DEAD TORRENTS </option>
              <option value="2"> ONLY DEAD TORRENTS </option>
            </select>
          </div>
          <div class="sm-col">
            <select name="freeleech" class="sm-select">
              <option value="0"> INCLUDE FREELEECH TORRENTS </option>
              <option value="2"> FREELEECH TORRENTS ONLY </option>
            </select>
          </div>
        </div>
      </div>

      <div class="sm-foot">
        <button type="submit" class="sm-btn"><i class="fa fa-search"></i> SEARCH </button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var modal = document.getElementById('searchModal');
  if (!modal) return;
  var input = document.getElementById('smSearchInput');

  function openModal() {
    modal.classList.add('sm-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('sm-lock');
    setTimeout(function () { input && input.focus(); }, 30);
  }
  function closeModal() {
    modal.classList.remove('sm-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('sm-lock');
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-sm-open], [data-target="#searchModal"], a[href="#searchModal"]');
    if (t) { e.preventDefault(); openModal(); return; }
    // Close ONLY with the red X button
    if (e.target.closest('[data-sm-close]')) closeModal();
  });
})();
</script>
<!-- ===== END SEARCH MODAL ===== -->
<?php if (function_exists('tt_announcements_render')) echo tt_announcements_render(); ?>

</body>
</html>
<?php ob_end_flush(); ?>
