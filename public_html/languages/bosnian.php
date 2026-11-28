<?php
#===============================================================#
#  Bosanski jezicki fajl                                	#
#---------------------------------------------------------------#
#  TorrentTrader v3.x                                   	#
#  http://www.torrenttrader.uk                         		#
#---------------------------------------------------------------#
#  Last Changed: 2022-11-30 by M-Jay                    	#
#  Contributors: M-Jay, SpiritBlue,STorrents2020,Botanicar	#
#===============================================================#

$LANG = array();

//===| Postavke sajta za tekstove ispod
//---| Jezicki fajl se nekad ucitava UNUTAR funkcije (npr. cleanup salje PM na jeziku korisnika),
//---| pa tamo $site_config ne postoji -> "Undefined variable $site_config" u error logu.
//---| Zato vrijednosti uzimamo iz $GLOBALS, sa rezervnim vrijednostima ako nesto fali.
$_lang_cfg = (isset($GLOBALS['site_config']) && is_array($GLOBALS['site_config'])) ? $GLOBALS['site_config'] : array();
$_lang_sitename   = !empty($_lang_cfg['SITENAME']) ? $_lang_cfg['SITENAME'] : 'ExYuSubs';
$_lang_new_time   = isset($_lang_cfg['new_torrent_time']) ? (int)$_lang_cfg['new_torrent_time'] : 86400;
$_lang_dead_time  = isset($_lang_cfg['max_dead_torrent_time']) ? (int)$_lang_cfg['max_dead_torrent_time'] : 21600;
$_lang_img_max    = isset($_lang_cfg['image_max_filesize']) ? (int)$_lang_cfg['image_max_filesize'] : 524288;
$_lang_img_max_tx = function_exists('mksize') ? mksize($_lang_img_max) : round($_lang_img_max / 1024) . ' KB';

//===| UTF-8 konekcija za CIJELI sajt
//---| Jezicki fajl ucitava dbconn() na svakoj stranici odmah nakon spajanja na bazu.
//---| Stranice koje same ne pozovu mysqli_set_charset() bi inace upisivale slova č ć š ž đ
//---| pogresno (npr. "Novi Älan zajednice ... pridruÅ¾io" u shoutboxu). Ovim se to vise ne moze desiti.
if (!empty($GLOBALS["DBconnector"]) && $GLOBALS["DBconnector"] instanceof mysqli) {
	@mysqli_set_charset($GLOBALS["DBconnector"], "utf8mb4");
}
$LANG["PLURAL_FORMS"] = "n != 1";
$LANG["000"] = "000";

//==| New Added
$LANG['CAT_ALL_IN_GROUP'] = "Prikaži sve";
$LANG['ACP_ED_PREVIEW'] = "Pregled";
$LANG['ACP_ED_SOURCE']  = "HTML izvor";
$LANG["FORUM_BY"] = "od";
$LANG["TEXT_CRAWLER"] = "<i class='fa-brands fa-patreon'></i> Podržite ".$_lang_sitename." na <a href='donate.php'><b>Patreonu</b></a> - povežite Patreon nalog i VIP status, bonus poeni, upload i lični freeleech dodjeljuju se <b>automatski</b>!";
$LANG["DELETE_CHECKED"] = "Izbriši označeno";
$LANG["SNATCHES_REGISTERED"] = "zabilježenih preuzimanja";
$LANG["MEMBERS_ONLINE"] = "Članovi online";
$LANG["MEMBERS_ONLINE_LAST_DAY"] = "Članovi online u posljednja 24 sata";
$LANG["SIMILAR_TORRENTS"] = "Slični torrenti!";
$LANG["TEXT"] = "Tekst";
$LANG["SEARCHED_WORDS"] = "TRAŽENE RIJEČI";
$LANG["MOST_SEARCHED_WORDS"] = "Najtraženije riječi";
$LANG["SEARCHED_BY"] = "Tražio";
$LANG["SEARCHED_AT"] = "Vrijeme pretrage";
$LANG["INVALID_COVER_URL"] = "Niste unijeli ispravan URL za sliku omota!";
$LANG["BONUS_POINTS_FOR_SEEDING"] = "Bonus poena za seeding";
$LANG["POSTING_DISABLED"] = "Žao nam je, ova funkcija je privremeno onemogućena";
$LANG["MESSAGES_DISABLED"] = "Zabranjeno vam je slanje poruka";
$LANG["ONLINE_VIP"] = "Online VIP+ članovi";
$LANG["VIP_UPL_CHAT"] = "VIP i Uploader chat";
$LANG["AT_LEAST"] = "najmanje";
$LANG["OF_SEED_TIME"] = "vremena seedanja";
$LANG["TDAY"] = "dan";
$LANG["TDAYS"] = "dana";
$LANG["TYEAR"] = "godina";
$LANG["TYEARS"] = "godina";
$LANG["HELP"] = "Pomoć";
$LANG["DONATIONS_CLOSED"] = "Donacije su zatvorene";
$LANG["CLICK_TO_RENEW_VIP"] = " Za obnovu VIP statusa kliknite";
$LANG["RESET_RATINGS"] = "Resetuj ocjene";
$LANG["VIEW_TRACKERS_LIST"] = "Prikaži listu trackera";
$LANG["VIEW_FILE_LIST"] = "Prikaži listu fajlova";
$LANG["VIEW_PEERS_LIST"] = "Prikaži listu peerova";
$LANG["VIEW_NFO"] = "Prikaži NFO fajl";
$LANG["TORRENT_NO_VIEWS"] = "Ovaj torrent još nema pregleda";
$LANG["VIEW_PROFILE_VIEWS"] = "Prikaži ko je gledao profil";
$LANG["VIEW_IP_LOG"] = "Prikaži log IP adresa";
$LANG["VIEW_INVITEES_LOG"] = "Prikaži log pozvanih";
$LANG["VIEW_LOCAL_ACTIVITY"] = "Prikaži lokalnu aktivnost";
$LANG["VIEW_UPLOADED_TORRENTS"] = "Prikaži postavljene torrente";
$LANG["VIEW_PRIVATE_MESSAGES"] = "Prikaži privatne poruke";
$LANG["VIEW_HNR_RECORDINGS"] = "Prikaži Hit and Run zapise";
$LANG["ASK_FOR_HELP"] = "Zatražite pomoć";
$LANG["FIRST_TYPE_YOUR_NAME"] = "Prvo upišite svoje ime";
$LANG["THEN_WRITE_YOUR_NOTE"] = "zatim napišite sadržaj bilješke";
$LANG["THE_HNR_RECORDINGS"] = "Hit and Run zapisi";
$LANG["TOTAL_SEED_TIME"] = "Ukupno vrijeme seedanja";
$LANG["SHOUTINFO"] = "<span style='color:red'><b><u>Pravila Shoutboxa</u></b>   ---> <img src=images/smilies/orcas.gif> Zabranjeno je koristiti ! --> <i>Psovke, lične napade, vrijeđanje i spam</i> . Zabranjeno je objavljivati linkove ka drugim trackerima ! <img src=images/smilies/ok-hand.gif></span>";
$LANG["COVER_IMAGE_LINK"] = "Link slike omota";
$LANG["COVER_IMAGE_UPLOAD"] = "Postavljanje slike omota";
$LANG["POSTER_IMAGE_UPLOAD"] = "Postavljanje postera";
$LANG["GO_UP"] = "Nazad na vrh";
$LANG["NO_PM_WRITE"] = "<h3>Vaš korisnički status ne dozvoljava ovu funkciju.</h3>";
$LANG["ONLINE_USERS_TODAY"] = "Korisnika online danas";

//--> IMDb
$LANG["IMDB"] = "Internet Movie Database:";
$LANG["IMDB_RELEASED"] = "Premijera";
$LANG["IMDB_RATED"] = "Ocjena";
$LANG["IMDB_GENRE"] = "Žanr";
$LANG["IMDB_DIRECTOR"] = "Režiser";
$LANG["IMDB_YEAR"] = "Godina";
$LANG["IMDB_WRITER"] = "Scenarista";
$LANG["IMDB_RUNTIME"] = "Trajanje";
$LANG["IMDB_VOTES"] = "Glasova";
$LANG["IMDB_ACTORS"] = "Glumci";
$LANG["IMDB_PLOT"] = "Radnja";
$LANG["IMDB_SHORT"] = "IMDb";
$LANG["IMDB_LASTUPDATED"] = "Posljednje ažuriranje";

//==| Advanced Sttas Block
$LANG["S_UPLOADED"] = "Postavljeno";
$LANG["S_UPLOADED_TODAY"] = "Postavljeno danas";
$LANG["S_REGISTERED"] = "Registrovano";
$LANG["S_REG_TODAY"] = "Novi danas";
$LANG["S_WARNED"] = "Upozoreni";
$LANG["S_DISABLED"] = "Onemogućeni";
$LANG["S_USERS"] = "Korisnik";
$LANG["S_POWER_USERS"] = "Power User";
$LANG["S_ELITE_USERS"] = "Elite User";

//==| Reports
$LANG["DEALT_WITH"] = "Riješeno";
$LANG["REPORTED_BY"] = "Prijavio";
$LANG["MARK_COMPLETED"] = "Označi kao riješeno";
$LANG["NO_REPORTS_FOUND"] = "Nema pronađenih prijava";
$LANG["SURE_WANT_TO_REPORT_COMMENT"] = "Da li ste sigurni da želite prijaviti ovaj komentar";
$LANG["SURE_WANT_TO_REPORT_FORUM"] = "Da li ste sigurni da želite prijaviti sljedeći post na forumu";
$LANG["SURE_WANT_TO_REPORT_TORRENT"] = "Da li ste sigurni da želite prijaviti ovaj torrent";
$LANG["SURE_WANT_TO_REPORT_USER"] = "Da li ste sigurni da želite prijaviti ovog člana";
$LANG["DO_NOT_REPORT_LEECHERS"] = "Ne prijavljujte leechere, sistem će ih automatski riješiti";
$LANG["USER_REPORTED"] = "Prijavljen je korisnik";
$LANG["TORRENT_REPORTED"] = "Prijavljen je torrent";
$LANG["COMMENT_REPORTED"] = "Prijavljen je komentar br.";
$LANG["FORUM_REPORTED"] = "Prijavljen je post na forumu br.";
$LANG["ALREADY_REPORTED_USER"] = "Već ste prijavili ovog korisnika";
$LANG["ALREADY_REPORTED_TORRENT"] = "Već ste prijavili ovaj torrent";
$LANG["ALREADY_REPORTED_COMMENT"] = "Već ste prijavili komentar br.";
$LANG["ALREADY_REPORTED_FORUM"] = "Već ste prijavili post na forumu br.";
$LANG["YOU_HAVE_ALREADY_REPORTED"] = "Već ste prijavili";

//==| Invite Tree
$LANG["NOTHING_TO_SEE_HERE"] = "Ovdje nema ništa za prikaz";
$LANG["THIS_MEMBER_HAS_NO_INVITEES"] = "Ovaj član nema pozvanih korisnika";
$LANG["BACK_TO_USER_PROFILE"] = "Nazad na profil korisnika";
$LANG["INVITE_TREE_FOR"] = "Stablo pozivnica za";
$LANG["INVITED_MEMBERS"] = "Pozvani članovi";
$LANG["NOT_PERMISSION_TO_SEE_INVITEES"] = "Nemate dozvolu da vidite pozvane korisnike drugih članova";

//==| Member of the Month
$LANG["COMPETE_FOR_BONUS"] = "Pobjeda od 2000 Bonus Poena";
$LANG["LAST_MONTH_WINNER"] = "Pobjednik prošlog mjeseca";
$LANG["WITH"] = "sa";
$LANG["_POINTS"] = "poena";
$LANG["OF_SEEDBONUS_POINTS"] = " bonus poena";
$LANG["HE_WON"] = "Pobjeda je donijela";
$LANG["NO_USER_POINTS_YET"] = "Još nemamo statistiku za ovaj mjesec";
$LANG["NO_WINNER"] = "Nemamo pobjednika za prošli mjesec";
$LANG["TOP_5_THIS_MONTH"] = "Top Petorka ovog mjeseca";
$LANG["IF_YOU_WANT_TO_BE_WINNER"] = "Ako želite biti pobjednik ovog takmičenja";
$LANG["BE_THE_MOST_ACTIVE"] = "najaktivniji član ovog takmičenja";
$LANG["FOR_ACTIVITY_YOU_WILL_RECEIVE"] = "Za aktivnosti na ovom takmičenju ste nagradjeni sa";
$LANG["FOR_COMMENT_ON_SHOUTBOX"] = "poena za komentar na <b>Shoutbox</b>";
$LANG["FOR_NEW_POST_IN_FORUM"] = "poena za komentar na <b>Forum</b>";
$LANG["FOR_RATED_A_TORRENT"] = "poena za ocjenu na <b>Torrent</b>";
$LANG["FOR_COMMENT_A_TORRENT"] = "poena za komentar na <b>Torrent</b>";
$LANG["FOR_NEW_TOPIC_IN_FORUM"] = "poena za pravljenje nove teme na <b>Forum</b>";
$LANG["FOR_UPLOAD_A_TORRENT"] = "poena za postavljanje novog <b>Torrenta</b>";

//==| Top-10
$LANG["TOTAL_UPLOADED"] = "ukupno uploadovano";
$LANG["TOTAL_UPLOADED_PER_USER"] = "prosječan ukupni upload po korisniku, uz najmanje 1TB uploada i 100 korisnika";
$LANG["RATIO_WITH_MIN_100_USERS"] = "ratio, uz najmanje 1TB uploada, 1TB downloada i 100 korisnika";
$LANG["MOST_ACTIVE_TORRENTS"] = "Najaktivniji torrenti";
$LANG["MOST_DOWNLOADED_TORRENTS"] = "Najpreuzimaniji torrenti";
$LANG["MOST_DATA_TRANSFERED_TORRENTS"] = "Torrenti s najviše prenesenih podataka";
$LANG["BEST_SEEDED_TORRENTS"] = "Najbolje seedani torrenti";
$LANG["WITH_MIN_5_SEEDERS"] = "s najmanje 5 seedera";
$LANG["WORST_SEEDED_TORRENTS"] = "Najslabije seedani torrenti";
$LANG["WITH_MIN_5_LEECHERS"] = "s najmanje 5 leechera";
$LANG["UPLOADS"] = "Uploadi";
$LANG["FASTEST_UPLOADS"] = "Najbrži uploaderi";
$LANG["FASTEST_DOWNLOADS"] = "Najbrži downloaderi";
$LANG["BEST_SEEDERS"] = "Najbolji seederi";
$LANG["WORST_SEEDERS"] = "Najgori seederi";
$LANG["WITH_MIN_1GB_DOWN"] = "s najmanje 1 GB preuzetog";
$LANG["WITH_MORE_10GB_UPL"] = "s više od 10GB uploada";
$LANG["COUNTRIES"] = "Države";
$LANG["RANK"] = "Rang";
$LANG["TRAFFIC"] = "Promet";
$LANG["TOTAL"] = "Ukupno";
$LANG["FLAG"] = "Zastava";
$LANG["AVERAGE_UPLOAD"] = "Prosječan upload";

//==| Subtitles page
$LANG["SUB_UPLOADED_OK"] = "Titl je uspješno postavljen";
$LANG["NO_SUBTITLE_FOUND_WITH_THE_NAME"] = "Nije pronađen nijedan titl s nazivom";
$LANG["NO_SUBTITLES_FOUND"] = "Nije pronađen nijedan titl";
$LANG["SUBTITLE"] = "titl";
$LANG["OF_SUBTITLES"] = "titlova";
$LANG["SORRY_NO_SUBS"] = "Žao nam je, još nije postavljen nijedan titl";
$LANG["UPLOAD_SUBTITLES"] = "Postavi titlove";
$LANG["TOTAL_SIZE_SUBS"] = "Ukupna veličina titlova";
$LANG["FIRST_SELECT_SUBTITLE"] = "Prvo morate izabrati fajl s titlom, a zatim ga postaviti";
$LANG["BACK_TO_SUBTITLES"] = "Nazad na titlove";
$LANG["SUBTITLE_TO_BIG"] = "Titl je prevelik! Najveća dozvoljena veličina: 1 MB";
$LANG["DELETE_SUBTITLE"] = "Izbriši titl";

//==| Search torrents
$LANG["S_NAME_DESCR"] = "Ime i Opis";
$LANG["S_TOR_NAME"] = "Ime";
$LANG["S_TOR_DESCR"] = "Opis";
$LANG["S_TOR_GENRE"] = "Žanr";
$LANG["S_TOR_IMDB"] = "IMDb";
$LANG["S_ALL_CATS"] = "Sve kategorije";
$LANG["S_LOCAL_EXT"] = "Lokalni i Eksterni";
$LANG["S_LOCAL_ONLY"] = "Lokalni Torrenti";
$LANG["S_EXT_ONLY"] = "Eksterni Torrenti";
$LANG["S_ACTIVE_TOR"] = "Aktivni Torrenti";
$LANG["S_INCL_DEAD"] = "Uključujući mrtve torrente";
$LANG["S_ONLY_DEAD"] = "Samo mrtvi torrenti";
$LANG["S_FREE_OR_NOT"] = "Freeleech i Normalni torrenti";
$LANG["S_ONLY_FREE"] = "Samo Freeleech torrenti";
$LANG["S_NOT_FREE"] = "Samo Normalni torrenti";
$LANG["S_ALL_LANGUAGES"] = "Svi jezici";
$LANG["S_ALL_SUBTITLES"] = "Svi titlovi";
$LANG["S_ONLY_ROMANIAN"] = "Samo na Bosanskom";
$LANG["S_ONLY_ENGLISH"] = "Samo na Hrvatskom";
$LANG["S_ENGLISH_AND_ROMANIAN"] = "Samo na Srpskom";
$LANG["YOU_ARE_IN"] = "Vi ste na";
$LANG["SUBCATEGORIES"] = "Potkategorije";

//==| Donations page
$LANG["VIP_STATUS_INCLUDES"] = "VIP status uključuje";
$LANG["DONOR_STAR_FOREVER"] = "Donatorska značka pored imena (zvijezda, dijamant ili kruna)";
$LANG["TORRENTS_FREE_FOR_YOU"] = "Lični freeleech: 5, 10 ili 15 dana, zavisno od nivoa";
$LANG["VIP_NOT_SUBJECT_OF_HNR"] = "VIP članovi takođe moraju seedati - <b>Hit &amp; Run</b> pravilo važi za sve";
$LANG["IMMUNITY_TO_AUTOBAN"] = "VIP status traje dok ste aktivan patron, a nakon otkazivanja još onoliko koliko daje zadnja uplata";
$LANG["NO_WAITING_TIME"] = "Nema ograničenja vremena čekanja bez obzira na vaš omjer";
$LANG["SEE_MEMBERS_LIST"] = "Možete vidjeti blokove s informacijama i statistikom";
$LANG["SEE_STATISTICS"] = "<span style=color:red><b>Možete vidjeti statistiku stranice</b></span>";
$LANG["CUSTOM_DONATION"] = "Prilagođena donacija";
$LANG["AND_YOU_WILL_RECEIVE"] = "I dobit ćete";
$LANG["BONUS_POINTS"] = "bonus poena";
$LANG["GB_UPLOAD"] = "GB uploada";
$LANG["INVITES_TO_SITE"] = "Pozivnice na trackeru";
$LANG["DONATE_AND_HELP"] = "Donirajte i pomozite ".$_lang_sitename." da ostane živa!";
$LANG["WE_ACCEPT_DONATIONS"] = "Primamo donacije samo za pokrivanje troškova povezanih s radom stranice";
$LANG["IF_YOU_LIKE_OUR_SITE"] = "Ako vam se sviđa naš tracker, razmislite o donaciji kako biste nam pomogli platiti račune";
$LANG["IF_IS_ANOTHER_CURRENCY"] = "<div style='14px Verdana'>Patreon naplata se vrši mjesečno; nagrada se dodjeljuje nakon svake uspješne naplate</div>";
$LANG["FOR_EACH_EURO_DONATED"] = "<div style='14px Verdana'>Nivoi podrške (mjesečno preko Patreona):</div>
<table align='center'><tr><td>
• <b>2 €</b> - 1 mjesec VIP, 5000 poena, 5 GiB, 5 dana freeleech<br />
• <b>3 €</b> - 2 mjeseca VIP, 10000 poena, 10 GiB, 10 dana freeleech<br />
• <b>5 €</b> - 3 mjeseca VIP, 15000 poena, 15 GiB, 15 dana freeleech<br />
• preko <b>100 €</b> ukupno - trajni VIP i trofej značka
</td></tr></table>";
$LANG["VERY_IMPORTANT"] = "Veoma važna napomena";
$LANG["DO_NOT_LEAVE"] = "Povežite svoj Patreon nalog na stranici za donacije kako bi uplate bile automatski prepoznate";
$LANG["AFTER_A_DONATION"] = "Nakon uplate na Patreonu nagrada stiže automatski ako ste <a href='donate.php'>povezali Patreon nalog</a>. Nije potrebno slati poruku.";
$LANG["ACCOUNT_WILL_BE_UPDATED"] = "Ako uplata nije prepoznata, osoblje je može ručno povezati s vašim nalogom.";
$LANG["I_MADE_A_DONATION"] = "Donirao/la sam vam novac!";
$LANG["ANNOUNCE_A_DONATION"] = "Objavite donaciju";
$LANG["DONATIONS_ANNOUNCEMENTS"] = "Obavijesti o donacijama";
$LANG["WRITE_DONATION_DETAILS"] = "Molimo zapišite sljedeće detalje o donaciji";
$LANG["DONATION_DETAILS"] = "- Vaš nadimak na sajtu<br /> - Ime na Patreonu<br /> - Iznos i datum uplate<br />";
$LANG["DONOR_LENGHT"] = "Trajanje donacije";
$LANG["DONOR_AMOUNT"] = "Iznos donacije";
$LANG["IS_DONOR"] = "Je donator";


//==| Shoutbox
$LANG["COLOR"] = "Boja";
$LANG["SHOUTBOX_FOR"] = "Shoutbox za";
$LANG["PUBLIC"] = "Javni";
$LANG["VIP_CLASS"] = "VIP klasa";
$LANG["UPLOADER_CLASS"] = "Uploader klasa";
$LANG["MESSAGES_IN_VIP_SECTION"] = "Ima novih poruka u <b>VIP</b> sekciji";
$LANG["MESSAGES_IN_UPLOADER_SECTION"] = "Ima novih poruka u <b>Uploader</b> sekciji";

//==| Ratings
$LANG["NOT_YET_RATED"] = "Još nemamo podataka";
$LANG["ADD_RATING"] = "Ocijeni torrent";
$LANG["COOL"] = "Super!";
$LANG["PRETTY_GOOD"] = "Dobar";
$LANG["DECENT"] = "Prosječan";
$LANG["PRETTY_BAD"] = "Prihvatljiv";
$LANG["SUCKS"] = "Loš!";
$LANG["RATED_BY"] = "Ocijenjen od";
$LANG["USERS_HAVE_RATED"] = "korisnika je ocijenilo ovaj torrent";
$LANG["USER_HAVE_RATED"] = "korisnik je ocijenio ovaj torrent";

//==| Additions
$LANG["ALL_CLASSES"] = "Sve klase";
$LANG["POWERED"] = "Pokreće";
$LANG["CURRENT_TIME"] = "Trenutno vrijeme";
$LANG["NEW_MEMBERS"] = "Novi članovi";
$LANG["NEW_REGISTERED_MEMBERS"] = "Novi registrovani članovi";
$LANG["REGISTERED_TODAY"] = "Registrovani danas";
$LANG["IN_THE_LAST_7_DAYS"] = "U posljednjih sedmicu dana";
$LANG["IN_THE_LAST_30_DAYS"] = "U posljednjih mjesec dana";
$LANG["UPLOADED_IN_THE_PAST_24_HOURS"] = "Torrenti postavljeni u posljednja 24 sata";
$LANG["OCCUPIED"] = "Zauzeto";
$LANG["VIEW_FULL_NFO"] = "Prikaži cijeli NFO";
$LANG["TRACKERS_OFFLINE"] = "Svi trackeri<br />su <b>Offline</b>";
$LANG["EXTERNAL_TORRENT"] = "Eksterni torrent";
$LANG["UPDATE_STATS"] = "Ažuriraj statistiku";
$LANG["UPDATE"] = "Ažuriraj";
$LANG["USER_DETAILS"] = "Detalji korisnika";
$LANG["COMPLETED_ON"] = "Završeno";
$LANG["REPORT_THIS_COMMENT"] = "Prijavi ovaj komentar";
$LANG["POSTED_ON"] = "Objavljeno";
$LANG["HERE_ARE"] = "Ovdje je";
$LANG["INVALID"] = "Neispravno";
$LANG["_MEMBER"] = "član";
$LANG["_MEMBERS"] = "članova";
$LANG["SEE_VOTES"] = "Pogledaj glasove";
$LANG["NO_ONE_YET"] = "Još niko";
$LANG["THANKS_BY"] = "Zahvalili su se";
$LANG["UPLOADER_REPUTATION"] = "Ocjena uploadera";
$LANG["SAY_THANKS_WITH_REPUTATION"] = "Recite <b>Hvala</b> jednim poenom reputacije";
$LANG["GIVE_ONE_POINT"] = "Daj jedan poen";
$LANG["FREE_LEECH_TORRENT"] = "Freeleech torrent";
$LANG["ADD_THIS_TORRENT"] = "Dodaj ovaj torrent";
$LANG["_TO_"] = "u";
$LANG["THIS_TORRENT_IS_IN"] = "Ovaj torrent je već u";
$LANG["DELETE_FROM_LIST"] = "Izbriši ga sa liste";
$LANG["REGISTERED_MEMBERS"] = "Registrovani članovi";
$LANG["YOU_ARE_BANNED_ON_SHOUTBOX"] = "Zabranjen vam je Shoutbox do";
$LANG["THIS_MEMBER_HAS_NO_WARNINGS"] = "Ovaj član trenutno nema upozorenja";
$LANG["STICKY_MSG"] = "Bit će prikazan na vrhu liste";
$LANG["WILL_BE_SHOWN_AT"] = "Bit će prikazan na";
$LANG["BANNED_TORRENT_MESSAGE"] = "Ovaj torrent će trajno postati nevidljiv i neaktivan za sve korisnike";
$LANG["KEEP_NFO"] = "Zadrži NFO";
$LANG["UPDATE_NFO"] = "Ažuriraj NFO";
$LANG["UNKNOWN"] = "Nepoznato";
$LANG["IF_CHANGE_ADDRESS"] = "ako promijenite ovu adresu";
$LANG["AVATAR_USE_BITBUCKET"] = "<i>Za hosting avatara možete koristiti <a href='bitbucket.php' target='blank'><b>BitBucket</b></a>. Preporučena veličina: <b>150</b> x <b>250</b> px.<br />
Ako su dimenzije drugačije, slika će biti prilagođena za pravilan prikaz.</i>";
$LANG["BOLD"] = "Podebljano";
$LANG["ITALIC"] = "Kurziv";
$LANG["UNDERLINE"] = "Podvučeno";
$LANG["LIST"] = "Lista";
$LANG["QUOTE"] = "Citat";
$LANG["URL"] = "URL";
$LANG["VIDEO"] = "Video";
$LANG["GENRE_EXAMPLE"] = "Primjer: Akcija | Krimi | Komedija | Drama | Triler";
$LANG["FREELEECH_TORRENT"] = "Freeleech torrent";
$LANG["NFO_FILE"] = "NFO fajl";
$LANG["IMDB_LINK"] = "IMDb link";
$LANG["YOUTUBE_TRAILER"] = "YouTube trailer";
$LANG["DIRECT_DOWNLOAD_LINK"] = "Gledaj online";
$LANG["PUT_DIRECT_DOWNLOAD_LINK"] = "Zalijepite link za gledanje fajla online";
$LANG["BHSUBBED"] = "Titl na bosanskom";
$LANG["HRSUBBED"] = "Titl na hrvatskom";
$LANG["SRSUBBED"] = "Titl na srpskom";
$LANG["IMDB_LINK_MESSAGE"] = "Ovdje upišite puni link sa IMDb-a (samo za filmove i serije)";
$LANG["SHOWN_ON_TOP"] = "Slika će biti prikazana iznad opisa";
$LANG["PUT_YOUTUBE_LINK"] = "Ovdje upišite puni link sa YouTube-a";
$LANG["ROSUBBED_MSG"] = "Samo za materijale s bosanskim titlom";
$LANG["ENSUBBED_MSG"] = "Samo za materijale s hrvatskim titlom";
$LANG["ROENGSUBBED_MSG"] = "Samo za materijale sa srpskim titlom";
$LANG["ROSUBBED"] = "Bosanski titl";
$LANG["ENSUBBED"] = "Hrvatski titl";
$LANG["ROENGSUBBED"] = "Srpski titl";
$LANG["ROS"] = "Bosanski";
$LANG["ENS"] = "Hrvatski";
$LANG["ROENGS"] = "Srpski";
$LANG["STATUS"] = "Status";
$LANG["ANY"] = "Bilo koji";
$LANG["DISABLE_SELECTED_ACCOUNTS"] = "Onemogući izabrane naloge";
$LANG["ENABLE_SELECTED_ACCOUNTS"] = "Omogući izabrane naloge";
$LANG["NO_MEMBER_FOUND"] = "Nije pronađen nijedan član prema vašim kriterijima pretrage!";
$LANG["IP_MASK"] = "IP maska";
$LANG["INSTRUCTIONS"] = "Uputstvo";
$LANG["CONFIRMED"] = "Potvrđen";
$LANG["NFO_RIPPER"] = "NFO Ripper";
$LANG["THE_SUCKERS_ATTACK_HAS_BEGUN"] = "Pažnja! Neko ko misli da je haker pokušao je sebe unaprijediti u Staff";
$LANG["HAVE_A_NICE_DAY"] = "Vaše ime nije pronađeno na sigurnosnoj listi i ovaj nalog je onemogućen. Ugodan dan";
$LANG["DATE"] = "Datum";
$LANG["YOU_HAVE_UPLOADED"] = "Postavili ste";
$LANG["LINK"] = "Link";
$LANG["INVITATION_WAS_SENT"] = "Pozivnica je poslana";
$LANG["NOT_A_VALID_EMAIL"] = "To ne izgleda kao ispravna e-mail adresa";
$LANG["INVALID_USERNAME"] = "Neispravno korisničko ime";
$LANG["HELP_US_TO_KEEP"] = "Pomozite nam da ova<div style='margin-top:2px' align='center'>stranica opstane!</div>";
$LANG["PROMOTE_TO_VIP"] = "Pređite u VIP klasu
<div align='center'>i <span style='margin-left:3px; margin-right:3px'>preuzimajte</span> besplatno<span style='margin-left:2px'>!</span></div>";
$LANG["GUESTS"] = "Gosti";
$LANG["POSTS"] = "Postovi";
$LANG["ONLINE_RADIO"] = "Radio";
$LANG["OUR_MONTHLY_BILL"] = "Naš mjesečni račun";
$LANG["PROGRESS"] = "Napredak";
$LANG["SEND_INVITES"] = "Pošalji pozivnice";
$LANG["TOP_TEN"] = "Top 10";
$LANG["MEMBERS_LIST"] = "Lista članova";
$LANG["TAGS_PAGE"] = "Stranica tagova";
$LANG["REQUEST_HELP"] = "Ako se ne možete prijaviti na svoj nalog, zatražite pomoć";
$LANG["SIGNUP_HELP"] = "Ako ne možete registrovati novi nalog, zatražite pomoć putem e-maila na";
$LANG["SPAM"] = "Moguće je da ovaj e-mail završi kao spam, zato provjerite i Spam folder";
$LANG["REGISTRATION"] = "Za završetak registracije morate odgovoriti na e-mail za potvrdu";
$LANG["REFERER"] = "Referer link";
$LANG["REFERENCE_NUMBER"] = "Broj posjeta";
$LANG["REFERER_MSG"] = "Lista svih referera na ovoj stranici";
$LANG["RECOVER_HELP"] = "Ako ne možete povratiti svoj nalog, zatražite pomoć putem e-maila na";
$LANG["SEARCH_INSTRUCTIONS"] = "<div style='margin-top:7px'>• Polja ostavljena prazna bit će zanemarena.</div>\n
<div style='margin-top:7px'>• Znakovi <b>*</b> i <b>?</b> mogu se koristiti za pretragu u polju <b>Ime</b>, kao i više vrijednosti odvojenih razmacima.</div>\n
<div style='margin-left:12px'>(primjer: <span style='color:#0090FF'><b>Jim Max*</b></span> će prikazati korisnike s imenom <span style='color:#0090FF'><b>Jim</b></span> i one čija imena počinju sa <span style='color:#0090FF'><b>Max</b></span>).</div>\n
<div style='margin-top:7px'>• Za polja <b>Pridružen</b> i <b>Posljednja posjeta</b> datum morate upisati u formatu: <b>godina-mjesec-dan</b> (primjer: <span style='color:#0090FF'><b>2014-10-30</b></span>).</div>\n
<div style='margin-top:7px'>• Polje <b>Ratio</b> pored uobičajenih brojčanih vrijednosti prihvata i <span style='color:#0090FF'><b>Inf</b></span> i <span style='color:#0090FF'><b>---</b></span>.</div>\n
<div style='margin-top:7px'>• Vrijednosti za polja <b>Upload</b> i <b>Download</b> upisuju se u <b>GB</b> (primjer: za <b>10 GB</b> upišite samo <span style='color:#0090FF'><b>10</b></span>).</div>\n";

//==| Browser alert
$LANG["BROWSER_ALERT"] = "Upozorenje o pregledniku";
$LANG["YOUR_BROWSER_IS_OLD"] = "Vaš preglednik je odavno zastario";
$LANG["OLD_VERSION_NOT_WORK"] = "S ovom starom verzijom Internet Explorera ne možete pravilno koristiti ovu stranicu jer vam neke funkcije neće raditi<span style='margin-left:2px'>!</span>";
$LANG["WE_RECOMMEND_YOU"] = "Preporučujemo da instalirate jedan od ovih modernih preglednika";

//==| Modtasks
$LANG["USERNAME_MUST_WRITE_IN_SECURITY_LIST"] = "Korisničko ime mora biti upisano na sigurnosnu listu prije unapređenja u Super Moderatora ili više.
<div style='margin-top:5px'>Prvo se morate obratiti vlasniku da to uradi!</div>";

//==| Friends
$LANG["LIST_OF_FRIENDS"] = "Lista prijatelja";
$LANG["FRIENDS_LIST_IS_EMPTY"] = "Lista prijatelja je prazna";
$LANG["LIST_OF_BLOCKED_MEMBERS"] = "Lista blokiranih članova";
$LANG["BLOCKED_LIST_IS_EMPTY"] = "Lista blokiranih članova je prazna";
$LANG["BROWSE_MEMBERS_LIST"] = "Pregledaj listu članova";

//==| IP Check
$LANG["NUMBER_WAS_REACHED"] = "Dostignut je najveći broj naloga za IP";
$LANG["NUMBER_WAS_EXCEDED"] = "Premašen je najveći broj naloga za IP";
$LANG["IP_ACCOUNT"] = "nalog";
$LANG["IP_ACCOUNTS"] = "naloga";
$LANG["SIGNUP_ERROR"] = "Greška pri registraciji";
$LANG["ONLY_ALLOWS"] = "dozvoljava samo";
$LANG["ACCOUNTS_PER_IP"] = "naloga po IP adresi";
$LANG["ACCOUNT_PER_IP"] = "nalog po IP adresi";

//==| BitBucket
$LANG["NO_MEMBERS_TO_BITBUCKET"] = "Nema članova koji koriste BitBucket";
$LANG["NO_DATA_RECEIVED"] = "Nisu primljeni podaci";
$LANG["UPLOAD_IMAGE_FAILED"] = "Postavljanje slike nije uspjelo";
$LANG["IMAGE_TO_LARGE"] = "Žao nam je, ova slika je prevelika za BitBucket";
$LANG["BITBUCKET_TO_FULL"] = "Žao nam je, vaš BitBucket je prepun. Ako želite postaviti ovaj fajl, izbrišite jednu ili više starih slika";
$LANG["INVALID_FILE_TYPE"] = "Neispravan tip fajla";
$LANG["ONLY_X_ALLOWED"] = "Dozvoljeni su samo JPG, PNG i GIF fajlovi";
$LANG["INVALID_EXTENSION"] = "Neispravna ekstenzija fajla";
$LANG["NO_NAME_EXTENSION"] = "Fajl nema ekstenziju";
$LANG["FILE_WITH_NAME"] = "Žao nam je, fajl s nazivom";
$LANG["ALREADY_IS"] = "već postoji u BitBucketu";
$LANG["INTERNAL_ERROR"] = "Interna greška";
$LANG["SHOULD_GOING"] = "Trebali biste otići na";
$LANG["BITBUCKET_FOR"] = "BitBucket za";
$LANG["TO_GET_LINK_RIGHT_CLICK"] = "Da dobijete link slike, kliknite desnim klikom na nju i kopirajte adresu";
$LANG["SUPPORTED_FORMATS"] = "Podržani formati slika su";
$LANG["BITBUCKET_SPACE"] = "BitBucket prostor";
$LANG["IS_OCCUPIED"] = "Zauzeto je";
$LANG["ALLOCATED_SPACE"] = "dodijeljenog prostora";
$LANG["OF"] = "od";
$LANG["OCCUPY"] = "Zauzima";
$LANG["BACK_TO_BITBUCKET_GALLERY"] = "Nazad na BitBucket galeriju";
$LANG["NO_RIGHTS_TO_VIEW_OR_CHANGE"] = "Nemate prava da vidite ili mijenjate sadržaj BitBucketa ovog korisnika";
$LANG["SURE_TO_DELETE"] = "Da li ste sigurni da želite izbrisati";
$LANG["FROM_BITBUCKET"] = "iz BitBucketa";
$LANG["IMAGE_DELETED"] = "Slika je uspješno izbrisana iz vašeg BitBucketa";
$LANG["BACK_TO_BITBUCKET"] = "Nazad na BitBucket";
$LANG["NOT_YOURS_OR_DELETED"] = "Ova slika ne pripada vama ili je već izbrisana";
$LANG["MAX_IMAGE_SIZE"] = "Najveća dozvoljena veličina slike";
$LANG["GO_TO"] = "Idi na";
$LANG["OR_BACK_TO"] = "ili se vratite na";
$LANG["NO_IMAGE_UPLOADED"] = "Do sada nije postavljena nijedna slika";

//==| Seed Bonus
$LANG["FOR_EACH_TORRENT_YOU_RECEIVE"] = "Za svaki torrent koji seedate dobijate";
$LANG["POINTS_AT_EVERY"] = "poena svakih";
$LANG["YOUR_ACCOUNT_UPDATED"] = "Vaš nalog je ažuriran.";
$LANG["EXCHANGE_OPTIONS"] = "Ova stranica prikazuje opcije zamjene bonus poena dobijenih za seedanje";
$LANG["OPTION_DISABLED"] = "Ako nemate dovoljno poena za zamjenu, ta opcija će biti onemogućena";
$LANG["YOUR_AMOUNT_IS"] = "Vaše trenutno stanje <b>Seed Bonus</b> poena je";
$LANG["WHAT_ABOUT"] = "O čemu se radi?";
$LANG["OPTION"] = "Opcija";
$LANG["POINTS"] = "Poeni";
$LANG["EXCHANGE"] = "Zamijeni";

//==| Trade to delete H&R
$LANG["OF_UPLOAD"] = "uploada";
$LANG["DELETE_THESE_RECORDINGS"] = "Izbriši ove zapise";
$LANG["DELETE_THIS_RECORDING"] = "Izbriši ovaj zapis";
$LANG["COST"] = "Cijena";
$LANG["POINTS_OF_SEED_BONUS"] = "Seed Bonus poena";
$LANG["NOT_ENOUGH_SEED_BONUS"] = "Nemate dovoljno <b>Seed Bonusa</b> za zamjenu";
$LANG["NOT_ENOUGH_UPLOAD"] = "Nemate dovoljno <b>Uploada</b> za zamjenu";
$LANG["YOUR_HNR_RECORDINGS"] = "Vaši Hit and Run zapisi";
$LANG["MUST_KEEP_SEEDING"] = "Morate nastaviti seedati";
$LANG["THESE_TORRENTS"] = "ove torrente";
$LANG["THIS_TORRENT"] = "ovaj torrent";
$LANG["FOR"] = "za";
$LANG["UNTIL_IS_SOLVED"] = "sati seedanja</b> ili dok <b>Upload</b> ne postane veći ili jednak <b>Downloadu</b>";
$LANG["TRADE_TO_DELETE_HNR"] = "Ali ako želite brzo riješiti ovaj problem, možete izbrisati";
$LANG["THESE_REC"] = "ove zapise";
$LANG["THIS_REC"] = "ovaj zapis";
$LANG["WITH_OR"] = "pomoću <b>Seed Bonusa</b> ili <b>Uploada</b>";
$LANG["YOUR_HNR_LIST_IS_EMPTY"] = "Vaša Hit and Run lista je prazna";
$LANG["THERE_ARE_NO_HNR"] = "Nema <b>Hit and Run</b> zapisa";
$LANG["VIEW_YOUR_SNATCH_LIST"] = "Prikaži listu preuzetih torrenta";

//==| Announcements Block
$LANG["DELETE_THIS_ANN"] = "Izbriši ovo obavještenje";
$LANG["_CREATED_ON"] = "-- Kreirano";
$LANG["NEW_ANN_CLICK_TO_READ"] = "imate novo obavještenje. <span style='margin-left:5px'>Kliknite ovu traku da ga pročitate</span>";
$LANG["PRIVATE_MESSAGES_ARE"] = "privatnih poruka";
$LANG["PRIVATE_MESSAGE_IS"] = "privatna poruka";
$LANG["WAITING_FOR_YOU"] = "vas čeka";
$LANG["MESSAGES_FOR_STAFF_ARE"] = "poruka za Staff";
$LANG["MESSAGE_FOR_STAFF_IS"] = "poruka za Staff";
$LANG["WAITING_ANSWER"] = "čeka odgovor";
$LANG["CLICK_THIS_BAR_TO"] = "Kliknite ovu traku da";
$LANG["READ_THEM"] = "ih pročitate";
$LANG["READ_IT"] = "je pročitate";
$LANG["ANNOUNCEMENTS_BAR"] = "Obavještenja";
$LANG["REPORTS_ARE"] = "Prijava";
$LANG["REPORT_IS"] = "Prijava";
$LANG["WAITING_TO_BE_SOLVED"] = "čeka na rješavanje";
$LANG["CLICK_TO_VIEW_REPORTS"] = "Kliknite ovu traku da vidite prijave";
$LANG["_YOU_HAVE"] = "imate";
$LANG["RECORDINGS"] = "zapisa";
$LANG["RECORDING"] = "zapis";
$LANG["FOR_HNR"] = "za Hit and Run";
$LANG["VIEW_RECORDINGS_IN"] = "Pogledajte zapise u";
$LANG["MUST_SEEDING_OR"] = "Morate nastaviti seedati ili možete";
$LANG["TRADE_TO_DELETE"] = "Zamijeniti za brisanje";
$LANG["THESE_RECORDINGS"] = "ove zapise";
$LANG["THIS_RECORDING"] = "ovaj zapis";
$LANG["MSGS_FOR_DONATION_ARE"] = "obavijesti o donacijama";
$LANG["MSG_FOR_DONATION_IS"] = "obavijest o donaciji";

//==| Stop Download for HnR
$LANG["CAN_NOT_DOWNLOAD_BECAUSE"] = "Ne možete preuzimati jer ste nakupili";
$LANG["TO_SOLVE_PROBLEM_KEEP_SEEDING"] = "Da biste riješili ovaj problem, morate nastaviti seedati zabilježene torrente dok";
$LANG["UNTIL_HAS_REACHED"] = "ratio ne postane <b>1</b> po torrentu ili dok ne dostigne";
$LANG["UNTIL_HAS_REACHED_T"] = "ne dostigne";
$LANG["OF_SEEDING"] = "seedanja";
$LANG["FOR_EACH_TORRENT"] = "za svaki torrent";
$LANG["HOURS"] = "sati";
$LANG["THESE_HNR"] = "&nbsp;ove <b>Hit and Run</b> zapise";
$LANG["ALSO_YOU_CAN"] = "Također možete zamijeniti za brisanje&nbsp;";

//==| New Added
$LANG["NO_TORRENT_SELECTED"] = "Nije izabran nijedan torrent";
$LANG["ALREADY_BOOKMARKED"] = "Ovaj torrent ste već označili";
$LANG["YOU_HAVE_BOOKMARKED"] = "Označili ste";
$LANG["VIEW_PORN_TORRENTS"] = "Prikazati torrente za odrasle?";
$LANG["SPECIAL_NOTES"] = "Posebne napomene";
$LANG["USER_NO_PASSKEY_YET"] = "Ovaj korisnik još nema passkey";
$LANG["NO_PASSKEY_YET"] = "Do sada nije bilo potrebe za passkeyem!";
$LANG["NO_USER_WITH_ID"] = "Ne postoji korisnik s ID-om: ";
$LANG["NO_TORRENT_WITH_ID"] = "Ne postoji torrent s ID-om: ";
$LANG["REGISTERED_MEMBERS_TO_TORRENT"] = "Članovi zabilježeni na torrentu: ";
$LANG["GO_TO_YOUR_PROFILE"] = "Idi na svoj profil";
$LANG["GO_TO_USER_ACCOUNT"] = "Idi na nalog korisnika";
$LANG["SNATCHED_MESSAGE"] = "Ova stranica prikazuje detalje svih preuzetih torrenta, završenih ili ne.";
$LANG["DEBT_OF_SEED"] = "Dug seedanja";
$LANG["DEBT_OF_SEED_FOR"] = "Dug seedanja za:&nbsp;";
$LANG["DEBTS_OF_SEEDING_MESSAGE"] = "Ova stranica prikazuje sve preuzete torrente koji nisu ispunili minimalno vrijeme seedanja</b>.
<div style='margin-top:5px'>Ovi torrenti predstavljaju vaš dug seedanja.</div>";
$LANG["HNR"] = "<span style=color:#FF1200><b>H</b><small>&</small><b>R</b></span>";
$LANG["EXPIRY"] = "Ističe";
$LANG["DELETE_WARNING"] = "Izbriši upozorenje";
$LANG["WARN_USER"] = "Upozori korisnika";
$LANG["ALL_WARNINGS_REGISTERED"] = "Sva zabilježena upozorenja";
$LANG["DELETE_WARNINGS_MESSAGE"] = "Imajte na umu da će se aktivna upozorenja za <b>loš ratio</b> ili <b>HnR</b>, ako ih izbrišete, ponovo pojaviti pri prvom <b>auto-čišćenju</b></b>";
$LANG["CONFIRM_DONATION"] = "Potvrdi donaciju";
$LANG["AMOUNT_DONATED"] = "Donirani iznos";
$LANG["TRANSACTION_ID"] = "ID transakcije";
$LANG["INVITEES_MEMBERS"] = "Pozvani članovi";
$LANG["INVITEES_LOG"] = "Log pozvanih";
$LANG["NOTHING_TO_SHOW_YET"] = "Još nema ništa za prikaz";
$LANG["CONTACT"] = "Kontakt";
$LANG["SEND_MESSAGE_TO_STAFF"] = "Pošalji poruku Staffu";
$LANG["ACCOUNT_MANAGEMENT"] = "Upravljanje nalogom";
$LANG["SUPPORT"] = "Podrška";
$LANG["SUPPORT_FOR"] = "Podrška za";
$LANG["FIRSTLINE_SUPPORT"] = "Prva linija podrške";
$LANG["FIRSTLINE_MESSAGE"] = "<div style='margin-top:15px; margin-bottom:10px' align='center'>
	..:: <span style='color:#0090FF'><b>Opća pitanja za podršku po mogućnosti uputite ovim članovima</b></span> ::..
</div>";
$LANG["BAN_SHOUTBOX"] = "Zabrana Shoutboxa";
$LANG["BAN_COMMENTS"] = "Zabrana komentara";
$LANG["BAN_PMS"] = "Zabrana poruka";
$LANG["BAN_FORUM"] = "Zabrana foruma";
$LANG["BAN_FOR"] = "Zabrana na";
$LANG["_DAYS"] = "dana";
$LANG["ACCOUNT_ENABLED"] = "Nalog omogućen?";
$LANG["CHANGE_NAME"] = "Promijeni ime";
$LANG["CHANGE_EMAIL"] = "Promijeni e-mail";
$LANG["CHANGE_UPLOAD"] = "Promijeni upload";
$LANG["CHANGE_DOWNLOD"] = "Promijeni download";
$LANG["CHANGE_TEAM"] = "Promijeni tim";
$LANG["CHANGE_CLASS"] = "Promijeni klasu";
$LANG["CHANGE_RANK"] = "Promijeni rang";
$LANG["CHANGE_BONUS"] = "Promijeni bonus";
$LANG["CHANGE_REPUTATION"] = "Promijeni reputaciju";
$LANG["CHANGE_INVITES"] = "Promijeni pozivnice";
$LANG["DO_NOT_DISABLE_ACCOUNT_WITHOUT_REASON"] = "Ne onemogućavajte nalog bez opravdanog razloga!";
$LANG["IPS_HISTORY"] = "Historija IP adresa";
$LANG["PROFILE_VIEWS"] = "Pregledi profila";
$LANG["NO_PROFILE_VIEWS"] = "Nema pregleda profila";
$LANG["USES"] = "Koristi";
$LANG["OTHER_MEMBERS_WITH_SAME_IP"] = "Drugi članovi s istom IP adresom";
$LANG["TEAM_MEMBER_OF"] = "Član tima";
$LANG["VIEW_TEAMS"] = "Prikaži timove";
$LANG["FORUM_POSTS"] = "Postovi na forumu";
$LANG["HNR_RECORDINGS"] = "<span style=color:#FF1200><b>H</b><small>&</small><b>R</b></span> zapisi";
$LANG["CONTACT_MEMBER"] = "Kontaktiraj ovog člana";
$LANG["ADD_TO_SHITLIST"] = "Dodaj na crnu listu";
$LANG["REMOVE_FROM_SHITLIST"] = "Ukloni sa crne liste";
$LANG["ADD_TO_FRIENDS"] = "Dodaj u prijatelje";
$LANG["REMOVE_FROM_FRIENDS"] = "Ukloni iz prijatelja";
$LANG["ADD_TO_BLOCKED"] = "Dodaj u blokirane";
$LANG["REMOVE_FROM_BLOCKED"] = "Ukloni iz blokiranih";
$LANG["BITBUCKET"] = "BitBucket";
$LANG["INVITE_TREE"] = "Stablo pozivnica";
$LANG["SNATCH_LIST"] = "Preuzeti torrenti";
$LANG["OTHERS"] = "Ostalo";
$LANG["THEME_USED"] = "Korištena tema";
$LANG["OS_USED"] = "Operativni sistem";
$LANG["BROWSER"] = "Preglednik";
$LANG["ACTIVITY_BONUS"] = "Bonus za aktivnost";
$LANG["ACTIVITY"] = "Aktivnost";
$LANG["IP_DETAILS"] = "Detalji IP adrese";
$LANG["NOT_COMPLETED"] = "Nije završeno";
$LANG["UNSURE"] = "Nesigurno";
$LANG["TOTAL_DONATED"] = "Ukupno donirano";
$LANG["LAST_DONATION"] = "Posljednja donacija";
$LANG["DONOR_UNTIL"] = "Donator do";
$LANG["DONOR_STATUS_UNTIL"] = "Status donatora važi do";
$LANG["REC_TORRENT"] = "Preporučeni torrent";
$LANG["REC_MOVIE"] = "Preporučeni film";
$LANG["REC_GAME"] = "Preporučena igra";
$LANG["LATEST_5_FORUMPOSTS"] = "3 NAJNOVIJA FORUM POSTOVA";
$LANG["RANDOM_TORRENTS"] = "Slučajni Torrenti";
$LANG["RECOMMENDED_TORRENTS"] = "Preporučeni torrenti";
$LANG["RECOMMENDED_TORRENT"] = "Preporučeni torrent";
$LANG["RECOMMENDED_MOVIES"] = "Preporučeni filmovi";
$LANG["RECOMMENDED_GAMES"] = "Preporučene igre";
$LANG["MEMBER_OF_THE_MONTH"] = "Član mjeseca";
$LANG["T_DOWNLOAD"] = "Preuzmi";
$LANG["T_COMMENTS"] = "Komentari";
$LANG["T_COMPLETED"] = "Preuzimanja";
$LANG["T_L_OR_E"] = "Lokalni ili eksterni?";
$LANG["T_SEEDERS"] = "Seederi";
$LANG["T_LEECHERS"] = "Leecheri";
$LANG["T_NEW_TORRENT"] = "Novi torrent";
$LANG["T_STICKY"] = "Istaknut";
$LANG["T_FREE_LEECH"] = "Free Leech";
$LANG["T_ROSUB"] = "Titlovano na bosanskom";
$LANG["T_IMDB"] = "Internet Movies Database";
$LANG["T_DELETE_BOOKMARK"] = "Izbriši iz oznaka";
$LANG["T_ADD_BOOKMARK"] = "Dodaj u oznake";
$LANG["T_DOWNLOAD_TORRENT"] = "Preuzmi torrent";
$LANG["T_VIEW_NFO"] = "Prikaži NFO";
$LANG["T_EXTERNAL_TORRENT"] = "Eksterni torrent";
$LANG["T_LOCAL_TORRENT"] = "Lokalni torrent";
$LANG["MAGNET"] = "Magnet preuzimanje";

//==| Mailbox
$LANG["PREVIOUS_PAGE"] = "Prethodna stranica";
$LANG["NEXT_PAGE"] = "Sljedeća stranica";
$LANG["DRAFT"] = "Nacrt";
$LANG["OVERVIEW"] = "Pregled";
$LANG["OVERVIEW_MESSAGES"] = "Pregled poruka";
$LANG["COMPOSE"] = "Nova poruka";
$LANG["SUBJECT"] = "Naslov";
$LANG["UNREAD"] = "Nepročitano";
$LANG["UNREADX"] = "Nepročitano";
$LANG["MESSAGE"] = "Poruka";
$LANG["MESSAGES"] = "Poruke";
$LANG["INBOX"] = "Primljene";
$LANG["OUTBOX"] = "Poslane";
$LANG["SAVE_COPY_IN_OUTBOX"] = "Sačuvaj kopiju u <b>Poslanim</b>";
$LANG["SAVE_DRAFT"] = "Sačuvaj nacrt";
$LANG["SEND"] = "Pošalji";
$LANG["DELETE_SELECTED"] = "Izbriši izabrano";
$LANG["_CONFIRM"] = "...potvrdi";
$LANG["MARK_SELECTED_AS_READ"] = "Označi izabrano kao pročitano";
$LANG["CREATE_NEW_TEMPLATE"] = "Napravi novi šablon";
$LANG["REPLY"] = "Odgovori";
$LANG["MARK_AS_READ"] = "Označi kao pročitano";
$LANG["SENDER"] = "Pošiljalac";
$LANG["SENT_TO"] = "Poslano za";
$LANG["NO_MESSAGES_TO_DELETE"] = "Nema poruka za brisanje";
$LANG["NO_MESSAGES_MARKED_AS_READ"] = "Nijedna poruka nije označena kao pročitana";
$LANG["WHO_CARES"] = "koga briga";
$LANG["NOT_PERMISSION_OR_NOT_EXIST"] = "Nemate dozvolu da šaljete poruke ovom korisniku ili on ne postoji.";
$LANG["FROM_YOURSELF"] = "Od vas";
$LANG["YOURSELF"] = "Vi";
$LANG["TO_YOURSELF"] = "Sebi";
$LANG["MESSAGE_TO"] = "Poruka za";
$LANG["TEMPLATE"] = "Šablon";
$LANG["SAVE_TEMPLATE"] = "Sačuvaj šablon";
$LANG["MESSAGE_IS_TOO_LONG"] = "Vaša poruka je preduga";
$LANG["EXCEDED_LIMIT"] = "Premašili ste ograničenje od";
$LANG["MESSAGES_IN"] = "poruka u";
$LANG["MINUTES"] = "minuta";
$LANG["CANNOT_SEND_TO_THIS_MEMBER"] = "Ne možete slati poruke ovom članu jer vas je blokirao!";
$LANG["RECEIVED_PM_FROM"] = "Primili ste privatnu poruku od";
$LANG["FROM"] = "Od";
$LANG["USE_URL_BELOW"] = "Poruku možete pogledati na URL-u ispod";
$LANG["MESSAGE_SENT_OK"] = "Poruka je uspješno poslana";
$LANG["A_COPY_HAS_SAVED"] = "kopija je sačuvana u Poslanim";
$LANG["MESSAGE_SAVED_OK"] = "Poruka je uspješno sačuvana";
$LANG["UNABLE_SEND_MESSAGE"] = "Nije moguće poslati poruku";

//==| General
$LANG["SUBMIT"] = "Pošalji";
$LANG["APPLY"] = "Primijeni";
$LANG["RESET"] = "Resetuj";
$LANG["YES"] = "Da";
$LANG["NO"] = "Ne";
$LANG["OPEN"] = "Otvorena";
$LANG["CLOSED"] = "Zatvorena";
$LANG["RATIO"] = "Ratio";
$LANG["DOWNLOADED"] = "Preuzeto";
$LANG["UPLOADED"] = "Uploadovano";
$LANG["UPLOADED_BY"] = "Postavio";
$LANG["REPUTATION"] = "Reputacija";
$LANG["SEEDBONUS"] = "Seedbonus";
$LANG["NAME"] = "Naslov";
$LANG["ENABLE"] = "Omogući";

//==| Login
$LANG["USERNAME"] = "Korisničko ime";
$LANG["PASSWORD"] = "Lozinka";
$LANG["REMEMBERME"] = "Zapamti me";
$LANG["FOR_HUMANS"] = "Za ljude";
$LANG["EMAIL_ADDRESS"] = "E-mail adresa";
$LANG["RECOVER_ACCOUNT"] = "Povrati nalog";
$LANG["FREE_REG_IS"] = "Registracija novih naloga je";
$LANG["COOKIES"] = "Za prijavu morate omogućiti kolačiće (cookies)";
$LANG["COOKIES2"] = "Za registraciju ili prijavu morate omogućiti kolačiće (cookies)";
$LANG["USE_FORM_FOR_ACCOUNT_DETAILS"] = "Pomoću ove aplikacije možete resetovati lozinku na svom računu. Novi obrazac za promjenu primit ćete putem e-maila.";

//==| Header
$LANG["LOGGED_IN_AS"] = "Prijavljeni";
$LANG["ACTIVE_TORRENTS"] = "Torrenti";
$LANG["TORRENTS_SEEDING"] = "Torrenti koje seedate";
$LANG["TORRENTS_LEECHING"] = "Torrenti koje preuzimate";
$LANG["CONNECTABLE"] = "Dostupan";
$LANG["UNCONNECTABLE"] = "Nedostupan";
$LANG["STAFF_CP"] = "Kontrolni panel";
$LANG["STAFF_CHAT"] = "Staff chat";
$LANG["YOUR_ACCOUNT"] = "Vaš nalog";
$LANG["NEW_MESSAGE"] = "Nova poruka";
$LANG["HOME"] = "Početna";
$LANG["TORRENTS"] = "Torrenti";
$LANG["SEARCH_TORRENTS"] = "Pretraži torrente";
$LANG["BROWSE_TORRENTS"] = "Pregledaj torrente";
$LANG["TODAYS_TORRENTS"] = "Današnji torrenti";
$LANG["UPLOAD_TORRENTS"] = "Postavi torrente";
$LANG["NEEDING_SEEDERS"] = "Trebaju seedere";
$LANG["SUBTITLES"] = "Titlovi";
$LANG["REQUESTS"] = "Želje";
$LANG["FORUM"] = "Forum";
$LANG["RULES"] = "Pravila";
$LANG["FAQ"] = "FAQ";
$LANG["STAFF"] = "Staff";
$LANG["QUICK_SEARCH"] = "BRZA PRETRAGA";

//==| Footer
$LANG["POWERED_BY"] = "Stranicu pokreće";
$LANG["RSS_FEED"] = "RSS Feed";
$LANG["GET_RSS_LINK"] = "Preuzmi RSS";

//==| Contact Staff
$LANG["STAFF_MESSAGES"] = "Poruke Staffa";
$LANG["CONTACT_STAFF"] = "Kontaktiraj Staff";
$LANG["NOT_WRITE_MESSAGE"] = "Niste napisali poruku";
$LANG["NOT_ENTER_SUBJECT"] = "Niste napisali naslov";
$LANG["CAN_NOT_BE_SENT"] = "Vaša poruka ne može biti poslana jer";
$LANG["YOUR_MESSAGE_SENT"] = "Vaša poruka je poslana. Odgovorit ćemo što je prije moguće";
$LANG["SENT_WRONG_MESSAGE"] = "Poslali ste pogrešnu poruku, pokušajte ponovo kasnije";
$LANG["MUST_WRITE_SOMETHING"] = "Morate nešto napisati";
$LANG["METHOD"] = "Metoda";
$LANG["NO_MESSAGES_YET"] = "Još nema poruka";
$LANG["SOLVED"] = "Riješeno";
$LANG["VIEW_ANSWER"] = "Prikaži odgovor";
$LANG["ANSWERED_MSG_SENT_BY"] = "je odgovorio na ovu poruku koju je poslao";
$LANG["NO_SUBJECT"] = "Bez naslova";
$LANG["NOT_ANSWERED"] = "Na ovu poruku još nije odgovoreno";
$LANG["VIEWING_ANSWER"] = "Pregled odgovora";
$LANG["ANSWER"] = "Odgovor";
$LANG["MSG_FOR_STAFF"] = "Poruka za Staff";
$LANG["ANSWERED"] = "Odgovoreno";
$LANG["IF"] = "Ako";
$LANG["FRO"] = "od";
$LANG["RECEIVED_ANSWER_SET_AS"] = "je već dobio odgovor, označite ovu poruku kao";
$LANG["SHOW_ANSWER"] = "Prikaži odgovor";
$LANG["ANS_MSG"] = "Odgovor na poruku";
$LANG["SENT_BY"] = "poslao";
$LANG["ANSWER_TO_MSG"] = "Odgovor na poruku";
$LANG["STAFF_MSG"] = "Poruka Staffa";
$LANG["HAS_BEEN_ANSWERED"] = "je odgovorena";
$LANG["HAS_BEEN_DEL"] = "je izbrisana";
$LANG["SET_ANSWERED"] = "je označena kao odgovorena";

//==| Contact
$LANG["CONTACT_WEBMASTER"] = "Kontaktirajte nas";
$LANG["WEBMASTER"] = "Kontaktiraj webmastera";
$LANG["CONTACT_SHEET"] = "Kontakt obrazac";
$LANG["EMAIL_WEBMASTER"] = "Pošalji e-mail na";
$LANG["YOUR_ACCOUNT_NAME"] = "Vaše ime";
$LANG["SUBJECT_YOU_MESSAGE"] = "Naslov";
$LANG["PLEASE_ON_NOT_ABUSE_MESSAGE"] = "&nbsp; Molimo ne birajte <b>Da</b> ako nije zaista hitno";
$LANG["YOUR_MESSAGE_IS_IT_URGENT"] = "Da li je hitno?";
$LANG["YOUR_MESSAGE"] = "Vaša poruka";
$LANG["TRANSFERRED_TO_WEBMASTER"] = "Vaša poruka je poslana webmasteru";
$LANG["ALL_FIELDS"] = "Morate popuniti sva obavezna polja";
$LANG["GET_HELP"] = "Ako imate problem i ne možete se prijaviti ili povratiti nalog, koristite ovaj obrazac za pomoć!<br />Ako zloupotrijebite ovaj e-mail obrazac, vaša IP adresa će automatski biti zabranjena!";

//==| Torrents Info
$LANG["SEARCH_RULES"] = "Da biste dobili tačan rezultat, morate pretraživati riječ koja se sastoji od najmanje 4 slova";
$LANG["LOCAL_TO"] = "<b>Lokalni Torrenti</b>. Ovi torrenti su naši lokalni, također ih postavljaju i seedaju samo naši članovi.";
$LANG["EXTERN_TO"] = "<b>Eksterni Torrenti</b>. Ovi torrenti su uvijek besplatni.";
$LANG["STICKY_TO"] = "<b>Sticky/Istaknuti Torrenti</b>. Ovi torrenti su uvijek na vrhu tablice torrenta.";
$LANG["RECOMM_TO"] = "<b>Preporučeni Torrenti</b>. Najbolji torrenti ili preporuka za kvalitetu. Prikazuju se na vrhu popisa.";
$LANG["FREE_TO"] = "<b>Freeleech Torrenti</b>. Torrenti na kojima se računa samo upload. Korisno za postizanje/popravku ratia.";
$LANG["NEW_TO"] = "<b>Novi Torrenti</b>. Novi uploadani torrenti na trackeru. Ova se ikona prikazuje na popisu samo jednom u ".number_format($_lang_new_time / 3600)." sata.";
$LANG["BOOKMARK_TO"] = "<b>Bookmark Torrent</b>. Torrent možete označiti i preuzeti kasnije.";

//==| Privacy
$LANG["ACCOUNT_PRIVACY_LVL"] = "Nivo privatnosti";
$LANG["NORMAL"] = "Normalan";
$LANG["LOW"] = "Nizak";
$LANG["STRONG"] = "Visok";
$LANG["ACCOUNT_PRIVACY_LVL_MSG"] = "Određuje gdje se prikazuju vaše korisničko ime i podaci.";

//==| Snatchlist
$LANG["SNATCHLIST_FOR"] = "Preuzeti torrenti korisnika: ";
$LANG["STARTED"] = "Započeto";
$LANG["LAST_ACTION"] = "Posljednja aktivnost";
$LANG["LAST_ACTIONS"] = "Provjereno";
$LANG["SEED_TIME"] = "Vrijeme seedanja";
$LANG["SEED_TIMES"] = "Vrijeme seedanja";
$LANG["WAIT_FOR_STATS"] = "Čeka se statistika";

//==| Staff
$LANG["HIDDEN_FROM_PUBLIC"] = "Skriveno od javnosti";

//==| Reputation system
$LANG["UPLOADER_REP"] = "Reputacija uploadera";
$LANG["SAY"] = "Recite";
$LANG["THANKS"] = "Hvala";
$LANG["WITH_ONE_POINT"] = "jednim poenom reputacije";
$LANG["ONE_POINT"] = "jedan poen reputacije";
$LANG["GIVES"] = "Daje";

//==| Account
$LANG["DEBTS_OF_SEEDING"] = "Vaš dug seedanja";
$LANG["YOUR_PROFILE"] = "Vaš profil";
$LANG["YOUR_SETTINGS"] = "Vaše postavke";
$LANG["CHANGE_PASS"] = "Promijeni lozinku";
$LANG["YOUR_TORRENTS"] = "Vaši torrenti";
$LANG["YOUR_MESSAGES"] = "Vaše poruke";
$LANG["YOUR_SNATCH_LIST"] = "Vaši preuzeti torrenti";
$LANG["YOUR_SEED_BONUS"] = "Zamjena bonusa";
$LANG["YOUR_BITBUCKET"] = "Vaš BitBucket";
$LANG["YOUR_FRIENDS"] = "Vaši prijatelji";
$LANG["YOUR_BOOKMARKS"] = "Vaše oznake";
$LANG['BOOKMARKS_LIST_EMPTY'] = "Vaša lista bookmarka je prazna!";
$LANG["DONATE_UPLOAD"] = "Pokloni upload";
$LANG["YOUR_SHITLIST"] = "Vaša crna lista";
$LANG["CONFIRM_PASSWORD"] = "Potvrdi lozinku";
$LANG["BITTORRENT_CLIENT"] = "BT klijent";
$LANG["COMPLETION_FIELD_REQUIRED"] = "Popunjavanje ovih polja je obavezno";
$LANG["COMPLETION_FIELD_REQUIRED_PROFILE"] = "Popunjavanje ovih polja je obavezno za vaš profil";
$LANG["ACCEPTPM_WHICH_USERS"] = "Određuje koji vam korisnici mogu slati privatne poruke.";
$LANG["ACCOUNT_ACTIVATED"] = "Vaš nalog je sada aktiviran";
$LANG["YOU_CAN_NOW_LOGIN"] = "Sada se možete prijaviti na";
$LANG["MAIN_PAGE"] = "Početnu stranicu";
$LANG["AND_START_USING"] = "i početi koristiti novi nalog";
$LANG["ACCOUNT_ALREADY_CONFIRMED"] = "Nalog je već potvrđen";
$LANG["TO_AVOID_DEACTIVATION_READ"] = "Da biste izbjegli deaktivaciju ovog naloga, preporučujemo da pročitate";
$LANG["ACCOUNT_CONFIRM_SENT_TO_ADDY_ADMIN"] = " Administrator mora odobriti vaš nalog prije nego što ga možete koristiti. ";
$LANG["ACCOUNT_CONFIRM_SENT_TO_ADDY_REST"] = " Morate pročitati ovaj e-mail i odgovoriti na njega prije nego što možete koristiti svoj nalog. <br /> Ako to ne uradite, novi nalog će automatski biti izbrisan nakon nekoliko dana.";
$LANG["ACCOUNT_MY_TORRENTS"] = "Moji torrenti";
$LANG["ACCOUNT_MY_TORRENTS_UPLOADED"] = "Postavili ste";
$LANG["ACCOUNT_MY_TORRENTS_UPLOADED_NO"] = "Nisam postavio nijedan torrent";
$LANG["ACCOUNT_SEND_MSG"] = "Pošalji poruku";
$LANG["ACCOUNT_SIGNUP_CONFIRMATION"] = "Potvrda registracije";
$LANG["ACCOUNT_SIGNUP_SUCCESS"] = "Registracija je uspjela!";
$LANG["ACCOUNT_SUCCESS_CONFIRMED"] = "Nalog je uspješno potvrđen!";
$LANG["ACCOUNT_USER_SIGNUP"] = "Registracija korisnika";
$LANG["BANNED_COMMENT"] = "Zabranjeni komentari";
$LANG["BANNED_SHOUTBOX"] = "Zabranjen Shoutbox";
$LANG["EMAIL_CHANGE_SEND"] = "E-mail za potvrdu je poslan na adresu koju ste naveli. Morate slijediti korake iz njega da biste ažurirali svoju e-mail adresu.";
$LANG["CONFIRMATION_EMAIL_SEND"] = "E-mail za potvrdu je poslan na adresu koju ste naveli";
$LANG["PASSKEY"] = "Passkey";
$LANG["PASSWORD_CHANGED_OK"] = "Lozinka je uspješno promijenjena, sada se morate ponovo prijaviti";
$LANG["PLEASE_NOW_LOGIN"] = "Molimo sada se prijavite";
$LANG["PLEASE_NOW_LOGIN_REST"] = "Molimo sada se prijavite, nema e-maila za aktivaciju naloga";
$LANG["REPLY_TO_CONFIRM_EMAIL"] = "Morat ćete odgovoriti na e-mail za potvrdu";
$LANG["REPORT_MEMBER_MSG"] = "<br />&nbsp; <span><b>Ovaj član je izabrao da njegovi podaci ostanu privatni</b></span><br /><br />&nbsp; [<a href='report.php?user=%s'><b>Prijavi ovog korisnika</b></a>]<br />";
$LANG["TIMES_USED"] = "Broj korištenja";

//--| OWNER PANEL
$LANG["OWNER_PANEL"] = "Panel vlasnika";
$LANG["USER_CLASSES"] = "Korisničke<br />klase";
$LANG["THEMES_MANAGER"] = "Upravljanje<br />temama";
$LANG["BLOCKS_MANAGER"] = "Upravljanje<br />blokovima";
$LANG["CATEGORIES_MANAGER"] = "Upravljanje<br />kategorijama";
$LANG["CATEGORIES_MANAGER_RO"] = "Upravljanje<br />kategorijama RO";
$LANG["MASS_MAIL"] = "Masovni<br />e-mail";
$LANG["INVITES_MANAGER"] = "Upravljanje<br />pozivnicama";
$LANG["FAQ_MANAGER"] = "Upravljanje<br />FAQ-om";
$LANG["FAQ_MANAGER_RO"] = "Upravljanje<br />FAQ-om RO";
$LANG["DONATION_OPTIONS"] = "Opcije<br />donacija";
$LANG["OWNER_IMAGE_HOST"] = "Hosting slika<br />vlasnika";
$LANG["FORUM_MANAGER"] = "Upravljanje<br />forumom";
$LANG["RULES_MANAGER"] = "Upravljanje<br />pravilima";
$LANG["RULES_MANAGER_RO"] = "Upravljanje<br />pravilima RO";
$LANG["UPLOAD_MANAGER"] = "Upravljanje<br />uploadom";
$LANG["SIMPLE_USER_SEARCH"] = "Jednostavna<br />pretraga korisnika";
$LANG["SEED_BONUS_MANAGER"] = "Upravljanje<br />Seed Bonusom";
$LANG["SEED_BONUS_MANAGER_RO"] = "Upravljanje<br />Seed Bonusom RO";
$LANG["ANNOUNCEMENTS"] = "Upravljanje<br />obavještenjima";
$LANG["FREELEECH_MANAGER"] = "Postavi Freeleech<br />torrente";
$LANG["WORD_CENSOR"] = "Cenzura<br />riječi";
$LANG["LANGUAGES_MANAGER"] = "Upravljanje jezicima<br />torrenta";
$LANG["LANGUAGES_MANAGER_RO"] = "Upravljanje jezicima<br />torrenta RO";
$LANG["INACTIVE_USERS_MANAGER"] = "Neaktivni<br />korisnici";
$LANG["VIEW_SQL_ERRORS"] = "MySQL<br />greške";

//--| TEAM LEADER PANEL
$LANG["TEAM_LEADER_PANEL"] = "Panel vođe tima";
$LANG["MESSAGE_SPY"] = "Nadzor poruka";
$LANG["MASS_PM"] = "Masovna PM poruka";
$LANG["POLLS_MANAGEMENT"] = "Upravljanje anketama";
$LANG["EMAIL_BANS"] = "Zabrane e-mailova";
$LANG["BANNED_IPS"] = "Zabranjene IP adrese";
$LANG["EMAIL_BAN"] = "Zabrana e-maila";
$LANG["NEWS_MANAGER"] = "Upravljanje vijestima";
$LANG["TEAMS_MANAGER"] = "Upravljanje timovima";
$LANG["DONORS_LIST"] = "Lista donatora";
$LANG["DEAD_EXT_TOR"] = "Mrtvi <span style=color:red><b>eksterni</b></span> torrenti";
$LANG["DEAD_LOC_TOR"] = "Mrtvi <span style=color:red><b>lokalni</b></span> torrenti";
$LANG["DEAD_TOR"] = "Mrtvi torrenti";
$LANG["ADVANCED_USER_SEARCH"] = "Napredna pretraga korisnika";
$LANG["CLEAR_STAFF_SHOUTBOX"] = "Očisti Staff chat";
$LANG["SITELOG"] = "Log stranice";
$LANG["PRIVACY_LEVEL"] = "Nivo privatnosti";


//--| ADMINISTRATOR PANEL
$LANG["ADMINISTRATOR_PANEL"] = "Panel administratora";
$LANG["IMAGE_HOST"] = "Hosting slika";
$LANG["INVITED_USERS"] = "Pozvani korisnici";
$LANG["PENDING_INVITED_USERS"] = "Pozvani korisnici na čekanju";
$LANG["ADD_NEW_USER"] = "Dodaj novog korisnika";
$LANG["CLEAR_SHOUTBOX"] = "Očisti Shoutbox";

//--| SUPER MODERATOR PANEL
$LANG["SUPER_MODERATOR_PANEL"] = "Panel super moderatora";
$LANG["UPLOAD_ACTIVITY"] = "Aktivnost uploada";
$LANG["VIEW_REPORTS"] = "Prikaži prijave";
$LANG["DUPLICATE_IPS"] = "Duple IP adrese";

//--| MODERATOR PANEL
$LANG["MODERATOR_PANEL"] = "Panel moderatora";
$LANG["WARNED_USERS"] = "Upozoreni korisnici";
$LANG["DISABLED_USERS"] = "Onemogućeni korisnici";
$LANG["PUNISHED_USERS"] = "Kažnjeni korisnici";
$LANG["AVATAR_LOG"] = "Log avatara";
$LANG["UPLOADER_APPLICATIONS"] = "Prijave za uploadere";
$LANG["LIST_OF_HNR"] = "Lista <span style=color:red><b>H</b>&<b>R</b></span>";
$LANG["VIEW_TORRENTS"] = "Prikaži torrente";
$LANG["FREE_LEECH_TORRENTS"] = "Free Leech torrenti";
$LANG["BANNED_TORRENTS"] = "Zabranjeni torrenti";
$LANG["DETECT_POSS_CHEATS"] = "Otkrij moguće<br />varanje";
$LANG["PEERS_LIST"] = "Lista peerova";
$LANG["WHOS_WHERE"] = "Ko je gdje";
$LANG["BITBUCKET_GALLERY"] = "BitBucket galerija";
$LANG["BITTORRENT_CLIENTS"] = "BitTorrent klijenti";

//--| UPLOADER PANEL
$LANG["UPLOADER_PANEL"] = "Panel uploadera";
$LANG["TORRENTS_IMPORT"] = "Uvoz torrenta";

//==| ADMIN CP
$LANG["COPY_SETTINGS_FROM"] = "Kopiraj postavke iz";
$LANG["GE_EDIT_GROUP"] = "Uredi grupu";
$LANG["GE_GROUP_NAME"] = "Naziv grupe";
$LANG["GE_VIEW_TORRENTS"] = "Pregled torrenta";
$LANG["GE_EDIT_TORRENTS"] = "Uređivanje torrenta";
$LANG["GE_DELETE_TORRENTS"] = "Brisanje torrenta";
$LANG["GE_VIEW_USERS"] = "Pregled korisnika";
$LANG["GE_EDIT_USERS"] = "Uređivanje korisnika";
$LANG["GE_DELETE_USERS"] = "Brisanje korisnika";
$LANG["GE_VIEW_NEWS"] = "Pregled vijesti";
$LANG["GE_EDIT_NEWS"] = "Uređivanje vijesti";
$LANG["GE_DELETE_NEWS"] = "Brisanje vijesti";
$LANG["GE_VIEW_FORUMS"] = "Pregled foruma";
$LANG["GE_EDIT_IN_FORUMS"] = "Uređivanje na forumima";
$LANG["GE_DELETE_IN_FORUMS"] = "Brisanje na forumima";
$LANG["GE_CAN_UPLOAD"] = "Može postavljati";
$LANG["GE_CAN_DOWNLOAD"] = "Može preuzimati";
$LANG["GE_CAN_VIEW_CP"] = "Može vidjeti kontrolni panel";
$LANG["GE_STAFF_PAGE"] = "Stranica Staffa";
$LANG["GE_STAFF_PUBLIC"] = "Javno u Staffu";
$LANG["GE_STAFF_SORT"] = "Redoslijed u Staffu";
$LANG["ADD_NEW_RULE"] = "Dodaj novo pravilo";
$LANG["ADD_NEW_RULES_SECTION"] = "Dodaj novu sekciju pravila";
$LANG["ADD_THEME"] = "Dodaj temu";
$LANG["ADMIN_CP"] = "Admin panel";
$LANG["BACKUPS"] = "Rezervne kopije";
$LANG["BLOCKS"] = "Blokovi";
$LANG["BONUS_PER_CAT"] = "Bonus po kategorijama";
$LANG["Categories Management"] = "Upravljanje kategorijama";
$LANG["DEAD_TORRENTS"] = "Mrtvi<br />torrenti";
$LANG["EDITING_FAILED"] = "Uređivanje nije uspjelo";
$LANG["EMAILS_OR_DOMAINS_BANS"] = "Zabrane e-mail adresa ili domena";
$LANG["EMAIL_BANS_ADD"] = "Zabranu e-maila %s je dodao (%s)";
$LANG["EMAIL_BANS_REM"] = "Zabranu e-maila %s je uklonio (%s)";
$LANG["FAILED_LOGINS"] = "Neuspjele prijave";
$LANG["FLUSH_GHOST_PEERS"] = "Očisti duh-peerove";
$LANG["FORCE_CLEAN"] = "Prisilno čišćenje";
$LANG["FORCE_CLEAN_COMPLETED"] = "Prisilno čišćenje završeno";
$LANG["FREE_LEECH_SETTINGS"] = "Postavke Free Leecha";
$LANG["GROUPS_ADD_NEW"] = "Dodaj novu klasu";
$LANG["GROUPS_USER"] = "Korisničke klase";
$LANG["GROUPS_VIEW_EDIT_DEL"] = "<i class='fa-solid fa-eye' title='Pregled'></i> <i class='fa-solid fa-pen-to-square' title='Uredi'></i> <i class='fa-solid fa-trash-can' title='Izbriši'></i>";
$LANG["CAN_UPLOAD"] = "Može<br />postavljati";
$LANG["CAN_DOWNLOAD"] = "Može<br />preuzimati";
$LANG["VIEW_PANEL"] = "Vidi<br />panel";
$LANG["STAFF_PAGE"] = "Stranica<br />Staffa";
$LANG["STAFF_PUBLIC"] = "Javno<br />u Staffu";
$LANG["STAFF_SORT"] = "Redoslijed<br />u Staffu";
$LANG["INPORT_PEERGUARDIAN"] = "Uvoz<br />PeerGuardian";
$LANG["INVALID_USERID"] = "Neispravan ID korisnika";
$LANG["LANGUAGES_VIEW_EDIT"] = "Jezici<br />pregled/uređivanje";
$LANG["LATEST_COMMENTS"] = "Najnoviji komentari";
$LANG["MAIN_SETTINGS"] = "Glavne postavke";
$LANG["MAIN_SETTINGS_VIEW"] = "Glavne postavke stranice (samo pregled)";
$LANG["MAIN_SITELOG"] = "Glavni log stranice";
$LANG["MANAGE_DONORS"] = "Upravljanje donatorima";
$LANG["MEMBERS_DELETED"] = "Izbrisani članovi";
$LANG["MEMBERS_DISABLED"] = "Onemogućeni korisnici";
$LANG["MENU"] = "Meni";
$LANG["MYSQL_ERROR"] = "MySQL greška";
$LANG["NEWS"] = "Vijesti";
$LANG["NEWS_ARCHIVE"] = "Arhiva vijesti";
$LANG["NEWS_MANAGEMENT"] = "Upravljanje vijestima";
$LANG["NEW_VERSION_OF_TT_NOW_AVAIL"] = "Dostupna je NOVA verzija TorrentTradera";
$LANG["NO_PERMISSION_TO_VIEW_AREA"] = "Nemate dozvolu za pregled ovog dijela";
$LANG["PARKED_USERS"] = "Parkirani<br />korisnici";
$LANG["POLLS"] = "Ankete";
$LANG["REPORTS"] = "Sistem prijava";
$LANG["RESET_GIFT"] = "Resetuj poklon";
$LANG["SEEDING_BONUS"] = "Bonus za seedanje";
$LANG["SERVER_LOAD"] = "Opterećenje servera";
$LANG["SITE_NOTICE_SETTINGS"] = "Postavke obavještenja stranice";
$LANG["SITE_RULES_EDITOR"] = "Uređivač pravila stranice";
$LANG["STAFF_CONTACTS"] = "Kontakti Staffa";
$LANG["SYSTEM_LOG"] = "Sistemski log";
$LANG["TEAMS"] = "Timovi";
$LANG["THEME_ADD"] = "Dodaj temu";
$LANG["THEME_ALREADY_EXISTS"] = "Tema već postoji.";
$LANG["THEME_CLICK_A_THEME_TO_EDIT"] = "Kliknite temu da je uredite";
$LANG["THEME_CURRENT"] = "Trenutne teme";
$LANG["THEME_DATEBASE_ERROR"] = "Greška baze podataka:";
$LANG["THEME_DIR_DONT_EXIST"] = "Direktorij ne postoji.";
$LANG["THEME_FOLDER_NAME"] = "Naziv foldera";
$LANG["THEME_FOLDER_NAME_CASE_SENSITIVE"] = "Naziv foldera (razlikuju se velika i mala slova)";
$LANG["THEME_FOLDER_NAME_WAS_EMPTY"] = "Naziv foldera je bio prazan.";
$LANG["THEME_IN_THEMES_BUT_NOT_IN_DB"] = "Teme u themes/ koje nisu u bazi:<br />";
$LANG["THEME_MANAGEMENT"] = "Upravljanje temama";
$LANG["THEME_NAME_OF_NEW"] = "Naziv nove teme";
$LANG["THEME_NAME_WAS_EMPTY"] = "Naziv teme je bio prazan.";
$LANG["THEME_NOTHING_SELECTED"] = "Ništa nije izabrano.<br /><a href='admincp.php?action=style'>Kliknite ovdje</a> za povratak ili sačekajte 3 sekunde da budete preusmjereni.";
$LANG["THEME_NOTHING_TO_SHOW"] = "Nema ništa za prikaz.";
$LANG["THEME_NOT_ADDED_DB_ERROR"] = "Tema NIJE dodana. Greška baze podataka:";
$LANG["THEME_NOT_ADDED_REASON"] = "Tema NIJE dodana.<br />Razlog:";
$LANG["THEME_PLEASE_NOTE_ALL_THEMES_MUST"] = "Napomena: sve teme moraju biti postavljene u folder /themes/. Provjerite da su nazivi foldera TAČNI.";
$LANG["THEME_SUCCESS_THEME_DELETED"] = "'Uspješno', 'Tema(e) izbrisana(e).<br /><br />Preusmjeravanje...'";
$LANG["THEME_THE_FOLLOWING_THEMES_WAS_ADDED"] = "Dodane su sljedeće teme:<br />%s<br /><br />Preusmjeravanje...";
$LANG["THEME_THE_FOLLOWING_THEMES_WAS_NOT_ADDED"] = "Sljedeće teme NISU dodane:<br />%s";
$LANG["TOP_10"] = "Top 10";
$LANG["TORRENTS_LOG"] = "Log<br />torrenta";
$LANG["TORRENTS_STATUS"] = "Status torrenta";
$LANG["TORRENT_CAT_EDIT"] = "Uređivanje kategorija torrenta";
$LANG["TORRENT_CAT_VIEW"] = "Pregled kategorija torrenta";
$LANG["TORRENT_LANG_MANAGEMENT"] = "Upravljanje jezicima torrenta";
$LANG["TRUNCATE_PEERS"] = "Isprazni peerove";
$LANG["UNACTIVATED_ACCOUNTS"] = "Neaktivirani<br />nalozi";
$LANG["UPLOADER_APPS"] = "Prijave za uploadere";
$LANG["USERS"] = "Korisnici";
$LANG["USERS_AWAITING_VALIDATION"] = "Korisnici koji čekaju odobrenje";
$LANG["USERS_LOG"] = "Log<br />korisnika";
$LANG["USER_BAD_RATIO_ALERT"] = "Upozorenje o lošem ratiu";
$LANG["USER_GROUPS"] = "Korisničke grupe";
$LANG["USER_GROUPS_EDIT"] = "Uređivanje korisničkih grupa";
$LANG["USER_GROUPS_VIEW"] = "Pregled korisničkih grupa";
$LANG["USER_SEARCH"] = "Pretraga korisnika";
$LANG["VERSION_MYSQL"] = "Verzija MySQL-a";
$LANG["VERSION_PHP"] = "Verzija PHP-a";
$LANG["YOU_CANT_DEMOTE_SOMEONE_SAME_LVL"] = "Ne možete degradirati nekoga iste ili više klase od vaše";
$LANG["YOU_CANT_DEMOTE_YOURSELF"] = "Iz sigurnosnih razloga ne možete degradirati sami sebe.";
$LANG["YOU_DONT_HAVE_EDIT_USER_PERM"] = "Nemate dozvolu za uređivanje korisnika";
$LANG["YOU_HAVE_LATEST_VER_INSTALLED"] = "Imate instaliranu najnoviju verziju TorrentTradera:";
$LANG["_DEL_"] = "Izbriši";
$LANG["RUN_MEGA_SCRAPE"] = "Pokreni \"Mega Scrape\"";
$LANG["SHOW_WAITING_LIST"] = "Prikaži listu čekanja";
$LANG["LAST_CLEANUP"] = "Posljednje čišćenje";
$LANG["SCRAPE_EX_TOR"] = "Scrape eksternih torrenta";

//==| Blocks Management
$LANG["_ACCESS_DEN_"] = "Žao nam je, nemate prava da vidite ovaj dio";
$LANG["_ADD_"] = "Dodaj";
$LANG["_AND_"] = "i";
$LANG["_AT_BOTTOM_"] = "Ovaj blok je na najnižoj poziciji";
$LANG["_AT_CENTER_"] = "Blok je u sredini";
$LANG["_AT_LEFT_"] = "Blok je lijevo";
$LANG["_AT_RIGHT_"] = "Blok je desno";
$LANG["_AT_TOP_"] = "Ovaj blok je na vrhu";
$LANG["_BLC_AVAIL_"] = "Dostupni blokovi";
$LANG["_BLC_EXIST_"] = "Već postoji!";
$LANG["_BLC_IN_DB_ALREADY_"] = "Žao nam je, ovaj blok je već u bazi podataka!";
$LANG["_BLC_MAN_"] = "Upravljanje blokovima";
$LANG["_BLC_PREVIEW_"] = "Pregled bloka";
$LANG["_BLC_UPL_"] = "Postavi blok";
$LANG["_BLC_USE_SITE_SET_"] = "Napomena: širina bloka može biti prilagođena vašoj trenutnoj temi, a neki blokovi koriste i postavke stranice";
$LANG["_BTN_DOIT_"] = "Uradi!";
$LANG["_BTN_RESET_"] = "Resetuj";
$LANG["_BTN_UPDT_"] = "Ažuriraj";
$LANG["_CANNOT_MOVE_"] = "NE MOŽE se pomjeriti";
$LANG["_CHARS_"] = "znakova";
$LANG["_CLICK_POS_"] = "Kliknite na poziciju za izračun. Mora biti označeno Omogućeno";
$LANG["_CLS_WIN_"] = "Zatvori ovaj prozor";
$LANG["_CONFIG_DEST_DIR_"] = "Podešeni odredišni direktorij";
$LANG["_DLT_WIL_PER_"] = "Brisanje od ove tačke je trajno.";
$LANG["_FAIL_DB_QUERY_"] = "Upit prema bazi nije uspio";
$LANG["_FAIL_DEL_"] = "Brisanje nije uspjelo!   ";
$LANG["_FAIL_UPL_"] = "Postavljanje bloka nije uspjelo!   ";
$LANG["_FAIL_UPL_ADD_"] = "Postavljanje i dodavanje nije uspjelo!";
$LANG["_FILE_NAME_"] = "Naziv fajla";
$LANG["_FL_NM_IF_NO_SET_"] = "naziv fajla ako nije postavljen";
$LANG["_IF_NO_SET_"] = "ako nije postavljeno";
$LANG["_IF_ANY_"] = "ako postoji";
$LANG["_IN_FOLDER_"] = "nisu u bazi podataka, ali postoje u folderu blocks";
$LANG["_JUST_UPL_"] = "Samo<br />postavi";
$LANG["_L_"] = "L";
$LANG["_MAX_"] = "maks.";
$LANG["_MIDDLE_"] = "Sredina";
$LANG["_MOVE_CENTER_"] = "Pomjeri u sredinu";
$LANG["_MOVE_DOWN_"] = "Pomjeri dolje";
$LANG["_MOVE_LEFT_"] = "Pomjeri lijevo";
$LANG["_MOVE_RIGHT_"] = "Pomjeri desno";
$LANG["_MOVE_UP_"] = "Pomjeri gore";
$LANG["_MUST_ENB_FIRST"] = "Blok prvo mora biti omogućen";
$LANG["_MUST_ENB_MOVE_"] = "Mora biti omogućen da bi se pomjerio";
$LANG["_MUST_ENB_SORT_"] = "Mora biti omogućen da bi se presortirao";
$LANG["_M_"] = "S";
$LANG["_NAMED_"] = "Nazvan";
$LANG["_NO_ADD_WAR_"] = "Nema dodatnog upozorenja!";
$LANG["_NO_RES_B_"] = "ako se rezultat ne prikaže, kliknite još jednom nakon ažuriranja da osvježite.";
$LANG["_NO_RES_T_"] = "ako se rezultat ne prikaže, kliknite dugme AŽURIRAJ još jednom da osvježite!";
$LANG["_PLS_CHECK_"] = "Molimo provjerite";
$LANG["_POSITION_"] = "Pozicija";
$LANG["_RIGHT_"] = "Desno";
$LANG["_R_"] = "D";
$LANG["_SEND_EMPTY_"] = "Poslali ste prazan blok!?!";
$LANG["_SEND_INVALID_"] = "Neispravan fajl (nije .php).";
$LANG["_SEND_NOTHING_"] = "Niste ništa poslali!?!";
$LANG["_SEND_NO_BLOCK_"] = "Provjerite da se naziv fajla završava sa _block.php.";
$LANG["_SEND_WHAT_"] = "Šta pokušavate postaviti!?!";
$LANG["_SORT_"] = "Sortiraj";
$LANG["_SORT_ORDER_"] = "Redoslijed<br />sortiranja";
$LANG["_SUB_DIR_"] = "poddirektorij";
$LANG["_SUCCESS_ADD_"] = "Uspješno dodano!";
$LANG["_SUCCESS_DEL_"] = "Uspješno izbrisano!";
$LANG["_SUCCESS_UPL_"] = "Uspješno postavljeno!";
$LANG["_SUCCESS_UPL_ADD_"] = "Uspješno postavljeno i dodano!";
$LANG["_SURE_FULL_PATH_"] = "i obavezno navedite punu putanju";
$LANG["_TO_DEST_DIR_"] = "u odredišni direktorij!";
$LANG["_UPL_ADD_"] = "blok će biti postavljen i odmah omogućen";
$LANG["_UPL_ONLY_"] = "blok će samo biti postavljen - neće biti upisan u bazu podataka";
$LANG["_WHY_NO_RES_"] = "Zbog redoslijeda učitavanja stranice, lijevi blokovi se učitaju prije nego što promjene u bazi stupe na snagu.<br />Zato je potrebno osvježiti stranicu. Ne pritiskajte dugme za osvježavanje u pregledniku.<br />Ako to uradite, prethodno poslani podaci bit će poslani ponovo i može doći do grešaka jer neki<br />podaci više ne postoje u bazi.";
$LANG["_YOUR_CASE_"] = "U vašem slučaju";

//==| Classes
$LANG["CLASS"] = "Klasa";
$LANG["MEMBER"] = "Član";
$LANG["USER"] = "Korisnik";
$LANG["POWER_USER"] = "Power User";
$LANG["ELITE_USER"] = "Elite User";
$LANG["VIP"] = "VIP";
$LANG["UPLOADER"] = "Uploader";
$LANG["SUPER_MODERATOR"] = "Super Moderator";
$LANG["ADMINISTRATOR"] = "Administrator";
$LANG["TEAM_LEADER"] = "Vođa tima";
$LANG["CODER"] = "Programer";
$LANG["OWNER"] = "Vlasnik";

//==| Errors
$LANG["ACCOUNT_DISABLED"] = "Ovaj nalog je onemogućen zbog kršenja pravila!";
$LANG["ACCOUNT_PENDING"] = "Vaš nalog je trenutno na čekanju, provjerite svoj e-mail";
$LANG["BROWSE_MEMBERS_ONLY"] = "<span>Niste prijavljeni!<br />Samo <b>članovi</b> mogu pregledati torrente. Molimo <b>prijavite se</b> ili se <b>registrujte</b>.</font";
$LANG["DATABASE_ERROR"] = "Greška baze podataka. Molimo prijavite ovo administratoru.";
$LANG["DONT_LEAVE_ANY_FIELD_BLANK"] = "Ne ostavljajte nijedno obavezno polje prazno.";
$LANG["EMAIL_ADDRESS_BANNED_S"] = "E-mail adresa %s je zabranjena.";
$LANG["EMAIL_ADDRESS_INUSE_S"] = "E-mail adresa %s se već koristi.";
$LANG["EMAIL_ADDRESS_NOT_FOUND"] = "Nije pronađen nijedan član s ovom e-mail adresom";
$LANG["EMAIL_ADDRESS_NOT_VALID"] = "Ovo nije ispravan e-mail";
$LANG["ERROR"] = "Greška";
$LANG["ERROR_UPLOADING_IMAGE"] = "Došlo je do greške pri postavljanju slike! - Slika %s";
$LANG["ID_NOT_FOUND_MSG_DL"] = "Ne možete preuzeti ako ne kažete šta želite!";
$LANG["ID_NOT_FOUND_MSG_EDIT"] = "Ne možete uređivati ako ne kažete šta želite!";
$LANG["ID_NOT_FOUND_MSG_VIEW"] = "Ne možete pregledati ako ne kažete šta želite!";
$LANG["INVAILD_FILE_SIZE_IMAGE"] = "Neispravna veličina fajla! Slika %s - mora biti manja od ".$_lang_img_max_tx."";
$LANG["INVAILD_IMAGE"] = "Neispravna slika";
$LANG["INVAILD_RATING"] = "Neispravna ocjena";
$LANG["INVALID_FILETYPE_IMAGE"] = "Neispravan tip fajla! Slika %s";
$LANG["INVALID_ID"] = "Neispravan ID";
$LANG["INVALID_TORRENT_ID"] = "Neispravan ID torrenta";
$LANG["INVALID_USER_ID"] = "Neispravan ID korisnika";
$LANG["MEMBERS_ONLY"] = "Žao nam je, ova stranica je samo za članove";
$LANG["MISSING_FORM_DATA"] = "Nedostaju podaci iz obrasca";
$LANG["NONE_SELECTED"] = "Ništa nije izabrano";
$LANG["NOTHING_TO_SHOW_FILES"] = "Nema ništa za prikaz.<br />Fajlove za uvoz stavite u";
$LANG["NOT_VAILD_EMAIL"] = "To ne izgleda kao ispravna e-mail adresa";
$LANG["NO_ACCESS_ACCOUNT_DISABLED"] = "Ovi podaci trenutno nisu dostupni, ovaj korisnik nije aktivan<br /><br />Moguće je da je nalog ovog korisnika onemogućen.";
$LANG["NO_ACTIVE_TRANSFERS"] = "Ovaj član trenutno nema aktivnih prijenosa";
$LANG["NO_DOWNLOADS_YET"] = "Još nema zabilježenih preuzimanja.";
$LANG["NO_FRIENDS"] = "Nema prijatelja";
$LANG["NO_PERMISSION_TO_DOWNLOAD"] = "Nemate dozvolu za preuzimanje torrenta.";
$LANG["NO_SHOW_DETAILS"] = "Nije moguće prikazati detalje";
$LANG["NO_SUCH_USER"] = "Takav korisnik ne postoji.";
$LANG["NO_TORRENT_EDIT_PERMISSION"] = "Nemate dozvolu za uređivanje torrenta";
$LANG["NO_TORRENT_NEED_SEED"] = "Trenutno nema torrenta kojima trebaju seederi";
$LANG["NO_UPLOADS"] = "Još nije postavljen nijedan .torrent.";
$LANG["NO_USERS"] = "U posljednjih 15 minuta nije bilo aktivnih korisnika.";
$LANG["NO_USER_VIEW"] = "Nemate dozvolu za pregled korisnika.";
$LANG["PASSWORDS_NOT_MATCH"] = "Lozinke nisu iste. Pokušajte ponovo.";
$LANG["PASS_CANT_MATCH_USERNAME"] = "Žao nam je, lozinka ne može biti ista kao korisničko ime.";
$LANG["PASS_TO_LONG_2"] = "Žao nam je, lozinka je preduga (najviše %d znakova)";
$LANG["PASS_TO_SHORT_2"] = "Žao nam je, lozinka je prekratka (najmanje %d znakova)";
$LANG["REQUESTS_OFFLINE"] = "Žao nam je - želje su trenutno isključene.";
$LANG["SHOUTBOX_MUST_LOGIN"] = "Morate se prijaviti da biste pisali u Shoutbox.";
$LANG["SHOUTBOX_DISABLED"] = "Shoutbox je onemogućen. Molimo ne koristite direktan link.";
$LANG["SHOUTBOX_HISTORY"]  = "Historija Shoutboxa";
$LANG["SIGNUP_ACTIVATE_LINK"] = "Došlo je do problema s vašim linkom za aktivaciju";
$LANG["SIGNUP_FAILED"] = "Registracija nije uspjela";
$LANG["SIGNUP_NOT_FOUND"] = "Nije pronađen korisnik s tim ID-om, nepotvrđeni nalozi ističu nakon";
$LANG["SIGNUP_UNABLE"] = "Nije moguće aktivirati ovaj nalog, napravite novi ili kontaktirajte Staff putem e-maila";
$LANG["SORRY_NO_RIGHTS_TO_ACCESS"] = "Žao nam je, nemate prava pristupa ovoj stranici!";
$LANG["THATS_NOT_A_VALID_ID"] = "To nije ispravan ID";
$LANG["THIS_FILETYPE_NOT_IMAGE"] = "Ovaj TIP fajla nije slika!";
$LANG["TORRENT_ID_GONE"] = "Ovaj ID torrenta više ne postoji!";
$LANG["UNABLE_TO_ADD_COMMENT"] = "Nije moguće dodati komentar";
$LANG["UPLOADED_TORRENTS_ERROR"] = "Ovaj član nije postavio nijedan torrent";
$LANG["UPLOAD_ALREADY_UPLOADED"] = "Torrent je već postavljen.";
$LANG["UPLOAD_COULD_NOT_BE_COPIED"] = "Fajl nije moguće kopirati";
$LANG["UPLOAD_FAILED"] = "Postavljanje nije uspjelo";
$LANG["UPLOAD_INVALID_FILENAME"] = "Neispravan naziv fajla!";
$LANG["UPLOAD_INVALID_FILENAME_NOT_TORRENT"] = "Neispravan naziv fajla. Ovo nije <b>.torrent</b> fajl.";
$LANG["UPLOAD_NFO_FAILED"] = "Postavljanje NFO-a nije uspjelo";
$LANG["UPLOAD_NOT_NFO"] = "Neispravan tip fajla. Ovo nije <b>.NFO</b>";
$LANG["UPLOAD_NO_CAT"] = "Molimo vas da odaberete torrent kategoriju";
$LANG["UPLOAD_NO_YOUTUBE"] = "Molimo vas da odaberete torrent Youtube link";
$LANG["UPLOAD_NO_POSTER"] = "Molimo vas da odaberete torrent poster";
$LANG["UPLOAD_NO_IMDB"] = "Molimo vas da odaberete torrent iMDB";
$LANG["UPLOAD_NO_GENRE"] = "Molimo vas da odaberete torrent žanr";
$LANG["UPLOAD_NO_DESC"] = "Nema opisa za ovaj torrent...";
$LANG["UPLOAD_NO_ID"] = "Nemamo ID za ovaj torrent. Server error, molimo vas da prijavite ovu grešku.";
$LANG["UPLOAD_NO_PERMISSION"] = "<div style='margin-top:20px; margin-bottom:20px' align=center><span>Nažalost, prava uploada za vaš rang trenutno su onemogućena<br />Morate prijeći u veći rang ako želite uploadati torrente!<br /><br />Pogledajte <a href=faq.php#section51><b>FAQ</b></a> da vidite kako se to radi</span></div>";
$LANG["UPLOAD_NO_TRACKER_ANNOUNCE"] = ".torrent koji pokušavate postaviti nema announce URL ovog trackera!";
$LANG["UPLOAD_ONLY_FOR_UPLOADERS"] = "Samo korisnička grupa Uploaders mogu da uploaduju torrente! <br /> Želite li da postanete Uploader ispunite ovaj &nbsp;<a href=uploadapp.php><span style=color:red><b>Zahtjev</b></span></a>&nbsp i ekipa Staff-a će da razmotri vašu aplikaciju za to.";
$LANG["USERNAME_INCORRECT"] = "Pogrešno korisničko ime";
$LANG["NO_EMPTY_FIELDS"] = "Ne ostavljajte nijedno obavezno polje prazno.";
$LANG["USERNAME_INUSE_S"] = "Korisničko ime %s se već koristi.";
$LANG["USERNAME_TOO_LONG"] = "Žao nam je, korisničko ime je predugo (najviše %d znakova)";
$LANG["WHERE_IS_THE_ID"] = "Gdje je ID?";
$LANG["YOU_ALREADY_RATED_TORRENT"] = "Već ste ocijenili ovaj torrent.";
$LANG["YOU_DID_NOT_ENTER_ANYTHING"] = "Niste ništa unijeli!";
$LANG["YOU_MUST_ENTER_A_REASON"] = "Morate unijeti razlog.";
$LANG["EMPTY_FILENAME"] = "Prazan naziv fajla.";

//==| Forums
$LANG["FORUM_WELCOME"] = "Dobro došli na naš forum";
$LANG["FORUM_FAQ"] = "FAQ";
$LANG["FORUM_CONTROL"] = "Kontrole";
$LANG["FORUM_NEW_POSTS"] = "Prikaži nove postove";
$LANG["FORUM_NEW_TOPICS"] = "Prikaži nove teme";
$LANG["FORUM_MARK_READ"] = "Označi sve kao pročitano&nbsp;";
$LANG["FORUM_WHERE"] = "Nalazite se u";
$LANG["FORUM_FORUM"] = "Forumi";
$LANG["FORUM_RANK"]  = "Rang";
$LANG["FORUM_USER"]  = "Korisnik";
$LANG["FORUM_POST"]  = "Postovi";
$LANG["FORUM_JUMP"]  = "Brzi skok";
$LANG["FORUM_GO"]    = "Idi";
$LANG["TOPICS"] = "Teme";
$LANG["FORUM_NEW_TOPIC"] = "Nova tema u";
$LANG["FORUM_ERROR"] = "Greška foruma";
$LANG["FORUM_TOPIC_NOT_FOUND"] = "Tema nije pronađena.";
$LANG["FORUM_REPLY_TOPIC"] = "Odgovori na temu";
$LANG["LATEST_TOPIC_TITLE"] = "Naslov najnovije teme";
$LANG["REPLIES"] = "Odgovori";
$LANG["LAST POST"] = "Posljednji&nbsp;post";
$LANG["NO_FORUM_POSTERS"] = "Nema autora postova na forumu";
$LANG["FLAMING_NOT_TOLERATED"] = "Vrijeđanje i antisocijalno ponašanje bilo koje vrste neće se tolerisati na ovom forumu!";
$LANG["NOT_DISCUSS_STUFF"] = "Ne raspravljajte ovdje o postavljenim materijalima, umjesto toga ostavite komentar na torrentu";
$LANG["READ_RULES"] = "Prije otvaranja nove teme obavezno pročitajte i poštujte pravila";
$LANG["COMPOSE_MESSAGE"] = "Napiši poruku";
$LANG["LAST_POST"] = "Posljednji post";
$LANG["NO_LATEST_TOPICS"] = "Nema najnovijih tema";
$LANG["MUST_SUBJECT"] = "Morate unijeti naslov";
$LANG["MEMBERS_MADE"] = "Naši članovi su napisali";
$LANG["POSTS_IN"] = "postova u";
$LANG["NO_POSTS"] = "Nema postova";
$LANG["LAST_EDITED_BY"] = "Posljednji uredio";
$LANG["GO_TO_TOP_PAGE"] = "Gore";
$LANG["ADD_REPLY"] = "Dodaj odgovor";
$LANG["POST_REPLY"] = "Objavi odgovor";
$LANG["LOCKED"] = "Zaključano";
$LANG["TOPIC_LOCKED_NO_NEW_POSTS"] = "Ova tema je zaključana, novi postovi nisu dozvoljeni";
$LANG["NO_PERMITTED_TO_POST"] = "Nemate dozvolu da pišete na ovom forumu";
$LANG["MODERATOR_OPTIONS"] = "Opcije moderatora";
$LANG["MOVE_THREAD_TO"] = "Premjesti ovu temu u";
$LANG["LOCK_TOPIC"] = "Zaključaj&nbsp;temu";
$LANG["UNLOCK_TOPIC"] = "Otključaj&nbsp;temu";
$LANG["DELETE_ENTIRE_TOPIC"] = "Izbriši cijelu temu";
$LANG["RENAME_TOPIC"] = "Preimenuj temu";
$LANG["STICKY"] = "Istaknuto";
$LANG["RESET_STICKY"] = "Ukloni&nbsp;isticanje";
$LANG["SET_STICKY"] = "Istakni&nbsp;temu";
$LANG["ADD_NEW_TOPIC"] = "Dodaj novu temu";
$LANG["TOPIC"] = "Tema";
$LANG["DELETE_TOPIC"] = "Izbriši&nbsp;temu";
$LANG["NEW_POST"] = "Novi post";
$LANG["NO_NEW_POST"] = "Stari post";
$LANG["LOCKED_TOPIC"] = "Zaključana tema";
$LANG["EDIT_POST"] = "Uredi post";
$LANG["SEARCH_AFTER"] = "Traži";
$LANG["SEARCH_AGAIN"] = "Traži ponovo";
$LANG["POSTED_BY"] = "Objavio";
$LANG["FOUND_MORE_THAN"] = "Pronađeno je više od";
$LANG["DISPLYING_FIRST"] = "Prikazano je prvih";
$LANG["SURE_TO_DELETE_POST"] = "Da li ste sigurni da želite izbrisati ovaj post?";
$LANG["DELETE_POST"] = "Izbriši post";
$LANG["CANT_DELETE_POST"] = "Nije moguće izbrisati post";
$LANG["CANT_DELETE_THE_ONLY_POST"] = "Nije moguće izbrisati jer je ovo jedini post u temi, ali umjesto toga možete izbrisati cijelu temu";
$LANG["WANT_TO_DELETE_ENTIRE_TOPIC"] = "Želite li izbrisati cijelu temu?";
$LANG["COMPOSE_NEW_THREAD"] = "Napiši novu temu";
$LANG["YOU_MUST_WRITE_SOMETHING"] = "Morate nešto napisati";

//==| Frame Headings
$LANG["ACCOUNT_SETTINGS_EDIT"] = "Uredi postavke naloga";
$LANG["ANONYMOUS_UPLOAD"] = "Anonimno postavljanje";
$LANG["CHANGE_THEME"] = "Promijeni temu";
$LANG["CUSTOM_RSS_XML_FEED"] = "Prilagođeni RSS XML feed";
$LANG["DETAILS_FOR_TORRENT"] = "Detalji torrenta";
$LANG["DISCLAIMER"] = "Odricanje od odgovornosti";
$LANG["FAQ_MANAGEMENT"] = "Upravljanje FAQ-om";
$LANG["GUESTS_ONLINE"] = "Gosti online";
$LANG["NEWEST_TORRENTS"] = "Najnoviji torrenti";
$LANG["NFO_DELETE"] = "Izbriši NFO";
$LANG["NFO_EDITOR"] = "NFO uređivač";
$LANG["NFO_FILE_FOR"] = "NFO fajl za";
$LANG["EDIT_NFO"] = "Uredi NFO";
$LANG["NFO_REASON"] = "Razlog brisanja";
$LANG["NFO_NOT_EXIST"] = "Torrent %d nema NFO.";
$LANG["NFO_PERMISSION"] = "Nemate dozvolu za uređivanje NFO-a.";
$LANG["NFO_UPDATED"] = "NFO ažuriran";
$LANG["NFO_DELETED"] = "NFO izbrisan";
$LANG["NFO_NOT_FOUND"] = "NFO nije pronađen";
$LANG["NOTICE"] = "Obavještenje";
$LANG["ONLINE_USERS"] = "Korisnici online";
$LANG["ONLINE_MEMBERS"] = "Korisnici online u posljednja 24h";
$LANG["REPORT_MEMBER"] = "Prijavi ovog člana";
$LANG["SEARCH_RESULTS_FOR"] = "Rezultati pretrage za";
$LANG["SHOUTBOX"] = "Shoutbox";
$LANG["SITENEWS"] = "Vijesti";
$LANG["SITE_RULES"] = "Pravila stranice";
$LANG["STAFFCP"] = "Staff panel";
$LANG["STAFF_ONLY_INFO"] = "Informacije samo za Staff";
$LANG["STATS_TITLE"] = "Statistika";
$LANG["TEAMS_MANAGEMENT"] = "Upravljanje timovima";
$LANG["TITLE"] = "Naslov";
$LANG["TORRENT_CATEGORIES"] = "Kategorije torrenta";
$LANG["TORRENT_LANGUAGES"] = "Jezici torrenta";
$LANG["TORRENT_MANAGEMENT"] = "Upravljanje torrentima";
$LANG["UPLOADED_TORRENTS"] = "Postavljeni torrenti";
$LANG["UPLOAD_RULES"] = "Pravila postavljanja";
$LANG["USER_CP"] = "Korisnički panel";
$LANG["USER_DETAILS_FOR"] = "Detalji korisnika ";
$LANG["VISITORS_TODAY"] = "Posjetioci danas";
$LANG["NO_WARNINGS"]  = "Ovaj član trenutno nema upozorenja.";

//==| Invites
$LANG["A_CONFIRMATION_EMAIL_HAS_BEEN_SENT"] = "E-mail za potvrdu je poslan na adresu koju ste naveli";
$LANG["EMAIL_ADDRESS_BANNED"] = "E-mail adresa %s je zabranjena.";
$LANG["EMAIL_ADDRESS_INUSE"] = "E-mail adresa %s se već koristi.";
$LANG["HAS_BEEN_APPROVED_EMAIL"] = "je : ODOBREN. <br /> Da potvrdite registraciju, morate otvoriti ovaj link:";
$LANG["HAS_BEEN_APPROVED_EMAIL_AFTER"] = "Nakon toga moći ćete koristiti svoj novi nalog.";
$LANG["HAS_BEEN_APPROVED_EMAIL_DELETED"] = "Ako to ne uradite, vaš nalog će biti izbrisan za nekoliko dana.";
$LANG["HAS_BEEN_CREATED_YOU_WILL_HAVE_TO_WAIT"] = "je napravljen. Morat ćete sačekati odobrenje administratora prije nego što možete koristiti svoj novi nalog.";
$LANG["INVALID_EMAIL_ADDRESS"] = "To ne izgleda kao ispravan e-mail.";
$LANG["INVITE"] = "Pozivnica";
$LANG["INVITED"] = "Pozvan";
$LANG["INVITED_BY"] = "Pozvan od";
$LANG["INVITEES"] = "Pozvani";
$LANG["INVITES"] = "Pozivnice";
$LANG["NO_ONE"] = " - - - - - ";
$LANG["INVITES_DISABLED"] = "Pozivnice su onemogućene.";
$LANG["INVITES_DISABLED_MSG"] = "Pozivnice su onemogućene. Molimo koristite link za registraciju.";
$LANG["INVITE_ONLY"] = "Samo uz pozivnicu";
$LANG["INVITE_ONLY_MSG"] = "Žao nam je, registracija na ovoj stranici je onemogućena, jedini način da se registrujete je putem pozivnice postojećeg člana.";
$LANG["INVITE_ONLY_NOT_FOUND"] = "Nije pronađena pozivnica s tim podacima. Nepotvrđeni nalozi/pozivnice ističu nakon";
$LANG["INVITE_SUCCESSFUL"] = "Pozivnica je uspješno poslana";
$LANG["INVITE_USER"] = "Pozivnica za registraciju";
$LANG["SEND_AN_INVITE"] = "Pošaljite pozivnicu";
$LANG["SITE_FULL_LIMIT_MSG"] = "Stranica je popunjena!<br />Ograničenje od ";
$LANG["SITE_FULL_LIMIT_REACHED_MSG"] = "korisnika je dostignuto.<br />MEĐUTIM, korisnički nalozi stalno ističu, zato provjerite ponovo kasnije!<br /><br />Trenutno ima";
$LANG["THEY_NEED_TO_READ_AND_RESPOND_TO_THIS_EMAIL"] = "Pozvana osoba mora pročitati ovaj e-mail i odgovoriti na njega prije nego što može koristiti novi nalog. Ako to ne uradi, novi nalog će automatski biti izbrisan nakon nekoliko dana.";
$LANG["YOUR_ACCOUNT_AT"] = "Vaš nalog na";
$LANG["YOU_HAVE"] = "Imate";
$LANG["YOU_HAVE_NO_INVITES"] = "Nemate pozivnica";
$LANG["YOU_HAVE_NO_INVITES_MSG"] = "Nemate nijednu pozivnicu. Pozivnice se dodjeljuju automatski na osnovu vašeg ratia.";

//==| Language Lists
$LANG["DANISH"] = "Danski";
$LANG["DUTCH"] = "Holandski";
$LANG["ENGLISH"] = "Engleski";
$LANG["FRENCH"] = "Francuski";
$LANG["GERMAN"] = "Njemački";
$LANG["HUNGARIAN"] = "Mađarski";
$LANG["ITALIAN"] = "Italijanski";
$LANG["LANGUAGE"] = "Jezik";
$LANG["LANGUAGES"] = "Jezici";
$LANG["LITHUANIAN"] = "Litvanski";
$LANG["PORTUGUESE"] = "Portugalski";
$LANG["SPANISH"] = "Španski";
$LANG["SWEDISH"] = "Švedski";

//==| Main
$LANG["ACCOUNT_PROFILE"] = "Profil naloga";
$LANG["ALL_TYPES"] = "Sve vrste";
$LANG["ANNOUNCE_URL"] = "Announce URL";
$LANG["AVATAR_UPLOAD"] = "Postavljanje avatara";
$LANG["COMMENTS_POSTED"] = "Objavljeni komentari";
$LANG["EDIT_SETTINGS"] = "Uredi postavke";
$LANG["EMAIL_NOTIFICATION"] = "E-mail obavještenja";
$LANG["EMAIL_WHEN_PM"] = "Sistem će vam poslati e-mail kada primite PM.";
$LANG["EXTERNAL_ONLY"] = "Samo eksterni";
$LANG["FROM_ALL"] = "Od svih";
$LANG["FROM_STAFF_ONLY"] = "Samo od članova Staffa";
$LANG["LATEST_NEWS"] = "Najnovije vijesti";
$LANG["LATEST_POSTERS"] = "Najnoviji posteri";
$LANG["LOCAL_ONLY"] = "Samo lokalni";
$LANG["MAX_CHARS"] = "Najviše %d znakova.";
$LANG["MOST_ACTIVE"] = "Najaktivniji";
$LANG["NEWEST_MEMBERS"] = "Najnoviji članovi";
$LANG["NO_NEWS"] = "Trenutno nema vijesti";
$LANG["NO_USERS_ONLINE"] = "Nema korisnika online";
$LANG["PAGE_GENERATED_IN"] = "Stranica generisana za %f sek.";
$LANG["PM_NOTIFY_ME"] = "Obavijesti me kada primim PM";
$LANG["POLL_MUST_LOGIN"] = "Morate biti prijavljeni da biste vidjeli ankete";
$LANG["POWERED_BY_TT"] = "Pokreće TorrentTrader v%s";
$LANG["PREFERRED_CLIENT"] = "Željeni klijent";
$LANG["PREF_BITTORRENT_CLIENT"] = "Željeni BitTorrent klijent";
$LANG["RATING"] = "Ocjena";
$LANG["SEEDERS_WANTED"] = "Traže se seederi";
$LANG["SHOUTBOX_REFRESH"] = "<div style='margin-left:8px'>Shoutbox se automatski osvježava svakih %d minuta</div>";
//$LANG["UPLOAD_TORRENT"] = "Postavite Torrent";
$LANG["UPLOAD_TORRENT"] = "Postavite Torrent";
$LANG["UPLOAD_TORRENT_ICO"] = "Postavite Torrent";
$LANG["USERCP"] = "Vaš kontrolni panel";
$LANG["ACCOUNT"] = "Vaš nalog";
$LANG["CATEGORY_ADD"] = "Dodajte kategoriju";
$LANG["CATEGORY_DEL"] = "Uklonite kategoriju";
$LANG["CATEGORY_EDIT"] = "Uredite kategoriju";
$LANG["CATEGORY_MANAGEMENT"] = "Upravljanje kategorijama";
$LANG["FRIENDS"] = "Prijatelji";
$LANG["IRC_CHAT"] = "IRC chat (samo pomoć)";
$LANG["STATS"] = "Statistika";
$LANG["UPLOAD"] = "Upload";
$LANG["USER_GROUPS_ADD_NEW"] = "Dodaj novu grupu";
$LANG["USER_GROUPS_MANAGEMENT"] = "Upravljanje grupama";

//==| Phrases
$LANG["ACTIVE_TRANSFERS"] = "Aktivni prijenosi";
$LANG["ADDED_BY"] = "Postavio";
$LANG["BLANK_VOTE"] = "Prazan glas";
$LANG["CHANGE_YOUR_PASS"] = "Promijenite lozinku";
$LANG["CHOOSE_ONE"] = "Izaberite jedno";
$LANG["CLICK_ONCE"] = "Kliknite jednom!";
$LANG["CLICK_ONCE_IMAGE"] = "Kliknite jednom! - Preuzimanje podataka može potrajati duže.";
$LANG["CLIENT_LIST"] = "Lista klijenata";
$LANG["COMMENT_ADDED"] = "Vaš komentar je uspješno dodan.";
$LANG["CURRENTLY_LEECHING"] = "Trenutno preuzima";
$LANG["CURRENTLY_SEEDING"] = "Trenutno seeda";
$LANG["LOCAL_ACTIVITY"] = "Lokalna aktivnost";
$LANG["DELETE_IMAGE"] = "Izbriši sliku";
$LANG["EMAIL_ADDRESS_VALID_MSG"] = "Ova pozivnica ističe za 7 dana ako ne bude potvrđena !";
$LANG["FEED_TYPE"] = "Vrsta feeda";
$LANG["FEED_INFO"] = "Info o feedu";
$LANG["HAS_BEEN_DEL_DB"] = "je izbrisan iz baze podataka";
$LANG["HIDDEN FROM PUBLIC"] = "SKRIVENO OD JAVNOSTI";
$LANG["HTML_NOT_ALLOWED"] = "(HTML nije dozvoljen. <a href='javascript:PopMoreTags();'><b>Kliknite ovdje</b></a> za dostupne tagove)";
$LANG["LATEST_TORRENTS"] = "Najnoviji Torrenti";
$LANG["LOCAL_EXTERNAL"] = "Lokalni i eksterni";
$LANG["LOGIN_TYPE"] = "Način prijave";
$LANG["MASS_TORRENT_IMPORT"] = "Masovni uvoz torrenta";
$LANG["MISSING_INFO"] = "Nedostaju informacije";
$LANG["MORE_SMILIES"] = "Više smajlija";
$LANG["MORE_TAGS"] = "Više tagova";
$LANG["NEWUSERS_TODAY"] = "Novi korisnici danas";
$LANG["NEW_PASSWORD"] = "Nova lozinka";
$LANG["NEW_TODAY"] = "Novo danas";
$LANG["NOTHING_TO_SHOW"] = "Žao nam je, trenutno nema ništa za prikaz...";
$LANG["NOT_FREELEECH"] = "Nije Free leech";
$LANG["NO_TORRENT_VIEW"] = "Nemate dozvolu za prikaz torrenta.";
$LANG["ONLY_DEAD"] = "Samo mrtvi torrenti";
$LANG["ONLY_FREELEECH"] = "Samo Freeleech torrenti";
$LANG["PASS_TOO_SHORT"] = "Lozinka je prekratka";
$LANG["SEED_RATIO"] = "Trenutni odnos seedera i leechera";
$LANG["SORT_BY"] = "Sortiraj po";
$LANG["TAGS_MSG"] = "Ova stranica podržava niz <i>BB tagova</i> koje možete koristiti da promijenite izgled svojih postova.";
$LANG["TEAM_LOGO_URL"] = "URL logotipa tima";
$LANG["TEAM_NAME"] = "Naziv tima";
$LANG["TEAM_OWNER_NAME"] = "Ime vlasnika";
$LANG["THIS_SITE_ACCEPTS_EXTERNAL"] = "Ova stranica prihvata i sve eksterne torrente!";
$LANG["THIS_SITE_DOES_NOT_ACCEPTS_EXTERNAL"] = "Ova stranica ne prihvata postavljanje eksternih torrenta!";
$LANG["THIS_WILL_BE_TAKEN_TORRENT"] = "Ako ostane prazno, bit će preuzeto iz .torrent fajla";
$LANG["TORRENTS_POSTED"] = "Postavljeni torrenti";
$LANG["TORRENT_EDITED_OK"] = "Torrent je uspješno uređen";
$LANG["TORRENT_FILE"] = "Torrent fajl";
$LANG["TORRENT_NEED_SEED"] = "Treba seedanje";
$LANG["TOTAL_ONLINE"] = "Ukupno online";
$LANG["TOTAL_SIZE"] = "Veličina";
$LANG["TOTAL_USERS"] = "Ukupno registrovanih korisnika";
$LANG["UPLOAD_SPEED"] = "Brzina uploada";
$LANG["UP_AVATAR"] = "Postavi avatar";
$LANG["VISIBLEONMAIN"] = "<span style='margin-left:9px'>Napomena: torrent će automatski postati vidljiv kada ima seedera</span>
<div style='margin-left:50px'>i automatski će postati nevidljiv kada nema seedera ".number_format($_lang_dead_time / 3600)." sati.</div>
<div style='margin-left:50px; margin-bottom:4px'>Ovu opciju možete koristiti da ručno ubrzate taj proces.</div>";
$LANG["WELCOME_NEW"] = "Dobro došao naš najnoviji član";
$LANG["WE_HAVE"] = "Imamo";
$LANG["MAX_FILE_SIZE"] = "Najveća veličina fajla";
$LANG["ACCEPTED_FORMATS"] = "Prihvaćeni formati";

//==| Upload Errors
$LANG['UPLOAD_ERR[1]'] = 'Postavljeni fajl premašuje najveću dozvoljenu veličinu.';
$LANG['UPLOAD_ERR[2]'] = 'Postavljeni fajl premašuje najveću dozvoljenu veličinu.';
$LANG['UPLOAD_ERR[3]'] = 'Fajl je samo djelimično postavljen.';
$LANG['UPLOAD_ERR[4]'] = 'Nijedan fajl nije postavljen.';
$LANG['UPLOAD_ERR[6]'] = 'Nedostaje privremeni folder.';
$LANG['UPLOAD_ERR[7]'] = 'Upisivanje fajla na disk nije uspjelo.';
$LANG['UPLOAD_ERR[8]'] = 'PHP ekstenzija je zaustavila postavljanje fajla.';

//==| Plurals
$LANG["CATEGORY[0]"] = "Kategorija";
$LANG["CATEGORY[1]"] = "Kategorije";
$LANG["COMMENT[0]"] = "Komentar";
$LANG["COMMENT[1]"] = "Komentari";
$LANG["DISABLED_USER[0]"] = "Onemogućen član";
$LANG["DISABLED_USER[1]"] = "Onemogućeni članovi";
$LANG["FORUM[0]"] = "Forum";
$LANG["FORUM[1]"] = "Forumi";
$LANG["FRIEND[0]"] = "Prijatelj";
$LANG["FRIEND[1]"] = "Prijatelji";
$LANG["INVITE[0]"] = "Pozivnica";
$LANG["INVITE[1]"] = "Pozivnice";
$LANG["LEECHING_TORRENT[0]"] = "Torrent koji se preuzima";
$LANG["LEECHING_TORRENT[1]"] = "Torrenti koji se preuzimaju";
$LANG["MEMBER[0]"] = "član";
$LANG["MEMBER[1]"] = "članova";
$LANG["PEER[0]"] = "Peer";
$LANG["PEER[1]"] = "Peerovi";
$LANG["POLL[0]"] = "Anketa";
$LANG["POLL[1]"] = "Ankete";
$LANG["POST[0]"] = "Post";
$LANG["POST[1]"] = "Postovi";
$LANG["REGISTERED_USER[0]"] = "Registrovan korisnik";
$LANG["REGISTERED_USER[1]"] = "Registrovani korisnici";
$LANG["SEEDING_TORRENT[0]"] = "Torrent koji se seeda";
$LANG["SEEDING_TORRENT[1]"] = "Torrenti koji se seedaju";
$LANG["SNATCHED_TORRENT[0]"] = "Preuzet torrent";
$LANG["SNATCHED_TORRENT[1]"] = "Preuzeti torrenti";
$LANG["TEAM[0]"] = "Tim";
$LANG["TEAM[1]"] = "Timovi";
$LANG["TRACKER_TEAMS"] = "Timovi trackera";
$LANG["TORRENT[0]"] = "torrent";
$LANG["TORRENT[1]"] = "Torrenti";
$LANG["USER[0]"] = "Korisnik";
$LANG["USER[1]"] = "Korisnici";
$LANG["VOTE[0]"] = "Glasaj!";
$LANG["VOTE[1]"] = "Glasovi";
$LANG["YOU_HAVE_INVITES[0]"] = "Imate %d pozivnicu";
$LANG["YOU_HAVE_INVITES[1]"] = "Imate %d pozivnica";

// Requests
   $LANG["MAKE_A_REQUEST"] = "Napravite želju. Kolone označene sa <span style=color:red><span>*</span></span> su obavezne";
   $LANG["REQUEST_FILL"] = "Da li ispunjavate želju?";
   $LANG["REQUESTED_FILE"] = "Traženi fajl";
   $LANG["REQ_VOTES_FOR"] = "Glasova za: ";
   $LANG["CANT_VOTE"] = "Glasanje je zatvoreno";
   $LANG["REQ_VOTE"] = "Glasaj!";
   $LANG["REQ_DATE_ADDED"] = "Vrijeme";
   $LANG["REQUEST_BY"] = "Želja od";
   $LANG["REQ_TYPE"] = "Kategorija";
   $LANG["REQ_NOBODY"] = "Za sada niko";
   $LANG["REQ_TABLE"] = "Želje";
   $LANG["REQ_TABLE2"] = "Napravite želju";
   $LANG["TAKEJOB"] = "Ispunjena od";
   $LANG["SUCCSESS_RESET"] = "Uspješno resetovano";
   $LANG["REQ_ADDCOMMENT"] = "Dodaj komentar";
   $LANG["REQ_NOCOMMENT"] = "Želja nema komentara";
   $LANG["REQ_INFO"] = "Info";
   $LANG["REQ_EDIT"] = "Uredi želju";
   $LANG["TAKE_JOB_NOW"] = "Preuzmi odgovornost sada";
   $LANG["SUCCESSFULLY"] = "Uspješno ste glasali za želju broj ";
   $LANG["VOTE_FOR_THIS"] = "Glasaj za ovo";
   $LANG["HERE"] = "ovdje";
   $LANG["BACK_TO"] = "Nazad na";
   $LANG["ALREADY_VOTED"] = "Vi ste već dali svoj glas za ovu želju, dozvoljen je samo jedan glas po želji.";
   $LANG["DOWNL"] = "Downl";
   $LANG["MY_REQUESTS"] = "Moje želje";
   $LANG["BE_CAREFUL"] = "Ako preuzmete posao, samo vi možete ispuniti tu želju. Ako ne možete, zamolite administratora ili osobu koja je postavila želju da je resetuje";
   $LANG["ADD_A_NEW_REQUEST"] = "Dodaj novu želju";
   $LANG["ADD_A_COMMENT"] = "Dodaj komentar";
   $LANG["ADD_A_REQUEST_COMMENT"] = "Dodaj komentar na želju";
   $LANG["ADD"] = "Dodaj";
   $LANG["SEARCH_REQUESTS"] = "Pretraži želje";
   $LANG["INFO"] = "Info";
   $LANG["POSTED_AT"] = "Objavljeno";
   $LANG["REQUEST_DETAILS"] = "Detalji želje";
   $LANG["REQUEST_DETAILS_FOR"] = "Detalji želje za : ";
   $LANG["REQUEST_UPL1"] = "Izaberite želju koju ispunjavate";
   $LANG["REQUEST_UPL2"] = "Izaberite želju i označite DA ako je ispunjavate";
   $LANG["TO_FILL_REQUEST1"] = "Da ispunite ovu želju :";
   $LANG["TO_FILL_REQUEST2"] = "U prvo <i>polje</i> upišite tačan <i>ID torrenta</i>. U drugo <i>polje</i> samo kopirajte/zalijepite tačan <i>URL torrenta</i> ili izmijenite postojeći URL s tačnim ID brojem.";
   $LANG["PLEASE_ENTER_THE_FULL_URL"] = "Molimo unesite puni URL";
   $LANG["PLEASE_ENTER_THE_TITLE"] = "Molimo unesite naslov";
   $LANG["PLEASE_ENTER_THE_FULL_URL_FOR_YOUR_IMAGE"] = "Molimo unesite puni URL vaše slike";
   $LANG["PLEASE_ENTER_THE_EMAIL_ADDRESS"] = "Molimo unesite e-mail adresu";
   $LANG["PLEASE_PROVIDE_A_VALID_EMAIL_ADDRESS"] = "Molimo unesite ispravnu e-mail adresu";
   $LANG["SEARCH_TORRENTSTS"] = "Pretraži torrente";
   $LANG["REQUEST_INFO"] = "Info o želji";
   $LANG["REQUEST_INFO1"] = "Prije nego što postavite vašu želju, provjerite da li taj film / TV Serija već nije među torrentima.";
   $LANG["REQUEST_INFO2"] = "Molimo vas da postavite link od IMDb-a kako bismo lakše pronašli željeni film / seriju.";
   $LANG["REQUEST_INFO3"] = "Kada je moguće, navedite puni scene naziv izdanja.";
   $LANG["REQUEST_INFO4"] = "Za pomoć možete koristiti javne stranice kao što su <a href=http://www.sceper.ws// target=_blank>SCEPER</a> ili <a href=http://www.scene-rls.com target=_blank>SCENE-RLS</a>.</b>";
   $LANG["CHOOSE_TYPE"] = "Izaberite kategoriju";
   $LANG["POSTER"] = "Poster";
   $LANG["SHOW_MY_REQUESTS"] = "Pokaži sve";
   $LANG["DIRECT_LINK"] = "Direktan link do postera";
   $LANG["IMAGE_INFO"] = "Linkovi za slike moraju biti <b>jpg</b>, <b>jpeg</b> ili <b>png</b> formata.";
   $LANG["REQ_URL"] = "Pošto je želja ispunjena, možete je skinuti klikom na ovaj link ";
   $LANG["REQUEST_DELETED_OK"] = "Želja je uspješno izbrisana";
   $LANG["AT_LEAST_ONE"] = "Morate izabrati najmanje jednu želju za brisanje.";
   $LANG["ONLY_FILLED"] = "Samo ispunjene";
   $LANG["ERROR_MSG1"] = "Nemate odgovarajuća prava za pregled želja!";
   $LANG["ERROR_MSG2"] = "Želje su onemogućene!";
   $LANG["REDIRECTING"] = "Preusmjeravanje";
   $LANG["ERROR_MSG3"] = "Ta želja ne postoji.";
   $LANG["REQ_MSG1"] = "Vaša želja";
   $LANG["REQ_MSG2"] = "je ispunjena od strane";
   $LANG["REQ_MSG3"] = "Sada možete preuzeti željeni torrent odavde:";
   $LANG["REQ_MSG4"] = "Ne zaboravite se zahvaliti uploaderu na ispunjenoj želji. Ako slučajno ovo nije vaša želja, molimo vas da ignorišete ovu poruku.";
   $LANG["REQ_MSG5"] = "OVAJ LINK";
   $LANG["REQ_MSG6"] = "Ako ovo nije vaša želja, molimo vas da ne kliknete na link.";
   $LANG["DELETED_THE_REQUEST"] = "uklonite želju";
   $LANG["FILLED_WITH"] = "uspješno je ispunjena";
   $LANG["PMD"] = "Korisnik je automatski obaviješten putem PM-a.  <br />Slučajno ste je označili kao ispunjenu? Bez brige";
   $LANG["AS_UNFILLED"] = "da označite želju kao neispunjenu.  <b>NE</b> otvarajte ovaj link osim ako niste sigurni da postoji problem.";
   $LANG["THANK_YOU_FOR_FILLING"] = "Hvala vam što ste ispunili želju";
   $LANG["VIEW_MORE"] = "Prikaži još želja";
   $LANG["SUCCESSFULLY_RESET"] = "uspješno resetovana.";
   $LANG["CANNOT_RESET"] = "Žao nam je... ne možete resetovati želju čiji niste vlasnik.";
   $LANG["ERROR_MSG4"] = "Istovremeno smijete imati najviše 2 <u>neispunjene</u> želje!";
   $LANG["SCENE_RELEASE_NAME"] = "Unesite iMDB link ovdje";
   $LANG["BE_GENEROUS"] = "Dodatne informacije <b>(Unesite radnju Filma/TV Serije, IMDb link ili slično.)</b>";
   $LANG["DELETED"] = "Izbrisano";
   $LANG["REQUEST_ID"] = "ID želje";
   $LANG["JOB_STATUS"] = "Status želje";
   $LANG["NO_PERMISSION"] = "Nemate dozvolu za ovu radnju!";
   $LANG["DELETE_MY_REQUESTS"] = "Izbriši moje želje";
   $LANG["AUTOLINK1"] = "<span style=color:red>Molimo vas da unesete opis željenog Filma / TV Serije ... naravno i iMDB link također.</span>";
   $LANG["AUTOLINK2"] = "<span style=color:red>Izgleda da nije vaš dan danas! Razlog je što niste unijeli sve potrebne parametre koji su obavezni. &nbsp;&nbsp;&nbsp;Idemo iz početka....&nbsp;&nbsp;</span>";
   $LANG["AUTOLINK3"] = "<span style=color:red>Na žalost, niste izabrali kategoriju koja je obavezna za nastavak. &nbsp;&nbsp;&nbsp;Idemo iz početka....&nbsp;&nbsp;</span>";
   $LANG["NEW_REQUEST"] = "Nova želja";
   $LANG["HAS_BEEN_MADE"] = "je postavljena";
   $LANG["YOU_CAN_NOT_VOTE"] = "Ne možete glasati za ovu želju, neko je već preuzeo posao!";
   $LANG["AGO"] = "prije";
   $LANG["BAD_ID"] = "Pogrešan ID";
   $LANG["NO_TORRENT_ID"] = "Nije unesen ID torrenta!";
   $LANG["NO_TORRENT_ID_URL"] = "U polje za URL u obrascu želje nije unesen ID torrenta!";
   $LANG["A"] = "a";
   $LANG["T"] = "t";
   $LANG["GENRE"] = "Žanr";
   $LANG["WRONG_REQUEST_WITH_ID"] = "Nema želje s ID-om";
   $LANG["NO_BLANK_FIELDS"] = "Ne ostavljajte nijedno polje prazno!";
   $LANG["REVERSE_ORDER"] = "Posljednji komentari obrnutim redoslijedom.";
   $LANG["EDITED_SUCCSESSFULLY"] = "Post je uspješno uređen.";
   $LANG["DELETE_THIS_COMMENT"] = "Upravo ćete izbrisati ovaj komentar. Kliknite";
   $LANG["ACCESS_DENIED"] = "Pristup odbijen";
   $LANG["ORIGINAL_CONTENT"] = "Originalni sadržaj komentara";
   $LANG["NO_POSTER_FOUND"] = "Poster nije pronađen";
   $LANG["VIEW_ORIGINAL_POST"] = "Prikaži originalni post";
   $LANG["REQUEST_BEEN_FILLED"] = "Vaša želja je ispunjena";
   $LANG["IF_YOU_ARE_SURE"] = "ako ste sigurni.";
   $LANG["JOIN"] = "Pridruži se";
   $LANG["ITS_TAKEN"] = "Preuzeto je";
   $LANG["A_NEW_TORRENT"] = "Novi torrent";
   $LANG["HAS_BEEN_UPLOADED"] = "je postavljen";
   $LANG["THE_REQUEST"] = "Želja";
   $LANG["HAS_BEEN_FILLED"] = "je ispunjena";
   $LANG["REQUIRED"] = "Obavezno";
   $LANG["REPUTATION_UPLOADER"] = "Reputacija";

//==| Torrent Details
$LANG["ADDCOMMENT"] = "Dodaj komentar";
$LANG["A_UNKNOWN_ERROR_CONTACT_STAFF"] = "Nepoznata greška, kontaktirajte Staff";
$LANG["BACK_TO_DETAILS"] = "Nazad na detalje";
$LANG["BACK_TO_TORRENT"] = "Nazad na torrent";
$LANG["COMMENTS"] = "Komentari";
$LANG["COMPLETED_DOWNLOADS"] = "Završena preuzimanja za: %s";
$LANG["CONNECTED_SHORT"] = "Povez.";
$LANG["DATE_ADDED"] = "Postavljeno";
$LANG["DATE_COMPLETED"] = "Datum završetka";
$LANG["DOWNLOAD"] = "Preuzmi";
$LANG["DOWNLOAD_NOW"] = "Preuzmi sada";
$LANG["DOWNLOAD_TORRENT"] = "Preuzmi ovaj torrent";
$LANG["EDIT_TORRENT"] = "Uredi Torrent";
$LANG["FINISHED_SHORT"] = "Gotovo";
$LANG["FREE_LEECH"] = "Free Leech";
$LANG["FREE_LEECH_MSG"] = "Samo se upload računa";
$LANG["IMAGE"] = "Slika";
$LANG["INCLUDE_DEAD"] = "Uključujući i torrent bez seeda";
$LANG["INFO_HASH"] = "Info Hash";
$LANG["KEEPCURRENT"] = "Zadrži trenutnu sliku";
$LANG["KEEP_IMAGE"] = "Zadrži sliku";
$LANG["LANG"] = "Jezik";
$LANG["TLANG"] = "Jezik";
$LANG["LAST_CHECKED"] = "Ažurirano";
$LANG["TITLED_SPOKED"] = "Govor/Subtitl";
$LANG["LEFT"] = "Preostalo";
$LANG["LIVE_STATS"] = "Statistika uživo";
$LANG["NO_ACTIVE_PEERS"] = "Nema aktivnih peerova";
$LANG["NO_ACTIVITY"] = "Nema aktivnosti";
$LANG["NO_COMMENTS_YET"] = "Još nema komentara";
$LANG["NO_RESULTS"] = "Prema vašim kriterijima pretrage nije pronađen nijedan torrent.";
$LANG["OUT_OF"] = "od";
$LANG["PORT"] = "Port";
$LANG["RATING_ERROR"] = "Greška pri ocjenjivanju";
$LANG["RATING_SUCCES"] = "Ocjena je uspješno dodana";
$LANG["RATING_THANK"] = "Hvala vam što ste ocijenili ovaj torrent!";
$LANG["REASON_FOR_DELETE"] = "Razlog brisanja:";
$LANG["REPORT_TORRENT"] = "Prijavi ovaj Torrent";
$LANG["REQUEST_A_RE_SEED"] = "Zatraži RE-Seed";
$LANG["RESEED_REQUEST"] = "Reseed zahtjev";
$LANG["SEED"] = "Seed";
$LANG["SEEDS"] = "Seedovi";
$LANG["SHOWALL"] = "Prikaži sve";
$LANG["SHOW_ALL"] = "Pokaži sve od";
$LANG["THIS_TORRENT_HAS_BACKUP_TRACKERS"] = "Ovaj torrent ima i rezervne trackere";
$LANG["THIS_TORRENT_IS_EXTERNALLY_TRACKED"] = "Ovaj torrent prati eksterni tracker";
$LANG["TORRENT_DETAILS_FOR"] = "Detalji torrenta za";
$LANG["TORRENT_DONT_EXIST"] = "Torrent ne postoji";
$LANG["TORRENT_NEED_SEED_MSG"] = "Ako imate neki od ovih torrenta na svom disku, molimo pomozite nam da ih seedamo!<br /><br />";
$LANG["TORRENT_NOT_FOUND"] = "Žao nam je, nije pronađen .torrent s ovim ID-om, vjerovatno je izbrisan.";
$LANG["UPDATE_IMAGE"] = "Ažuriraj sliku";
$LANG["UPLOAD_ANONY"] = "Postavi anonimno";
$LANG["UPLOAD_ANONY_MSG"] = "Vaše korisničko ime neće biti povezano s ovim postavljanjem";
$LANG["UPLOAD_COMPLETE"] = "Postavljanje završeno";
$LANG["UPLOAD_VIEW_DL"] = "Prikaži postavljeni torrent";
$LANG["USER_SHORT"] = "Nick";
$LANG["VIEW_CURRENT_NFO"] = "Prikaži trenutni NFO";
$LANG["WHOS_COMPLETED"] = "Ko je preuzeo?";
$LANG["YOU_RATED"] = "Vi ste ocijenili ovaj torrent sa ocjenom:";
$LANG["TASK_NOT_FOUND"] = "Ovaj zadatak nije pronađen.";
$LANG["TASK_ADMIN"] = "Ovo mogu uraditi samo administratori.";

//==| Torrent Uploads
$LANG["NFO_VIEW"] = "Prikaži NFO";
$LANG["NFO_EDIT"] = "Uredi NFO";
$LANG["NO_NFO"] = "Ovaj torrent nema NFO.";
$LANG["NO_NFO_UPLOADED"] = "NFO nije postavljen";
$LANG["NO_NFO_SIZE"] = "NFO od 0 bajta, želite li postaviti prazan fajl?";
$LANG["NFO_UPLOAD_SIZE"] = "NFO je prevelik! Najveća dozvoljena veličina je 100 kb.";
$LANG["INVALID_IMAGE"] = "Neispravna slika %s";
$LANG["IMAGE_UPLOAD_FAILED"] = "Došlo je do greške pri postavljanju slike %s.";
$LANG["TORRENT_UPLOAD_LOCAL"] = "<div class='success'><span style='color:#0080FF'> Torrent %s je uspješno postavljen!</span><br />
Ne zaboravite sada ponovo preuzeti ovaj torrent, vaš klijent će provjeriti fajlove i možete početi seedati <br />
<a href='download.php?id=%d'><input type='submit' value='Preuzmi sada' class='btn btn-dark'></a> &nbsp <a href='torrents-details.php?id=%d'><input type='submit' value='Prikaži postavljeni torrent' class='btn btn-dark'></a></div>";
$LANG["TORRENT_UPLOAD_EXTERNAL"] = "<center><div class='success'> <span style='color:#0080FF'>Torrent %s je uspješno postavljen!</span></div>
<div style='margin-top:20px; margin-bottom:20px' align='center'><a href='torrents-details.php?id=%d'><input type='submit' class='btn btn-dark' value='Prikaži postavljeni torrent'></a></div></center>";

//==| Torrents
$LANG["ALL_CAT"] = "Sve";
$LANG["ALL"] = "Svi";
$LANG["TYPES"] = "Vrsta";
$LANG["INCL_DEAD"] = "Uključujući mrtve";
$LANG["ANY_FREE"] = "Bilo koji (Freeleech ili NE)";
$LANG["ALL_LANG"] = "Svi jezici";

//==| Words
$LANG["REGISTERED"] = "Registrovan";
$LANG["MALE"] = "Muško";
$LANG["FEMALE"] = "Žensko";
$LANG["ACCOUNT_STATUS"] = "Status naloga";
$LANG["ACCOUNT_USER"] = "Korisnik naloga";
$LANG["ACTIVE"] = "Aktivni";
$LANG["ADDED"] = "Postavljeno";
$LANG["ADDEDS"] = "Započet DL";
$LANG["ADDITIONAL_INFO"] = "Dodatne informacije";
$LANG["ADD_WARNING"] = "Dodaj upozorenje";
$LANG["ADMIN"] = "Admin";
$LANG["AGE"] = "Starost";
$LANG["ANONYMOUS_UPLOAD_MSG"] = "Vaše korisničko ime neće biti povezano s ovim torrentom";
$LANG["ANONYMOUS_UPLOAD_MSG2"] = "Ime uploadera neće biti povezano s ovim torrentom";
$LANG["ASCEND"] = "Rastuće";
$LANG["AUTHOR"] = "Autor";
$LANG["AVG_DAILY_DL"] = "Dnevno preuzeto";
$LANG["AVG_DAILY_UP"] = "Dnevno uploadovano";
$LANG["TORRENTS_UPLOADED"] = "Postavljeni torrenti";
$LANG["BACK"] = "Nazad";
$LANG["BANNED"] = "Zabranjen";
$LANG["BANS_WARNINGS"] = "Zabrane i upozorenja";
$LANG["BY"] = "od";
$LANG["CAT"] = "Kat.";
$LANG["CATEGORIES"] = "Kategorije";
$LANG["CATEGORY"] = "Kategorija";
$LANG["CATEGORY_FILTER"] = "Filter kategorija";
$LANG["CLIENT"] = "Klijent";
$LANG["COMPLETE"] = "Završeno";
$LANG["COMPLETED"] = "Kompletirano";
$LANG["COMPLETEDS"] = "Skinut";
$LANG["CONFIRM"] = "Potvrdi";
$LANG["CONNECTED"] = "Povezan";
$LANG["CONTENTS"] = "Sadržaj";
$LANG["COUNTRY"] = "Država";
$LANG["CURRENT_LOAD"] = "Trenutno opterećenje";
$LANG["CUSTOM_TITLE"] = "Prilagođena titula";
$LANG["DEL"] = "Briši";
$LANG["DELETED_BY"] = "Izbrisao";
$LANG["DELETE_ACCOUNT"] = "Izbriši ovaj nalog";
$LANG["DELETE_TORRENT"] = "Izbriši ovaj torrent";
$LANG["DESCEND"] = "Opadajuće";
$LANG["DESCRIPTION"] = "Radnja";
$LANG["DETAILS"] = "Detalji";
$LANG["DISABLED"] = "Onemogućen";
$LANG["DISPLAY"] = "Prikaz";
$LANG["DONATE"] = "Doniraj";
$LANG["DONATED"] = "Donirano";
$LANG["DOWNLOADED_SHORT"] = "Preuz.";
$LANG["EDIT"] = "Uredi";
$LANG["EDITED_OK"] = "Uspješno uređeno";
$LANG["EMAIL"] = "E-mail";
$LANG["ENABLED"] = "Omogućeno";
$LANG["EXAMPLE"] = "Primjer";
$LANG["EXPIRE"] = "Ističe";
$LANG["EXTERNAL"] = "Eksterni";
$LANG["FAILED"] = "";
$LANG["FILE"] = "Fajl";
$LANG["FILE_LIST"] = "Lista fajlova";
$LANG["FINISHED"] = "Završeno";
$LANG["FORUM_BANNED"] = "Nažalost, zabranjen vam je pristup forumima. Ako ne znate razlog, kontaktirajte nekoga iz Staffa.";
$LANG["FRIEND"] = "Prijatelj";
$LANG["GENDER"] = "Spol";
$LANG["GO"] = "Idi";
$LANG["HEALTH"] = "Zdravlje";
$LANG["HIDDEN"] = "Skriveno";
$LANG["HISTORY"] = "Historija";
$LANG["HITS"] = "Pregledi";
$LANG["IN"] = "u";
$LANG["IP"] = "IP";
$LANG["ID"] = "ID";
$LANG["IP_ADDRESS"] = "IP adresa";
$LANG["JOINED"] = "Pridružen";
$LANG["LAST_ACCESS"] = "Posljednja posjeta";
$LANG["LAST_SEEN"] = "Posljednji put viđen";
$LANG["LEECHERS"] = "Leecheri";
$LANG["LOAD_15_MINS"] = "Opterećenje prije 15 min";
$LANG["LOAD_5_MINS"] = "Opterećenje prije 5 min";
$LANG["LOCAL"] = "Lokalni";
$LANG["MODERATOR"] = "Moderator";
$LANG["MODERATOR_COMMENTS"] = "Komentari moderatora";
$LANG["MOD_COMMENT"] = "Registrovan";
$LANG["NEW"] = "Novo";
$LANG["OFFLINE"] = "Offline";
$LANG["ONLINE"] = "Online";
$LANG["OR"] = "ili";
$LANG["OTHER"] = "Ostalo";
$LANG["PASSWORD_NO_MATCH"] = "Lozinka se ne podudara.";
$LANG["PASSWORD_INCORRECT"] = "Pogrešna lozinka.";
$LANG["PEERS"] = "Peerovi";
$LANG["POLL"] = "Anketa";
$LANG["POSTED"] = "Objavljeno";
$LANG["PREVIOUS"] = "Prethodno";
$LANG["PROFILE"] = "Profil";
$LANG["PUT"] = "Stavi";
$LANG["RAM_USED"] = "Iskorišteni RAM";
$LANG["RATE"] = "Ocijeni";
$LANG["RATINGS"] = "Ocjene";
$LANG["REASON"] = "Razlog";
$LANG["REFRESH"] = "Osvježi";
$LANG["REGISTER_NEW"] = "Registruj novi nalog";
$LANG["REMARKS"] = "Napomene";
$LANG["REPEAT"] = "Ponovi";
$LANG["REPORT"] = "Prijavi";
$LANG["REPORTED"] = "Prijavljeno";
$LANG["RESET_PASSKEY"] = "Resetuj passkey";
$LANG["RESET_PASSKEY_MSG"] = "Sve aktivne torrente morate ponovo preuzeti da biste nastavili preuzimati/seedati";
$LANG["RESULT"] = "Rezultat";
$LANG["REVERT"] = "Poništi promjene";
$LANG["SEEDERS"] = "Seederi";
$LANG["SEEDING"] = "Seeda";
$LANG["SEND_PM"] = "Pošalji PM";
$LANG["SHOUT"] = "Pošalji";
$LANG["SIGNATURE"] = "Potpis";
$LANG["SIZE"] = "Veličina";
$LANG["SMILES"] = "Smajliji";
$LANG["SORRY"] = "Žao nam je";
$LANG["SPEED"] = "Brzina";
$LANG["STATISTICS"] = "Statistika";
$LANG["SYNTAX"] = "Sintaksa";
$LANG["TAGS"] = "Tagovi";
$LANG["TEAM"] = "Tim";
$LANG["TEAM_CREATE"] = "Napravi tim";
$LANG["TEAM_LOGO"] = "Logo";
$LANG["TEMPLATES"] = "Šabloni";
$LANG["THEME"] = "Tema";
$LANG["TIMEZONE"] = "Vremenska zona";
$LANG["TORRENT"] = "Torrent";
$LANG["TORRENT_NAME"] = "Naziv torrenta";
$LANG["TRACKER"] = "Tracker";
$LANG["TRACKERS"] = "Trackeri";
$LANG["TRACKING"] = "Praćenje";
$LANG["TYPE"] = "Vrsta";
$LANG["UNDO"] = "Poništi";
$LANG["UPLOADED_SHORT"] = "Upl.";
$LANG["UPLOADERS"] = "Uploaderi";
$LANG["UPTIME"] = "Vrijeme rada";
$LANG["USERCLASS"] = "Klasa korisnika";
$LANG["VIEWS"] = "Pregleda";
$LANG["VIEWED"] = "Pogledano";
$LANG["VISIBLE"] = "Vidljivo";
$LANG["VOTE"] = "Glasaj";
$LANG["VOTES"] = "Glasovi";
$LANG["WAIT"] = "Čekaj";
$LANG["WARNED"] = "Upozoren";
$LANG["WARNED_BY"] = "Upozorio";
$LANG["WARNINGS"] = "Upozorenje";
$LANG["WELCOME"] = "Dobro došli";
$LANG["MAIL_RECOVER"]  = "Podaci o računu poslani su e-mailom na %s.<br />Molimo vas pričekajte nekoliko minuta da e-mail stigne.";
$LANG["USER_DELETE"]   = "Korisnik je izbrisan iz baze podataka.";

$LANG["TORRENT_LANG"] = "Jezik torrenta";
$LANG["ANONYMOUS"] = "Anonimno";
$LANG["UNKNOWN_USER"] = "Nepoznat korisnik";
$LANG["UNKNOWN_NA"] = "Nepoznato / N/A";

//==| Torrent Table
$LANG["NFO"] = "NFO";
$LANG["DL"]    = "DL";
$LANG["COMM"]  = "Kom.";
$LANG["C"]     = "C";
$LANG["E"]     = "E";
$LANG["L"]     = "L";
$LANG["S"]     = "S";
$LANG["L/E"]   = "L/E";

//==| Comment Table
$LANG["DELUSER"] = "Izbrisan korisnik";

$LANG["SUCCESS"] = "Uspješno";
$LANG["SAVE"] = "Sačuvaj";
$LANG["DELETE"] = "Izbriši";

//==| Parse Torrent
$LANG["PARSE_CONTENTS"] = "Greška parsera: greška pri otvaranju torrenta, nije moguće pročitati sadržaj.";
$LANG["PARSE_OPEN"] = "Greška parsera: greška pri otvaranju torrenta.";
$LANG["PARSE_DECODE"] = "Greška parsera: greška pri otvaranju torrenta, nije moguće dekodirati.";

//==| Download Torrent
$LANG["FILE_NOT_FOUND"] = "Fajl nije pronađen";
$LANG["BANNED_TORRENT"] = "Torrent je zabranjen.";
$LANG["FILE_UNREADABLE"] = "ID i torrent su pronađeni, ali torrent NIJE moguće pročitati!";
$LANG["FILE_NOT_FILE"]  = "ID je pronađen u bazi podataka, ali torrent je nestao!<br /><br />Provjerite da su putanje na serveru i CHMOD dozvole ispravne!";

//==| Diverse
$LANG["NO_STAFF_HERE"] = "Nema javnih članova Staffa za prikaz.";
$LANG["CONFIRM_EXPIRE"] = "Nije pronađen korisnik s tim ID-om, nepotvrđeni nalozi ističu nakon %d dana.";
$LANG["MESSAGES_SENT"] = "Poslane poruke";
$LANG['ACP_CENSORED']='Postavke cenzurisanih riječi';
$LANG['ACP_CENSORED_NOTE']='Upišite <b>jednu riječ po liniji</b> da je zabranite i bit će zamijenjena sa';
$LANG["LAST_VISIT"] = "Posljednja posjeta";
$LANG["AVG_DAILY_UL"] = "Dnevno uploadovano";
$LANG["FORUM_MANAGEMENT"] = "Upravljanje forumom";
$LANG["DISCLAIMERTXT"] = "<table align=center>
	<tr><td>
		Nijedan od ovdje prikazanih fajlova ne nalazi se na ovom serveru. Ove linkove postavljaju isključivo korisnici stranice.
	</td></tr><tr><td>
		Administratori ove stranice ne mogu se smatrati odgovornim za ono što članovi objavljuju ili bilo šta drugo što dijele.
	</td></tr><tr><td>
		Ovu stranicu <b>ne smijete koristiti</b> za distribuciju ili preuzimanje materijala za koji nemate <b>zakonska</b> prava.
	</td></tr><tr><td align=center>
		<b>Vaša je lična odgovornost da se pridržavate ovih uslova!<b>
	</td></tr>
</table>";
$LANG["FORUMS"] = "Forumi";
$LANG["SEARCH"] = "Pretraži";
$LANG["NOTHING_FOUND"] = "Ništa nije pronađeno";
$LANG["ACCEPT_PMS"] = "Prihvatam PM";
$LANG["_LEFT_"] = "lijevo";
$LANG["_ADMIN_CP_BLC_"] = "Upravljanje blokovima";
$LANG["INC_DEAD"] = "Uključujući mrtve";

//==| Holes Filled
$LANG["DEAD_EX_TOR"] = "Mrtvi eksterni torrenti";
$LANG["DEAD_LO_TOR"] = "Mrtvi lokalni torrenti";
$LANG["NO_DEAD_EX_TOR"] = "Trenutno nema mrtvih eksternih torrenta!";
$LANG["NO_DEAD_LO_TOR"] = "Trenutno nema mrtvih lokalnih torrenta!";
$LANG["NOTHING_SELECTED"] = "Ništa nije izabrano";
$LANG["UPLOAD_COVER_IMAGE"] = "<span>Za ovaj torrent morate postaviti <span style=color:#0080FF>sliku omota</span>.</span>";
$LANG["CP_DELETED_ENTRIES"] = "Unosi su izbrisani. ";
$LANG["UPLOAD_COVER"] = "Morate postaviti sliku omota!";
$LANG["CHAT"] = "Chat";
$LANG["NOCOMMENTS"] = "Nema komentara";
$LANG["STAFFCPL"] = "Kontrolni panel Staffa";
$LANG["ACCOUNTL"] = "Upravljajte svojim nalogom";
$LANG["EXTRACT_TEXT"] = "Izdvaja samo tekst iz NFO fajla";
$LANG["EXTRACTED"] = "Izdvojeni tekst";
$LANG["RIP_NFO"] = "Izdvoji NFO";
$LANG["COUNT"] = "Broj";
$LANG["DUPLICATEIP"] = "Duple IP adrese";
$LANG["DUPLICATEIPINFO"] = "Ova stranica prikazuje sve korisnike za koje baza pokazuje da imaju više od jednog naloga povezanog s njihovom IP adresom.";
$LANG["LANGUAGE_BLOCK"] = "Jezik&nbsp;&nbsp;&nbsp;";
$LANG["BROWSE"] = "Pregledaj";
$LANG["LATEST_10_TORRENTS"] = "10 NAJNOVIJIH TORRENTA";
$LANG["TOP_LOCAL_TORRENTS"] = "Najaktivniji lokalni torrenti";
$LANG["TOP_TORRENTS"] = "Najaktivniji torrenti";
$LANG["TO"] = "Za";
$LANG["UPLOAD_IMAGE"] = "Postavi sliku";
$LANG["COVER_IMAGE"] = "Slika omota";
$LANG["POSTER_IMAGE"] = "Poster";
$LANG["SEE"] = "Pogledaj";
$LANG["ONLINE_GAMES"] = "Online igre";
$LANG["NOTHING"] = "Ovdje nema ničega!";
$LANG["AVATAR_URL"] = "URL avatara";
$LANG["INVITATIONS"] = "Pozivnice";
$LANG["HNRLEVEL"] = "Nivo Hit and Run-ova";
$LANG["HNRFULL"] = "Kada se popuni, ovaj nalog će biti onemogućen";
$LANG["EDIT_ACCOUNT_SETTINGS"] = "Nalog je uspješno uređen";
$LANG["SEND_INVITE"] = "Pošalji pozivnicu";
$LANG["WAITING_FOR_STATS"] = "Još nema unosa, čeka se statistika!";
$LANG["ADDON_UPLOADER_RANK"] = "Rang uploadera";

//==| Uploader application
$LANG["UP_APPS"] = "Prijave za uploadere";
$LANG["YOU_MUST_REG"] = "Minimalan uslov za ispunjenje ovog zahtjeva je da ste registrovani više od";
$LANG["DAYS_AGO_TO_UP"] = "dana da biste bili prihvaćeni kao uploader";
$LANG["UPLOADER_APPLICATION"] = "Prijava za uploadera";
$LANG["UPLOADER_OBLIGATIONS"] = "Kao uploader bit ćete obavezni postaviti najmanje 6 torrenta mjesečno, u suprotnom ćete biti degradirani.";
$LANG["ASK_UPLOADER_CLASS"] = "Ako ste odlučili postati uploader, popunite obrazac ispod da zatražite prijem u naš upload tim.";
$LANG["WAIT_FOR_VOTES"] = "Nakon što pošaljete prijavu, morate sačekati glasanje Staffa. Rezultat ćete dobiti putem PM-a.";
$LANG["JOINED_DATE"] = "Datum pridruživanja";
$LANG["I_HAVE_AT_LEAST"] = "Imam najmanje";
$LANG["OF_UPLOAD_REGISTERED"] = "zabilježenog uploada";
$LANG["WHAT_I_PLAN_TO_UPLOAD"] = "Kakve torrente planiram ovdje postavljati";
$LANG["WHY_I_SHOULD_BE_PROMOTED"] = "Zašto bih trebao biti primljen u tim uploadera";
$LANG["UPLOAD_ONLY_QUALITY"] = "Razumijem da moram postavljati samo izdanja najboljeg kvaliteta";
$LANG["I_KNOW_TO_UPLOAD"] = "Znam kako postaviti torrent i napraviti opis";
$LANG["I_UNDERSTAND_SEEDING"] = "Razumijem da moram seedati postavljene torrente dok ne budu imali najmanje 3 seedera";
$LANG["MY_RATIO_IS_GOOD"] = "Moj ratio je najmanje <span style='color:red'>1.00</span> ili veći";
$LANG["SEND_ONLY_IF_YOU_ARE_SERIOUS"] = "Pošaljite prijavu samo ako ozbiljno namjeravate postavljati, u suprotnom ćete biti kažnjeni";
$LANG["SEND_APPLICATION"] = "Pošalji prijavu";
$LANG["UP_APP_REQUEST"] = "Vaša prijava za uploadera";
$LANG["YOUR_APP_SUCCESS"] = "Vaša prijava je uspješno poslana Staffu";
$LANG["CAN_CHECK_VOTES"] = "Sada morate sačekati odluku Staffa. Dobit ćete PM s rezultatom glasanja.";
$LANG["FAILED_TO_SEND_APP"] = "Slanje prijave nije uspjelo";
$LANG["MUST_WRITE_KIND_OF_TORR"] = "Morate napisati kakve torrente planirate ovdje postavljati";
$LANG["MUST_WRITE_THE_REASON"] = "Morate napisati zašto mislite da bismo vas trebali primiti u tim uploadera";
$LANG["YOU_ALREADY_CAN_UPLOAD"] = "Već imate mogućnost postavljanja";
$LANG["APP_UNDER_REVIEW"] = "Vaša prijava je još uvijek <b>na razmatranju</b>";
$LANG["VOTING_STATUS"] = "Kada Staff glasa i donese odluku, rezultat ćete dobiti putem PM-a";
$LANG["POLL_ARE"] = "Glasanje je";
$LANG["APP_ALREADY_SEND"] = "Vaša prijava je već poslana";
$LANG["REQ_TO_PROMOTE_AND_CLOSE_APP"] = "Zahtjev za unapređenje korisnika i zatvaranje glasanja za prijavu br.";
$LANG["WAS_RECEIVED"] = "je primljen";
$LANG["REQ_DENIED"] = "Zahtjev odbijen";
$LANG["REQ_MIN"] = "potrebno je najmanje";
$LANG["VOTES_TO_CLOSE"] = "glasova za zatvaranje glasanja";
$LANG["YOR_VOTE_FOR_APP"] = "Vaš glas za prijavu br.";
$LANG["YOU_VOTED"] = "Glasali ste";
$LANG["ADD_COMMENT"] = "Dodaj komentar";
$LANG["POLL_OPEN"] = "Glasanje&nbsp;otvoreno";
$LANG["POLL_CLOSED"] = "Glasanje&nbsp;zatvoreno";
$LANG["PROMOTE_USER"] = "Unaprijedi korisnika";
$LANG["REMOVE_POLL"] = "Ukloni glasanje";
$LANG["STAFF_COMMENTS"] = "Komentari Staffa:";
$LANG["WRITE_YOUR_COMMENT_HERE"] = "Ovdje napišite svoj komentar";
$LANG["THE_APP_NUM"] = "Prijava br.";
$LANG["REMOVED_FROM_DB"] = "je uklonjena iz baze podataka";
$LANG["RECENT_UP_APP"] = "Nedavne prijave za uploadere";
$LANG["NO_APP_YET"] = "Trenutno nema poslanih prijava";
$LANG["NAME_DATE"] = "Ime/Datum";
$LANG["PROPOSED_CONTENT"] = "Predloženi sadržaj za postavljanje";
$LANG["REASONS_APROVE"] = "Razlozi za unapređenje";
$LANG["QUALITY"] = "Kvalitet";
$LANG["VOT"] = "Glas";
$LANG["UPL"] = "Upload";
$LANG["UP_APP_WAS"] = "Prijava za uploadera je";
$LANG["ACCEPTED"] = "Prihvaćena";
$LANG["DENIED"] = "Odbijena";
$LANG["YOU_ALREADY_FILED_APP"] = "Već ste poslali prijavu! Ako se želite ponovo prijaviti, pošaljite poruku Staffu";
$LANG["ADDED_COMMENT_TO_APP"] = "Dodan komentar na prijavu br.";
$LANG["MANAGEMENT"] = "Upravljanje";
$LANG["NUM"] = "Br.";
$LANG["PASS_RATIO_REQ"] = "Korisnik ispunjava uslov za ratio";
$LANG["PASS_UPLOAD_REQ"] = "Korisnik ispunjava uslov za upload";
$LANG["KNOWS_UPLOAD"] = "Korisnik zna kako postaviti torrente";
$LANG["KNOWS_QUALITY"] = "Korisnik zna da mora postavljati samo kvalitetna izdanja";
$LANG["KNOWS_SEEDING"] = "Korisnik zna pravila seedanja torrenta";

//==| Profile completion
$LANG['PRO_COMPLETE_INFO'] = 'Ispunjavanje sljedećih polja na vašem nalogu rezultiraće povećanjem trake progresa: <br />%s<br /><br />';
$LANG['PRO_COMPLETE'] = 'Popunjenost profila';
$LANG['PRO_PERCENT']  = 'Vaš profil je %d&#37; kompletan.';

$LANG['BITBUCK_PERCENT']  = 'Vaš BitBucket je %d&#37; pun';
$LANG['BITBUCK_COMPLETE_INFO'] = 'Popunjavanje sljedećih polja u vašem BitBucketu povećat će traku napretka: <br />%s<br /><br />';

//==| Upload Manager
$LANG["INFO_UP_BONUS"] = "
<table align='center' border='0'><tr><td>
<div style='margin-top:10px; color:#0080FF'>Izaberite klasu kojoj želite izmijeniti upload ili ostavite <b>Svim članovima</b></div>
<div style='color:#0080FF'>Označite <b>Sistem</b> ako želite da on bude pošiljalac poruka, u suprotnom ćete to biti vi</div>
<div style='margin-bottom:20px; color:#0080FF'>Upišite vrijednost za opciju koju ste izabrali i kliknite dugme <b>Pošalji</b></div>
</td></tr></table>";

$LANG["UP_MANAGER"] = "Upravljanje uploadom";
$LANG["UP_UPDATED"] = "Operacija je uspješno izvršena.";
$LANG["UP_ADD"] = "<b>DODAJ</b> na trenutni upload:";
$LANG["UP_DED"] = "<b>ODUZMI</b> od trenutnog uploada:";
$LANG["UP_MUL"] = "<b>POMNOŽI</b> trenutni upload sa:";
$LANG["UP_DIV"] = "<b>PODIJELI</b> trenutni upload sa:";
$LANG["UP_REP"] = "<b>ZAMIJENI</b> trenutni upload sa:";
$LANG["UP_ADDED"] ="%s je dodao %s GB uploada svim članovima klase: %s";
$LANG["UP_DEDUCTED"] ="%s je oduzeo %s GB uploada svim članovima klase: %s";
$LANG["UP_MULTIPLIED"] ="%s je pomnožio sa %s upload svim članovima klase: %s";
$LANG["UP_DIVIDED"] ="%s je podijelio sa %s upload svim članovima klase: %s";
$LANG["UP_REPLACED"] ="%s je zamijenio sa %s upload svim članovima klase: %s";
$LANG["TO_ALL_MEMBERS"] = "Svim članovima";
$LANG["ALL1"] = "Svi";

$LANG["SUBJECT_ADD"] = "Dodali smo GB uploada na vaš nalog";
$LANG["MSG_ADD"] = "[size=2][color=#FF2500][b]Hej, dodali smo %s GB uploada na vaš nalog![/b][/color][/size]
Molimo ne mislite da je ovo vrijeme da prestanete seedati. Ista pravila važe kao i uvijek, a leechere ne volimo...
Dakle, ako niste leecher, preuzmite nešto lijepo i uživajte!\nKlasa na koju se odnosi: %s.";

$LANG["SUBJECT_DED"] = "Oduzeli smo GB uploada s vašeg naloga";
$LANG["MSG_DED"] = "[size=2][color=#FF2500][b]Hej, oduzeli smo %s GB uploada s vašeg naloga![/b][/color][/size]
Molimo ne mislite da je ovo vrijeme da prestanete seedati. Ista pravila važe kao i uvijek, a leechere ne volimo...
Dakle, ako niste leecher, preuzmite nešto lijepo i uživajte!\nKlasa na koju se odnosi: %s.";

$LANG["SUBJECT_MUL"] = "POMNOŽILI smo vaš upload";
$LANG["MSG_MUL"] = "[size=2][color=#FF2500][b]Hej, POMNOŽILI smo vaš upload sa %s[/b][/color][/size]
Molimo ne mislite da je ovo vrijeme da prestanete seedati. Ista pravila važe kao i uvijek, a leechere ne volimo...
Dakle, ako niste leecher, preuzmite nešto lijepo i uživajte!\nKlasa na koju se odnosi: %s";

$LANG["SUBJECT_DIV"] = "PODIJELILI smo vaš upload";
$LANG["MSG_DIV"] = "[size=2][color=#FF2500][b]Hej, PODIJELILI smo vaš upload sa %s[/b][/color][/size]
Molimo ne mislite da je ovo vrijeme da prestanete seedati. Ista pravila važe kao i uvijek, a leechere ne volimo...
Dakle, ako niste leecher, preuzmite nešto lijepo i uživajte!\nKlasa na koju se odnosi: %s";

$LANG["SUBJECT_REP"] = "ZAMIJENILI smo vaš upload";
$LANG["MSG_REP"] = "[size=2][color=#FF2500][b]Hej, ZAMIJENILI smo vaš upload sa %s GB[/b][/color][/size]
Molimo ne mislite da je ovo vrijeme da prestanete seedati. Ista pravila važe kao i uvijek, a leechere ne volimo...
Dakle, ako niste leecher, preuzmite nešto lijepo i uživajte!\nKlasa na koju se odnosi: %s";

//==| Upload Transfer

$LANG["DONATE_UPLOAD_MESSAGE"] = "<span style=color:#0090FF>
Unesite korisničko ime, upišite iznos, izaberite mjernu jedinicu i kliknite Prenesi<br />
Upisani iznos bit će oduzet od vašeg uploada &nbsp;i prenesen ovom korisniku</span>";
$LANG["TRANSFER_UPLOAD"] = "Prenesi upload";
$LANG["DONATE_TO"] = "Pokloni korisniku";
$LANG["ANONYMOUS_TRANSFER"] = "Anonimni prijenos";
$LANG["AMOUNT_CREDIT"] = "Iznos kredita";
$LANG["USER_NOT_FOUND"] = "U bazi nije pronađen nijedan član s ovim imenom";
$LANG["SELECT"] = "Izaberi";
$LANG["TRANSFER"] = "Prenesi";
$LANG["WRITE_USER_TO_TRANSFER"] = "Morate upisati ispravno korisničko ime koje će primiti vaš prijenos";
$LANG["WRITE_WRONG_AMMOUNT"] = "Niste ispravno upisali iznos za prijenos, mora biti najmanje 0.001";
$LANG["MORE_THAN_YOU_HAVE"] = "Pokušali ste prenijeti više uploada nego što trenutno imate";
$LANG["YOU_GAVE"] = "Prenijeli ste";
$LANG["UPLOAD_TO"] = "upload kredita korisniku";

//==| Vip Options

$LANG["VIP_TORR"] = "Označite ovu opciju ako je torrent za VIP grupu";
$LANG["ADD_NEW"] = "Dodaj novo";
$LANG["ADDON_VIP_MANAGEMENT"] = "VIP / Patreon upravljanje";
$LANG["AMOUNT"] = "Iznos";
$LANG["BONUS_POINT"] = "Bonus poeni";
$LANG["CURRENCY_TYPE"] = "Valuta";
$LANG["DONATION_EMAIL"] = "E-mail za donacije";
$LANG["DURATION"] = "Trajanje";
$LANG["EDIT_SAVE"] = "Uredi/Sačuvaj";
$LANG["ENABLED_DONOR_FREELEECH"] = "Free Leech za donatore omogućen";
$LANG["ENABLED_SEEDBONUS"] = "SeedBonus omogućen";
$LANG["FREE_DOWNLOADS"] = " Besplatna preuzimanja";
$LANG["GRAND_TOT_NEED"] = "Ukupno potrebno";
$LANG["LAST_CHANGED"] = "Posljednja izmjena";
$LANG["MONTHS"] = "Mjeseci";
$LANG["PICTURE"] = "Slika";
$LANG["UPLOAD_GB"] = "Upload GB";
$LANG["YEARS"] = "Godina";

///// Global themes change /////

$LANG["CHANGE_ALL_USER_THEME"] = "<span style=color:red>Promijeni aktivnu temu svim korisnicima u</span>";
$LANG["SET_ALL_USER_THEMES"] = "Globalna promjena teme";
$LANG["HEADERGLOBAL_THEME"] = "Globalni uređivač tema";
$LANG["YESTHEMECHANGE"] = "Promijeni sve teme";
$LANG["THEME_TEXT"] = "Da li ste sigurni da želite promijeniti temu za <b><span style=color:red>SVAKOG</span></b> korisnika na stranici?";

$LANG["HOMEA"] = "Početna";
$LANG["LOGIN"] = "Prijava";
$LANG["LOGOUTA"] = "Odjava";
$LANG["ADMINCP"] = "Admin";
$LANG["LOGOUT"] = "Odjava";
$LANG["MEMBERS"] = "Članovi";
$LANG["NAVIGATION"] = "Navigacija";
$LANG["SIGNUP"] = "Registracija";
$LANG["SIGNUPA"] = " Registracija";
$LANG["T_WEBSEED"] = "WEBSEED";
$LANG["WEBSEED_TORRENT"] = " Webseed";
$LANG["VIP_TORRENT"] = " V.I.P";
$LANG["VIP_MSG"] = " Ovaj torrent je samo za VIP korisnike";
$LANG["WEBSEED_MSG"] = " Ovaj torrent ima WEB seedera";
$LANG["RECOMMENDED_MSG"] = " Ovaj torrent preporučujemo za preuzimanje";

//==| Requests

$LANG["NOT_FILLED_YET"] = "Još nije ispunjena";
$LANG["IS_ON_THE_JOB"] = "radi na tome";
$LANG["FILL_REQUEST"] = "Ispuni želju";
$LANG["HOW_TO_FILL_REQUEST"] = "U prvo polje upišite ID postavljenog torrenta (broj na kraju URL adrese)
<div style='margin-top:3px'>U drugom polju samo dopunite već upisani URL istim ID-om</div>";
$LANG["EDIT_REQUEST"] = "Uredi želju";
$LANG["ID_NOT_FOUND"] = "ID nije pronađen";
$LANG["REQUEST_NOT_EXIST"] = "Ova želja ne postoji";
$LANG["YOU_ALREADY_VOTED"] = "Već ste glasali, dozvoljen je samo 1 glas po želji";
$LANG["NOT_A_REAL_ID"] = "Nije stvarni ID";
$LANG["ADD_NEW_REQUEST"] = "Dodaj novu želju";
$LANG["VIEW_YOUR_REQUESTS"] = "Prikaži svoje želje";
$LANG["REQUEST_TITLE"] = "Naslov želje";
$LANG["ADDEDBY"] = "Postavio";
$LANG["NOBODY"] = "Niko";
$LANG["IF_TAKE_JOB"] = "Ako preuzmete posao, samo vi možete ispuniti tu želju";
$LANG["IF_TAKE_THIS_JOB"] = "Ako preuzmete ovaj posao, samo vi možete ispuniti ovu želju";
$LANG["RESET_JOB"] = "RESETUJ posao";
$LANG["TAKE_JOB"] = "Preuzmi posao";
$LANG["TAKE_A_TASK"] = "Preuzmi zadatak";
$LANG["FILLED"] = "Ispunjeno?";
$LANG["FILLED_BY"] = "Ispunio";
$LANG["MAKE_REQUEST"] = "Napravi želju";
$LANG["MY_REQUEST"] = "Prikaži moje želje";
$LANG["REQUEST"] = "Želja";
$LANG["REQUESTED"] = "Traženi torrenti";
$LANG["REQUEST_CAT"] = "Kategorija želje";
$LANG["REQUEST_DESC"] = "Opis";
$LANG["REQUEST_MISC1"] = "samo kopirajte / zalijepite URL torrenta koji ste postavili kao ispunjenje želje u polje ispod";
$LANG["REQUEST_SEND"] = "Pošalji želju";
$LANG["REQUEST_URL"] = "URL torrenta za ovu želju";
$LANG["REQUEST_URL2"] = "DIRECT-TO-URL-HERE";
$LANG["PROVIDE_SCENE_NAME"] = "<span style=color:#ed0909><b>Pravila za želje:</b></span> Provjerite da želja koju postavljate nije već tražena ili postavljena na tracker! Ne tražite materijal koji već postoji na trackeru samo zato što nema titl na našem jeziku. Obavezno je da vaša želja pored odgovarajućeg opisa sadrži i odgovarajući link (npr. gamespot za igre i imdb za filmove). <span style=color:#ed0909>Zabranjeno je tražiti materijale koji još nisu izašli. Zabranjeno je tražiti XXX materijal.</span>  Molimo pokušajte navesti puni scene naziv izdanja u polju <b>Naslov !</b>";
$LANG["SEARCH_TO_BE_SURE"] = "<span style=color:#ed0909><b>Prije slanja želje provjerite da ono što tražite već nije ovdje</b></span>";
$LANG["EDIT_COMMENT_FOR"] = "Uredi komentar za";
$LANG["VIEW_ORIGINAL"] = "Prikaži original";
$LANG["VIEW_ORIGINAL_COMMENT"] = "Prikaži originalni komentar";
$LANG["ORIGINAL_CONTENT_OF_NO"] = "Originalni sadržaj komentara br.";
$LANG["ADD_COMMENT_TO"] = "Dodaj komentar na";
$LANG["EDITED_BY"] = "Uredio";
$LANG["AT"] = "u";
$LANG["SURE_TO_DELETE_COMMENT"] = "Upravo ćete izbrisati ovaj komentar, da li ste sigurni?";
$LANG["DELETE_COMMENT"] = "Izbriši komentar";
$LANG["NO_COMMENTS"] = "Još nema komentara";
$LANG["NO_RIGHTS_TO_VIEW_REQ"] = "Nemate odgovarajuća prava za pregled želja";
$LANG["REQ_DISABLED"] = "Želje su onemogućene";
$LANG["SUCCESS_VOTE_REQ"] = "Uspješno ste glasali za želju";
$LANG["INVALID_URL"] = "Neispravan URL";
$LANG["NOT_TORRENT_ID"] = "Nije ID torrenta";
$LANG["REQUEST_FILLED"] = "Želja je uspješno ispunjena sa";
$LANG["ANNOUNCED_VIA_PM"] = "je obaviješten putem PM-a";
$LANG["APPLICANT"] = "Podnosilac želje";
$LANG["FILLED_ACCIDENT"] = "Slučajno ste je označili kao ispunjenu?";
$LANG["CLICK_HERE"] = "KLIKNITE OVDJE";
$LANG["TO_MAKE_UNFILLED"] = "da označite želju kao neispunjenu";
$LANG["NOT_FOLLOW"] = "<b>NE</b> otvarajte ovaj link osim ako niste sigurni da postoji problem";
$LANG["TANKS_FOR_SOLVING"] = "Hvala vam što ste ispunili ovu želju";
$LANG["VIEW_MORE_REQ"] = "Prikaži još želja";
$LANG["REQ_RESET"] = "Želja je uspješno resetovana";
$LANG["NOT_RESET"] = "Ne možete resetovati želju koju niste vi ispunili";
$LANG["REQ_DELETED"] = "Želja je uspješno izbrisana";
$LANG["MUST_REG"] = "Da biste poslali želju, morate biti registrovani duže od";
$LANG["MUST_UPL"] = "i imati najmanje";
$LANG["YOU_REACHED_MAX_NUM_OF_REQ"] = "Dostigli ste najveći dozvoljeni broj neispunjenih želja";
$LANG["SELECT_TO_DELETE"] = "Morate izabrati najmanje jednu želju za brisanje";
$LANG["NO_PER_DEL_REQ"] = "Nemate dozvolu da izbrišete želju br.";
$LANG["MUST_DESCR"] = "Morate unijeti opis";
$LANG["MUST_CATEG"] = "Morate izabrati kategoriju";
$LANG["MUST_TITLE"] = "Morate unijeti naslov";
$LANG["ALL_CATEGORIES"] = "Sve kategorije";
$LANG["NEED_TITLE"] = "Morate unijeti naslov svoje želje";
$LANG["NEED_DESCR"] = "Morate unijeti opis svoje želje";
$LANG["NEED_CATEG"] = "Morate izabrati kategoriju svoje želje";
$LANG["VOTES_FOR_REQ"] = "Glasovi za želju";
$LANG["VIEW_THIS_REQ"] = "Prikaži ovu želju";
$LANG["WRONG_ID"] = "Pogrešan ID";
$LANG["NO_REQ_WITH_ID"] = "Nema želje s ID-om:";
$LANG["DONT_LEAVE_BLANK"] = "Ne ostavljajte nijedno polje prazno";
$LANG["UNKNOWN_ACTION"] = "Nepoznata radnja";
$LANG["LAST_COMM_IN_REV_ORDER"] = "Posljednji komentari obrnutim redoslijedom";
$LANG["REQUEST_FILLED_WITH"] = "Želja je ispunjena sa";
$LANG["SEEDBOX"] = "Seedbox korisnik";
$LANG["SEEDBOX_USER"] = "Seedbox korisnik";
$LANG["SEED_BOX_USER"] = "Koristim seedbox";
$LANG["DATE_OF_BIRTH"] = "Datum rođenja";
$LANG["NO_GENDER"] = "VAŠ SPOL";
$LANG["W_M_T_N_U"] = "PORUKA DOBRODOŠLICE NOVIM KORISNICIMA";
$LANG["YOUR_RECORDINGS_OF_HIT_AND_RUN"] = "VAŠI HIT AND RUN ZAPISI";

/// Hit&Run
$LANG["H&R"] ="Hit & Run";
$LANG["LIST_HNR"] ="Lista Hit & Run";
$LANG["CLEANUP_WARNING_FOR_ACCUMULATING"] ="Upozoreni ste jer ste nakupili";
$LANG["CLEANUP_WARNING_FOR_H&R"] ="Upozorenje za H&R";
$LANG["CLEANUP_YOU_HAVE_BEEN_WARNEWD_ACCUMULATED"] ="Upozoreni ste jer ste nakupili";
$LANG["CLEANUP_REMOVAL_OF_H&R_WARNING"] ="Vaše upozorenje za H&R je uklonjeno";
$LANG["CLEANUP_YOU_NOW_HAVE_LESS_THAN"] =" Sada imate manje od";
$LANG["CLEANUP_YOUR_WARNING_FOR_H&R_HAS_REMOVED"] ="Vaše upozorenje za H&R je uklonjeno.";
$LANG["CLEANUP_BANNED_FOR"] ="Zabranjen jer je isteklo vrijeme upozorenja za H&R.";
$LANG["CLEANUP_HAS_BEEN_BANNED_REASON"] ="Zabranjen jer je isteklo vrijeme upozorenja za H&R.";
$LANG["CLEANUP_YOUR_ACCOUNT"] ="Vaš nalog na";
$LANG["CLEANUP_HAS_BEEN_DISABLED"] ="je onemogućen";
$LANG["CLEANUP_YOU_WERE_BANNED_FOLLOWING"] ="Zabranjeni ste iz sljedećeg razloga";
$LANG["CLEANUP_YOU_CAN_CONTACT_BY_LINK"] ="Možete nas kontaktirati putem ovog linka:";
$LANG["CLEANUP_BANNED_FOR_EXPIRED_H&R_WARNING_TIMEOUT"] ="Zabranjen jer je isteklo vrijeme upozorenja za H&R";
$LANG["THERE_ARE_NO_RECORDINGS"] ="Nema Hit and Run zapisa!";

/// Inactive Users
$LANG["NUMBER0FDAYS"] = "Broj dana";
$LANG["JOINDATE"] = "Datum pridruživanja";
$LANG["SENDMAIL"] = "Pošalji e-mail";
$LANG["DELETEUSERS"] = "Izbriši korisnike";
$LANG["DISABLED_ACCOUNTS"] = "Onemogući naloge";
$LANG["LASTMAILSENTBY"] = "Posljednji e-mail poslao";
$LANG["WASSENT"] = "je poslan!";
$LANG["NOACOUNTINATIVE"] = "Nema naloga neaktivnih duže od";
$LANG["ON"] = "na";
$LANG["USERSINACTIVE"] = "Neaktivni korisnici";
$LANG["DAYS"] = "Dana";
$LANG["NO_SIMILAR_TORRENT_FOUND"] = "NIJE PRONAĐEN SLIČAN TORRENT";
$LANG["NOTHING_COUNTS"] = "Ništa se ne računa";
$LANG["EXTERNI_TORRENT"] = "Eksterni torrent";
$LANG["NO_COLECT"] = "Nemamo podataka za ovog korisnika.";

//==| Upload audio page
$LANG["AUDIO_FILE_UPLOADED_OK"] = "Audio fajl je uspješno postavljen";
$LANG["NO_AUDIO_FILE_FOUND_WITH_THE_NAME"] = "Nije pronađen nijedan audio fajl s nazivom";
$LANG["NO_AUDIO_FILE_FOUND"] = "Nije pronađen nijedan audio fajl";
$LANG["AUDIO_FILE"] = "audio fajl";
$LANG["OF_AUDIO_FILE"] = "audio fajlova";
$LANG["UPLOADED_SO_FAR"] = "Do sada je postavljeno";
$LANG["DISCS"] = "Diskovi";
$LANG["FRAMES"] = "Frejmovi";
$LANG["DOWNLOADS"] = "Preuzimanja";
$LANG["SORRY_NO_AUDIO_FILES"] = "Žao nam je, još nije postavljen nijedan audio fajl";
$LANG["UPLOAD_AUDIO_FILES"] = "Postavi audio fajl";
$LANG["TOTAL_SIZE_AUDIO_FILE"] = "Ukupna veličina audio fajlova";
$LANG["OPTIONAL_TAKEN_FROM_FILENAME"] = "Opcionalno (ako se ne navede, uzima se iz naziva fajla)";
$LANG["ALLOWED_FORMATS"] = "Dozvoljeni formati";
$LANG["CHOOSE"] = "Izaberite";
$LANG["OR_WRITE"] = "ili upišite";
$LANG["OPTIONAL_DEFAULT_CDS"] = "Opcionalno (zadana vrijednost: 1 CD)";
$LANG["OPTIONAL_DEFAULT_FRAME"] = "Opcionalno (zadana vrijednost: 23.976)";
$LANG["NOTHING_RECEIVED"] = "Ništa nije primljeno";
$LANG["FIRST_SELECT_AUDIO_FILE"] = "Prvo morate izabrati audio fajl, a zatim ga postaviti";
$LANG["BACK_TO_AUDIO_FILES"] = "Nazad na audio fajlove";
$LANG["AUDIO_FILE_TO_BIG"] = "Audio fajl je prevelik! Najveća dozvoljena veličina: 1 MB";
$LANG["ALLOWED_FORMATS_ARE_ONLY"] = "Dozvoljeni formati su samo: .rar .zip .7z .ace .arc (arhivirani fajlovi)";
$LANG["A_FILE_WITH_THE_NAME"] = "Fajl s nazivom";
$LANG["ALREADY_EXISTS"] = "već postoji";
$LANG["WRONG_CDS_NUMBER"] = "Pogrešan broj CD-ova, pokušajte ponovo";
$LANG["A_FILE_WITH_THE_TITLE"] = "Fajl s naslovom";
$LANG["THE_URL"] = "URL";
$LANG["SEEM_NOT_VALID"] = "ne izgleda ispravno";
$LANG["FAILED_TO_MOVE"] = "Premještanje postavljenog fajla nije uspjelo. Obratite se vlasniku zbog ove greške";
$LANG["DELETE_AUDIO_FILE"] = "Izbriši audio fajl";
$LANG["SURE_YOU_WANT_TO_DELETE"] = "Da li ste sigurni da želite izbrisati ovaj fajl";
$LANG["UNABLE_TO_UNLINK"] = "Nije moguće izbrisati fajl";
$LANG["SHOULD_CONTACT_AN_ADMIN"] = "Obratite se vlasniku zbog ove greške";
$LANG["WELCOME_TO_OUR_NEWEST_USER"] = "Dobrodošlica najnovijem članu naše zajednice";
$LANG["USER_ID"] = "ID KORISNIKA";
$LANG["SEEDBOX_IP"] = "SEEDBOX IP";
$LANG["AJ_MO_BOX"] = "DODAJ SEEDBOX IP";
$LANG["SEEDBOXIP_CHANGED_OK"] = "SEEDBOX IP USPJEŠNO DODAN";
$LANG["UNABLE_TO_ADD_SEEDBOX"] = "GREŠKA PRI DODAVANJU SEEDBOX IP-a";
$LANG["IMAGE_TO_TEXT"] = "Od slike do teksta";

// --- Donacije: nova polja u formularu ---
$LANG["YOUR_NICKNAME"]      = "Vaš nadimak";
$LANG["YOUR_EMAIL"] = "Vaš e-mail";
$LANG["DONATED_AMOUNT"]     = "Donirani iznos";
$LANG["CHOOSE_AMOUNT"]      = "Izaberite iznos";

// --- Donacije: greške pri validaciji ---
$LANG["NOT_WRITE_NICKNAME"] = "Niste unijeli nadimak";
$LANG["NOT_VALID_EMAIL"]    = "Niste unijeli ispravnu e-mail adresu";
$LANG["NOT_CHOOSE_AMOUNT"]  = "Niste izabrali iznos donacije";

// Opste fraze
$LANG["NEW_TORRENT"] = "Novi torrent";
$LANG["IS_UPLOADED_BY"] = "je upravo postavio";
$LANG["GO_BACK"] = "Nazad";
$LANG["COPY_URL"] = "Kopiraj URL";
$LANG["RECOMMENDED_BADGE"] = "PREPORUČENO";
$LANG["REQUIRED_FIELDS"] = "Obavezna polja";
$LANG["MORE_OPTIONS"] = "Više opcija";
$LANG["HIDE_OPTIONS"] = "Sakrij opcije";
$LANG["CLEAR"] = "Očisti";
$LANG["SMILIES"] = "Smajlići";
$LANG["BBCODE_SMILIES_ALLOWED"] = "BBCode i smajlići su dozvoljeni";

// BBCode toolbar
$LANG["BB_BOLD"] = "Podebljano";
$LANG["BB_ITALIC"] = "Kurziv";
$LANG["BB_UNDERLINE"] = "Podvučeno";
$LANG["BB_CENTER"] = "Centrirano";
$LANG["BB_URL"] = "Link";
$LANG["BB_IMAGE"] = "Slika";
$LANG["BB_YOUTUBE"] = "YouTube video";
$LANG["BB_QUOTE"] = "Citat";
$LANG["BB_COLOR"] = "Boja";
$LANG["BB_FONT"] = "Font";
$LANG["BB_SIZE"] = "Veličina";

// Upload
$LANG["UPLOAD_TRACKER_URL"] = "TRACKER ZA UPLOAD";
$LANG["UPLOAD_BANNED_NOW"] = "Trenutno nemate dozvolu za postavljanje torrenta.";
$LANG["UPLOAD_ERR_INI_SIZE"] = "Fajl je veći nego što server dozvoljava.";
$LANG["UPLOAD_ERR_FORM_SIZE"] = "Fajl je veći nego što forma dozvoljava.";
$LANG["UPLOAD_ERR_PARTIAL"] = "Fajl je samo djelimično uploadovan.";
$LANG["UPLOAD_ERR_NO_FILE"] = "Nijedan fajl nije uploadovan.";
$LANG["UPLOAD_ERR_NO_TMP_DIR"] = "Na serveru nedostaje privremeni folder.";
$LANG["UPLOAD_ERR_CANT_WRITE"] = "Fajl nije moguće zapisati na disk.";
$LANG["UPLOAD_ERR_EXTENSION"] = "PHP ekstenzija je zaustavila upload.";
$LANG["UPLOAD_INVALID_IMDB"] = "Neispravan IMDb / TMDB link. Primjer: https://www.imdb.com/title/tt1234567/";
$LANG["UPLOAD_INVALID_YOUTUBE"] = "Neispravan YouTube link (dozvoljeni su samo http:// ili https:// linkovi).";
$LANG["UPLOAD_INVALID_DDL"] = "Neispravan direktni download link (dozvoljeni su samo http:// ili https:// linkovi).";
$LANG["UPLOAD_NOT_VALID_TORRENT"] = "Ovo nije ispravan .torrent fajl.";
$LANG["UPLOAD_TORRENT_EXISTS"] = "Ovaj torrent već postoji (%s)";
$LANG["IMDB_TMDB_HINT"] = "IMDb ili TMDB link. Ako ostavite prazno, sajt pokušava pronaći film po nazivu.";
$LANG["SELECT_REQUEST"] = "Izaberite zahtjev koji se ispunjava";
$LANG["REQUESTED_TORRENT"] = "Traženi torrent?";
$LANG["DESCR_WRITE"] = "Napišite opis filma / serije...";
$LANG["DESCR_PLACEHOLDER"] = "Opis filma / serije, radnja, glumci, kvalitet...";

// Requests
$LANG["REQ_FILLED_LOG"] = "Zahtjev (%s) je ispunio %s";
$LANG["REQ_FILLED_SUBJECT"] = "Vaš zahtjev je ispunjen";


// Pravilo mnozine (1 minuta / 2-4 minute / 5+ minuta)
$LANG["PLURAL_RULE"] = "slavic";

// Vrijeme
$LANG["TIME_JUST_NOW"] = "upravo sada";
$LANG["TIME_AGO"] = "prije %s";
$LANG["TIME_MINUTE_1"] = "minutu";
$LANG["TIME_MINUTE_2"] = "minute";
$LANG["TIME_MINUTE_5"] = "minuta";
$LANG["TIME_HOUR_1"] = "sat";
$LANG["TIME_HOUR_2"] = "sata";
$LANG["TIME_HOUR_5"] = "sati";
$LANG["TIME_DAY_1"] = "dan";
$LANG["TIME_DAY_2"] = "dana";
$LANG["TIME_DAY_5"] = "dana";
$LANG["TIME_WEEK_1"] = "sedmicu";
$LANG["TIME_WEEK_2"] = "sedmice";
$LANG["TIME_WEEK_5"] = "sedmica";
$LANG["TIME_MONTH_1"] = "mjesec";
$LANG["TIME_MONTH_2"] = "mjeseca";
$LANG["TIME_MONTH_5"] = "mjeseci";
$LANG["TIME_YEAR_1"] = "godinu";
$LANG["TIME_YEAR_2"] = "godine";
$LANG["TIME_YEAR_5"] = "godina";

// Mjeseci i datum
$LANG["MONTH_1"] = "Januar";
$LANG["MONTH_2"] = "Februar";
$LANG["MONTH_3"] = "Mart";
$LANG["MONTH_4"] = "April";
$LANG["MONTH_5"] = "Maj";
$LANG["MONTH_6"] = "Juni";
$LANG["MONTH_7"] = "Juli";
$LANG["MONTH_8"] = "August";
$LANG["MONTH_9"] = "Septembar";
$LANG["MONTH_10"] = "Oktobar";
$LANG["MONTH_11"] = "Novembar";
$LANG["MONTH_12"] = "Decembar";
$LANG["DATE_DAY"] = "Dan";
$LANG["DATE_MONTH"] = "Mjesec";
$LANG["DATE_YEAR"] = "Godina";
$LANG["DAYS_LC"] = "dana";
$LANG["MEMBERS_LC"] = "članova";

// Paginacija
$LANG["PAGE_PREV"] = "Prethodna";
$LANG["PAGE_NEXT"] = "Sljedeća";
$LANG["PAGE_SHORT"] = "Str.";
$LANG["PAGE_GO"] = "Idi";
$LANG["PAGE_X_OF_Y"] = "Strana %d od %d";

// Opste (korisnik / profil)
$LANG["DELETED_USER"] = "Obrisan korisnik";
$LANG["DELETED_ACCOUNT"] = "Obrisan nalog";
$LANG["COUNTRY_UNKNOWN"] = "Nepoznato";
$LANG["USER_ONLINE"] = "Na mreži";
$LANG["USER_OFFLINE"] = "Van mreže";
$LANG["USER_DONOR"] = "Donator";
$LANG["MEMBER_SINCE"] = "Član od";
$LANG["USER_UP_SHORT"] = "Up";
$LANG["USER_DOWN_SHORT"] = "Down";
$LANG["USER_RATIO"] = "Ratio korisnika";
$LANG["USER_LOCATION"] = "Lokacija";
$LANG["USER_PROFILE"] = "Profil";
$LANG["USER_PM"] = "PP";
$LANG["BACK_TO_TOP"] = "Na vrh";
$LANG["CTRL_ENTER_SEND"] = "Ctrl + Enter = pošalji";

// Objave u shoutboxu
$LANG["NEW_FORUM_TOPIC"] = "Nova tema na forumu";
$LANG["NEW_FORUM_POST"] = "Novi odgovor na forumu";
$LANG["FORUM_POSTED_BY"] = "postavio";
$LANG["NEW_MEMBER_SHOUT"] = "Novi član zajednice: %s nam se pridružio.";

// Forum
$LANG["FORUM_BANNED_TITLE"] = "Zabrana foruma";
$LANG["FORUM_ERR_NO_ID"] = "Neispravan ID foruma ili teme.";
$LANG["FORUM_ERR_FORUM_NOT_FOUND"] = "Forum nije pronađen.";
$LANG["FORUM_ERR_POST_NOT_FOUND"] = "Post nije pronađen.";
$LANG["FORUM_ERR_NOT_PERMITTED"] = "Nemate dozvolu za ovu radnju.";
$LANG["FORUM_ERR_NEW_TITLE"] = "Morate upisati novi naziv!";
$LANG["FORUM_NO_ACCESS"] = "Nemate pristup forumu u kojem je ova tema.";
$LANG["FORUM_POST_TOO_LONG"] = "Vaša poruka je predugačka.";
$LANG["FORUM_FLOOD_LIMIT"] = "Dozvoljeno je najviše %d postova u %d minuta.";
$LANG["FORUM_WRITE_MESSAGE"] = "Napišite poruku...";
$LANG["FORUM_WRITE_FIRST_POST"] = "Napišite prvu poruku teme...";
$LANG["FORUM_WRITE_REPLY"] = "Napišite odgovor...";
$LANG["FORUM_TOPIC_TITLE"] = "Naziv teme";
$LANG["FORUM_MESSAGE"] = "Poruka";
$LANG["FORUM_LATEST_TOPICS"] = "Najnovije teme";
$LANG["FORUM_VIEW_TOPIC"] = "Tema";
$LANG["FORUM_PINNED"] = "Pinovano";
$LANG["FORUM_PINNED_TOPICS"] = "Pinovane teme";
$LANG["FORUM_REPLY"] = "Odgovori";
$LANG["FORUM_QUOTE"] = "Citiraj";
$LANG["FORUM_REPORT"] = "Prijavi";
$LANG["FORUM_REMOVE"] = "Ukloni";
$LANG["FORUM_POST_LINK"] = "Link na post";
$LANG["FORUM_LAST_EDITED_BY"] = "Zadnji put ispravljeno od";
$LANG["FORUM_RENAME_TOPIC"] = "Preimenuj temu";
$LANG["FORUM_MOVE_TO"] = "Premjesti u";
$LANG["FORUM_APPLY"] = "Primijeni";
$LANG["FORUM_LOCK"] = "Zaključaj";
$LANG["FORUM_UNLOCK"] = "Otključaj";
$LANG["FORUM_UNPIN"] = "Ukloni pin";
$LANG["FORUM_DELETE_TOPIC"] = "Obriši temu";
$LANG["FORUM_MOVED"] = "Premješteno";
$LANG["FORUM_NO_TOPICS"] = "Nema tema.";
$LANG["FORUM_LEGEND_NEW"] = "Novi postovi";
$LANG["FORUM_LEGEND_NO_NEW"] = "Nema novih postova";
$LANG["FORUM_LEGEND_LOCKED"] = "Zaključana tema";
$LANG["FORUM_LEGEND_STICKY"] = "Pinovana tema";
$LANG["FORUM_UNREAD_TOPICS"] = "Teme sa nepročitanim postovima";
$LANG["FORUM_MORE_RESULTS"] = "Pronađeno je više od %d rezultata, prikazano je prvih %d.";
$LANG["FORUM_SEARCH"] = "Pretraga foruma";
$LANG["FORUM_SEARCH_PH"] = "Pretraži forum...";
$LANG["FORUM_RESULTS_FOR"] = "Rezultati za";
$LANG["FORUM_POST_NUM"] = "Post #%d";
$LANG["FORUM_UNKNOWN_ACTION"] = "Nepoznata radnja '%s'.";
$LANG["FORUM_HOME"] = "Početna foruma";
$LANG["FORUM_NO_CATEGORIES"] = "Nema kategorija foruma.";
$LANG["FORUM_STATS"] = "Statistika foruma";
$LANG["FORUM_NOTICE"] = "Obavještenje";
$LANG["FORUM_OFFLINE"] = "Nažalost, forum trenutno nije dostupan.";

// Registracija
$LANG["SIGNUP_TITLE"] = "Registracija";
$LANG["SIGNUP_SUBTITLE"] = "Napravite besplatan nalog - sva polja su obavezna.";
$LANG["SIGNUP_USERNAME_PH"] = "Unesite željeno ime (slova i brojevi)";
$LANG["SIGNUP_PASS_MIN_PH"] = "Najmanje %d znakova";
$LANG["SIGNUP_PASS_AGAIN"] = "Ponovite lozinku";
$LANG["SIGNUP_EMAIL_PH"] = "Unesite svoj email (mail na koji stiže potvrda)";
$LANG["SIGNUP_COUNTRY"] = "Zemlja";
$LANG["SIGNUP_GENDER"] = "Spol";
$LANG["SIGNUP_BIRTHDAY"] = "Datum rođenja";
$LANG["SIGNUP_CLIENT"] = "Torrent klijent";
$LANG["SIGNUP_CHOOSE_COUNTRY"] = "Izaberite zemlju";
$LANG["SIGNUP_CHOOSE_GENDER"] = "Izaberite spol";
$LANG["SIGNUP_CHOOSE_CLIENT"] = "Izaberite torrent klijent";
$LANG["SIGNUP_BTN"] = "Registruj me";
$LANG["SIGNUP_HAVE_ACCOUNT"] = "Već imate nalog?";
$LANG["SIGNUP_LOGIN_LINK"] = "Prijavite se";
$LANG["SIGNUP_BAD_BIRTHDAY"] = "Datum rođenja nije ispravan.";
$LANG["SIGNUP_NOT_ROBOT"] = "Potvrdite da niste robot!";
$LANG["SIGNUP_EMAIL_SUBJECT"] = "Vaš korisnički nalog na %s";
$LANG["SIGNUP_TS_CONFIG_MISSING"] = "Turnstile config nedostaje ili nije čitljiv.";
$LANG["SIGNUP_TS_KEYS_MISSING"] = "Turnstile ključevi nisu podešeni u config fajlu.";
$LANG["SHOW_PASSWORD"] = "Prikaži lozinku";
$LANG["AUTH_FORGOT_PASSWORD"] = "Zaboravljena šifra";


// ===== Admin panel (admincp.php, FAQ, Image hosting) - Bosanski / Hrvatski / Srpski =====


// ===== Admin panel (admincp.php, FAQ, Image hosting) - Bosanski / Hrvatski / Srpski =====

// ----- Timovi (teams-create.php, teams-view.php) -----


// ===== Admin panel (admincp.php, FAQ, Image hosting) - Bosanski / Hrvatski / Srpski =====
$LANG['ACP_NEVER_DONE']              = 'nikad pokrenut';
$LANG['ACP_CLICK_IF_NOT']            = 'Kliknite ovdje ako se ništa ne desi.';
$LANG['ACP_ERR_BAD_EMAIL']           = 'Neispravna e-mail adresa!';
$LANG['ACP_ERR_BAD_IP']              = 'Neispravna IP adresa.';
$LANG['ACP_ERR_CHOOSE_CAT']          = 'Izaberite ispravnu kategoriju u koju se premještaju torrenti.';
$LANG['ACP_ERR_CHOOSE_IMGCAT']       = 'Izaberite kategoriju.';
$LANG['ACP_ERR_CHOOSE_LANG']         = 'Izaberite ispravan jezik.';
$LANG['ACP_ERR_DEFAULT_THEME']       = 'Podrazumijevana tema se ne može obrisati!';
$LANG['ACP_ERR_DUPLICATE_BAN']       = 'Ova zabrana već postoji.';
$LANG['ACP_ERR_EMAIL_TAKEN']         = 'Nalog nije kreiran, ovaj e-mail se već koristi!';
$LANG['ACP_ERR_FORUM_FIELDS']        = 'Naziv foruma, opis i kategorija su obavezni.';
$LANG['ACP_ERR_GROUP_IN_USE']        = 'Ova grupa još ima <b>%s</b> članova. Prvo ih premjestite u drugu klasu.';
$LANG['ACP_ERR_GROUP_PROTECTED']     = 'Ova grupa se ne može obrisati!';
$LANG['ACP_ERR_INVITES_NUMBER']      = 'Upišite broj pozivnica koje dodajete ili oduzimate.';
$LANG['ACP_ERR_MISSING_DATA']        = 'Nedostaju podaci iz forme!';
$LANG['ACP_ERR_NAME_EMPTY']          = 'Naziv ne može biti prazan!';
$LANG['ACP_ERR_NEED_REASON']         = 'Morate upisati razlog / komentar moderatora.';
$LANG['ACP_ERR_NEWS_EMPTY']          = 'Tekst vijesti ne može biti prazan!';
$LANG['ACP_ERR_NO_CAT']              = 'Ne postoji kategorija sa ID %d.';
$LANG['ACP_ERR_NO_LANG']             = 'Ne postoji jezik sa ID %d.';
$LANG['ACP_ERR_NO_NEWS']             = 'Ne postoji vijest sa ID %d.';
$LANG['ACP_ERR_PARENTCAT_EMPTY']     = 'Glavna kategorija ne može biti prazna!';
$LANG['ACP_ERR_PASS_MISMATCH']       = 'Lozinke se ne podudaraju!';
$LANG['ACP_ERR_SELECT_CLASS']        = 'Označite bar jednu klasu!';
$LANG['ACP_ERR_SELECT_ONE_CLASS']    = 'Izaberite klasu.';
$LANG['ACP_ERR_SELECT_USER']         = 'Morate označiti bar jednog korisnika.';
$LANG['ACP_ERR_SUBCAT_EMPTY']        = 'Podkategorija ne može biti prazna!';
$LANG['ACP_ERR_SUBJECT_MESSAGE']     = 'Upišite naslov i poruku!';
$LANG['ACP_ERR_TITLE_EMPTY']         = 'Naslov ne može biti prazan!';
$LANG['ACP_ERR_USERNAME_TAKEN']      = 'Nalog nije kreiran, ovo korisničko ime je već zauzeto!';
$LANG['ACP_GO_BACK']                 = 'Nazad';
$LANG['ACP_INVALID_TOKEN']           = 'Forma je istekla ili nije ispravna. Vratite se, osvježite stranicu i pokušajte ponovo.';
$LANG['ACP_MSG_ACTION_DONE']         = 'Akcija je uspješno izvršena!';
$LANG['ACP_MSG_BANS_DELETED']        = 'Zabrane su obrisane.';
$LANG['ACP_MSG_BAN_ADDED']           = 'Zabrana je dodana.';
$LANG['ACP_MSG_BAN_REMOVED']         = 'Zabrana je uklonjena.';
$LANG['ACP_MSG_CAT_ADDED']           = 'Kategorija je uspješno dodana.';
$LANG['ACP_MSG_CAT_DELETED']         = 'Kategorija je obrisana.';
$LANG['ACP_MSG_CAT_EDITED']          = 'Kategorija je uspješno izmijenjena.';
$LANG['ACP_MSG_CENSOR_ADDED']        = 'Cenzura je dodana.';
$LANG['ACP_MSG_CENSOR_DELETED']      = 'Cenzura je obrisana.';
$LANG['ACP_MSG_CENSOR_UPDATED']      = 'Lista cenzure je ažurirana.';
$LANG['ACP_MSG_DELETED']             = 'Uspješno obrisano.';
$LANG['ACP_MSG_EMAILBAN_ADDED']      = 'Zabrana e-maila je dodana.';
$LANG['ACP_MSG_ENTRIES_CONFIRMED']   = 'Unosi su potvrđeni.';
$LANG['ACP_MSG_ENTRIES_DELETED']     = 'Unosi su obrisani.';
$LANG['ACP_MSG_FORUMCAT_ADDED']      = 'Nova kategorija foruma je dodana.';
$LANG['ACP_MSG_FORUMCAT_DELETED']    = 'Kategorija foruma je obrisana.';
$LANG['ACP_MSG_FORUM_ADDED']         = 'Novi forum je dodan.';
$LANG['ACP_MSG_FORUM_DELETED']       = 'Forum je obrisan.';
$LANG['ACP_MSG_GROUP_ADDED']         = 'Grupa je dodana.';
$LANG['ACP_MSG_GROUP_DELETED']       = 'Grupa je obrisana.';
$LANG['ACP_MSG_GROUP_UPDATED']       = 'Grupa je ažurirana.';
$LANG['ACP_MSG_INVALID_FORUM']       = 'Nepostojeći forum.';
$LANG['ACP_MSG_INVALID_FORUMCAT']    = 'Nepostojeća kategorija foruma.';
$LANG['ACP_MSG_INVITES_UPDATED']     = 'Pozivnice su ažurirane.';
$LANG['ACP_MSG_LANG_ADDED']          = 'Jezik je uspješno dodan.';
$LANG['ACP_MSG_LANG_DELETED']        = 'Jezik je obrisan.';
$LANG['ACP_MSG_LANG_EDITED']         = 'Jezik je uspješno izmijenjen.';
$LANG['ACP_MSG_MASSMAIL_SENT']       = 'Masovni e-mail je isporučen na %d adresa!';
$LANG['ACP_MSG_MASSPM_SENT']         = 'Masovna poruka je poslana.';
$LANG['ACP_MSG_NEWS_ADDED']          = 'Vijest je uspješno dodana.';
$LANG['ACP_MSG_NEWS_DELETED']        = 'Vijest je uspješno obrisana.';
$LANG['ACP_MSG_NEWS_EDITED']         = 'Vijest je uspješno izmijenjena.';
$LANG['ACP_MSG_NO_PERMISSION']       = 'Nemate dozvolu za pristup ovoj stranici.';
$LANG['ACP_MSG_POLL_DELETED']        = 'Anketa i njeni odgovori su obrisani.';
$LANG['ACP_MSG_POLL_SAVED']          = 'Anketa je sačuvana.';
$LANG['ACP_MSG_RULES_EDITED']        = 'Pravila su uspješno izmijenjena.';
$LANG['ACP_MSG_RULES_SECTION_ADDED'] = 'Nova sekcija pravila je dodana.';
$LANG['ACP_MSG_SEEDBONUS_SAVED']     = 'Seedbonus opcija je sačuvana.';
$LANG['ACP_MSG_SHOUTBOX_CLEARED']    = 'Shoutbox je očišćen.';
$LANG['ACP_MSG_THEME_ADDED']         = 'Tema \'%s\' je dodana.';
$LANG['ACP_MSG_THEME_CHANGED']       = 'Tema je promijenjena svim korisnicima.';
$LANG['ACP_MSG_UPDATED']             = 'Izmjene su sačuvane.';
$LANG['ACP_NOTICE']                  = 'Obavještenje';
$LANG['ACP_REDIRECTING']             = 'Preusmjeravam...';
$LANG['BACK_TO_MENU']                = 'Nazad na glavni meni';

// ----- Timovi (teams-create.php, teams-view.php) -----
$LANG['ACP_TEAM_NOT_FOUND']      = 'Tim nije pronađen.';
$LANG['ACP_TEAM_FIELDS_EMPTY']   = 'Naziv tima, vlasnik i opis su obavezni.';
$LANG['ACP_TEAM_OWNER_UNKNOWN']  = 'Korisnik \'%s\' ne postoji.';
$LANG['ACP_TEAM_ADDED']          = 'Tim je uspješno dodan!';
$LANG['ACP_TEAM_EDITED']         = 'Tim je uspješno izmijenjen.';
$LANG['ACP_TEAM_DELETED']        = 'Tim je obrisan.';
$LANG['ACP_TEAM_DELETE_Q']       = 'Obrisati tim <b>%s</b>? Svi članovi će biti uklonjeni iz njega.';
$LANG['ACP_TEAM_MEMBER_ADDED']   = 'Član je dodan u tim.';
$LANG['ACP_TEAM_MEMBER_REMOVED'] = 'Član je uklonjen iz tima.';
$LANG['ACP_TEAM_OWNER_STAYS']    = 'Vlasnik tima se ne može ukloniti. Prvo izaberite novog vlasnika.';
$LANG['ACP_TEAM_MEMBERS_OF']     = 'Članovi tima %s';
$LANG['ACP_TEAM_USERNAME']       = 'Korisničko ime';
$LANG['ACP_TEAM_ADD_MEMBER']     = 'Dodaj člana';
$LANG['ACP_TEAM_NO_MEMBERS']     = 'Ovaj tim još nema članova.';
$LANG['ACP_TEAM_REMOVE_Q']       = 'Ukloniti ovog člana iz tima?';
$LANG['ACP_TEAM_REMOVE']         = 'Ukloni';
$LANG['ACP_TEAM_BANNER']         = 'Adresa banera';
$LANG['ACP_TEAM_SAVE']           = 'Sačuvaj izmjene';
$LANG['ACP_TEAM_EDIT_TITLE']     = 'Izmjena tima: %s';
$LANG['ACP_TEAM_NEW']            = 'Novi tim';
$LANG['ACP_TEAM_PUBLIC']         = 'Javna stranica';
$LANG['ACP_TEAM_COUNT']          = 'Timova';
$LANG['ACP_TEAM_NONE']           = 'Još nema timova. Napravite prvi.';
$LANG['ACP_TEAM_NO_OWNER']       = 'Bez vlasnika';
$LANG['ACP_TEAM_MEMBERS']        = 'Članovi';
$LANG['ACP_TEAM_CONTACT']        = 'Želite osnovati novi tim? <a href=\'contactstaff.php\'><b>Javite se osoblju</b></a>.';
$LANG['ACP_TEAM_NONE_PUBLIC']    = 'Još nema dostupnih timova.';

// ----- Slika u tekst (image_reader.php) -----
$LANG['ACP_OCR_TITLE']      = 'Pretvori sliku u tekst';
$LANG['ACP_OCR_DENIED']     = 'Žao nam je, vaš status ne dozvoljava ovu funkciju.';
$LANG['ACP_OCR_LOADING']    = 'Učitavam OCR i jezičke podatke (prvi put može potrajati)...';
$LANG['ACP_OCR_PREPARE']    = 'Pripremam sliku...';
$LANG['ACP_OCR_RECOGNIZE']  = 'Prepoznajem tekst...';
$LANG['ACP_OCR_DONE']       = 'Gotovo';
$LANG['ACP_OCR_NOTEXT']     = 'Tekst nije pronađen. Probajte drugi jezik ili uključite crno-bijelo.';
$LANG['ACP_OCR_ERROR']      = 'Prepoznavanje nije uspjelo:';
$LANG['ACP_OCR_NOTIMAGE']   = 'Ova datoteka nije slika.';
$LANG['ACP_OCR_COPIED']     = 'Kopirano!';
$LANG['ACP_OCR_CONFIDENCE'] = 'Pouzdanost';
$LANG['ACP_OCR_SIZE']       = 'Veličina';
$LANG['ACP_OCR_UPLOAD_ERR'] = 'Slika se nije mogla poslati.';
$LANG['ACP_OCR_FAILED']     = 'Tesseract nije uspio obraditi sliku.';
$LANG['ACP_OCR_STEP1']      = '1. Izaberite sliku';
$LANG['ACP_OCR_DROP']       = 'Kliknite za izbor slike, prevucite je ovdje ili zalijepite sa Ctrl+V';
$LANG['ACP_OCR_ENHANCE']    = 'Poboljšaj sliku (preporučeno)';
$LANG['ACP_OCR_BINARY']     = 'Crno-bijelo (za mutne ili zrnaste slike)';
$LANG['ACP_OCR_SINGLE']     = 'Jedan blok teksta';
$LANG['ACP_OCR_START']      = 'Pročitaj tekst';
$LANG['ACP_OCR_PREVIEW']    = 'Pregled';
$LANG['ACP_OCR_ORIGINAL']   = 'Original';
$LANG['ACP_OCR_PROCESSED']  = 'Pripremljeno za čitanje';
$LANG['ACP_OCR_WAIT']       = 'Molimo sačekajte, veće slike mogu potrajati i do minut.';
$LANG['ACP_OCR_RESULT']     = 'Prepoznati tekst';
$LANG['ACP_OCR_COPY']       = 'Kopiraj';


//===| Hit & Run, seedbonus i download (cleanup.php, download.php)
$LANG['DL_HNR_BLOCKED']         = "Ne možete preuzimati jer imate <b>%s</b> Hit and Run-ova (dozvoljeno: %s).";
$LANG['DL_HNR_HOWTO']           = "Vratite ove torrente na seed dok svaki ne skupi ukupno <b>%s</b> seeda ili ratio <b>%s</b>. Hit and Run se tada automatski uklanja.";
$LANG['DL_HNR_BUY']             = "Možete ih ukloniti i seedbonus poenima:";
$LANG['DL_VIP_ONLY']            = "Morate biti VIP član da biste preuzeli ovaj torrent.";
$LANG['DL_BACK']                = "Nazad na torrent";

//===| Upozorenje zbog niskog ratia

//===| Istekle zabrane

//===| Automatska promocija / degradacija  (%s = nova klasa, granica, stara klasa)

//===| Ikonice upozorenja pored imena (tooltip)
$LANG['USER_WARNED']     = "Ovaj korisnik ima upozorenje";
$LANG['USER_HNR_COUNT']  = "Hit & Run: %s";
$LANG['USER_HNR_WARNED'] = "Hit & Run upozorenje - ne seeda";

# --- cleanup.php: poruke korisnicima (PM) ---

# --- cleanup.php: Hit & Run poruke (PM) ---

# --- cleanup.php: site log i modcomment (default jezik sajta) ---

# --- account.php: popunjenost profila ---



# --- cleanup.php: poruke korisnicima (PM) ---
$LANG["CLEANUP_RATIO_WARN_SUBJECT"] = "Upozorenje zbog niskog ratia";
$LANG["CLEANUP_RATIO_WARN_BODY"] = "Dobili ste upozorenje zbog niskog ratia. U narednih [b]%2\$s[/b] dana morate dostići ratio od najmanje [b]%1\$s[/b], inače će vaš nalog biti onemogućen.";
$LANG["CLEANUP_RATIO_UNWARN_SUBJECT"] = "Upozorenje zbog niskog ratia je uklonjeno";
$LANG["CLEANUP_RATIO_UNWARN_BODY"] = "Upozorenje zbog niskog ratia je uklonjeno. Preporučujemo da ratio uvijek držite na 1.00 ili više, kako ne biste ponovo dobili upozorenje.";
$LANG["CLEANUP_UNBAN_SUBJECT"] = "Zabrana je uklonjena";
$LANG["CLEANUP_UNBAN_SHOUT"] = "Zabrana za shoutbox je uklonjena.";
$LANG["CLEANUP_UNBAN_PM"] = "Zabrana za privatne poruke je uklonjena.";
$LANG["CLEANUP_UNBAN_FORUM"] = "Zabrana za forum je uklonjena.";
$LANG["CLEANUP_UNBAN_COMMENT"] = "Zabrana za komentare je uklonjena.";
$LANG["CLEANUP_PROMOTE_SUBJECT"] = "Unaprijeđeni ste u klasu %s";
$LANG["CLEANUP_PROMOTE_RATIO_BODY"] = "[b]Čestitamo[/b], automatski ste unaprijeđeni u klasu [b]%s[/b]. Ako vam ratio u bilo kojem trenutku padne ispod [b]%s[/b], bićete vraćeni u klasu [b]%s[/b].";
$LANG["CLEANUP_PROMOTE_SEED_BODY"] = "[b]Čestitamo[/b], automatski ste unaprijeđeni u klasu [b]%s[/b]. Ako vam vrijeme seedanja u bilo kojem trenutku padne ispod [b]%s[/b], bićete vraćeni u klasu [b]%s[/b].";
$LANG["CLEANUP_DEMOTE_SUBJECT"] = "Vraćeni ste u klasu %s";
$LANG["CLEANUP_DEMOTE_RATIO_BODY"] = "Automatski ste vraćeni u klasu [b]%s[/b] jer vam je ratio pao ispod [b]%s[/b].";
$LANG["CLEANUP_DEMOTE_SEED_BODY"] = "Automatski ste vraćeni u klasu [b]%s[/b] jer vam je vrijeme seedanja palo ispod [b]%s[/b].";

# --- cleanup.php: Hit & Run poruke (PM) ---
$LANG["HNR_PM_WARN_SUBJECT"] = "Upozorenje za Hit & Run - vratite torrente na seed";
$LANG["HNR_PM_WARN_BODY"] = "Torrente ispod ne seedate duže od [b]%s[/b]. Molimo vratite ih na seed; upozorenje se uklanja nakon [b]%s[/b] seedanja bez prekida.\n[list]%s\n[/list]\nSvaki skinuti torrent mora se seedati ukupno [b]%s[/b] u roku od [b]%s[/b] od pokretanja downloada ili dostići ratio [b]%s[/b] na tom torrentu. U suprotnom dobijate Hit & Run.";
$LANG["HNR_PM_CLEAR_SUBJECT"] = "Upozorenje za Hit & Run je uklonjeno";
$LANG["HNR_PM_CLEAR_BODY"] = "Seedate bez prekida najmanje [b]%s[/b], pa je upozorenje uklonjeno za:\n[list]%s\n[/list]\nNastavite seedati dok ne ispunite obavezu.";
$LANG["HNR_PM_MARK_SUBJECT"] = "Dobili ste Hit & Run";
$LANG["HNR_PM_MARK_BODY"] = "Prošlo je [b]%s[/b] od pokretanja downloada torrenata ispod, a seedani su manje od [b]%s[/b]:\n[list]%s\n[/list]\nSeedanje od sada se dodaje na već skupljeno vrijeme, a Hit & Run se uklanja automatski čim ispunite obavezu. Sa više od [b]%s[/b] Hit & Run-ova download je onemogućen.";
$LANG["HNR_PM_REMOVED_SUBJECT"] = "Hit & Run je uklonjen";
$LANG["HNR_PM_REMOVED_BODY"] = "Hvala! Ispunili ste obavezu seedanja, pa je Hit & Run uklonjen za:\n[list]%s\n[/list]";
$LANG["HNR_SEEDED"] = "seedano";
$LANG["HNR_DEADLINE"] = "rok";
$LANG["HNR_UNIT_DAYS"] = "dana";
$LANG["HNR_UNIT_HOURS"] = "h";
$LANG["HNR_SHORT_DAY"] = "d";
$LANG["HNR_SHORT_HOUR"] = "h";

# --- cleanup.php: site log i modcomment (default jezik sajta) ---
$LANG["CL_LOG_RATIO_WARN"] = "%s je automatski upozoren zbog niskog ratia.";
$LANG["CL_LOG_RATIO_UNWARN"] = "Automatsko upozorenje zbog niskog ratia je uklonjeno za %s, ratio je popravljen.";
$LANG["CL_LOG_WARN_EXPIRED"] = "Upozorenje za %s je isteklo i uklonjeno (istek: %s).";
$LANG["CL_MODCOMMENT_PROMOTED"] = "Sistem je unaprijedio u klasu %s";
$LANG["CL_MODCOMMENT_DEMOTED"] = "Sistem je vratio u klasu %s";
$LANG["CL_LOG_PROMOTED"] = "%s je automatski unaprijeđen u klasu %s.";
$LANG["CL_LOG_DEMOTED"] = "%s je automatski vraćen u klasu %s.";
$LANG["CL_LOG_DEL_EXTERNAL"] = "Eksterni torrent %s (ID %s) je automatski obrisan jer je istekao.";
$LANG["CL_LOG_DEL_LOCAL"] = "Lokalni torrent %s (ID %s) je automatski obrisan jer je mrtav više od %s dana.";
$LANG["CL_LOG_FREE_EXTERNAL"] = "Torrent %s je sada freeleech jer je eksterni.";
$LANG["CL_LOG_FREE_BIG"] = "Torrent %s je sada freeleech jer je veći od %s.";
$LANG["CL_LOG_FREE_TV_OFF"] = "Torrent %s više nije freeleech jer je serija manja od %s.";
$LANG["CL_MODCOMMENT_PARKED"] = "Nalog je automatski parkiran zbog neaktivnosti. Parkiranje se uklanja u postavkama profila.";
$LANG["CL_LOG_PARKED"] = "Neaktivni nalog %s je automatski parkiran.";
$LANG["CL_LOG_DEL_INACTIVE"] = "Nalog %s je automatski obrisan jer je neaktivan više od %s dana.";
$LANG["CL_LOG_HNR_SETUP"] = "Hit & Run: nova pravila su aktivna, postojeći H&R su preračunati.";
$LANG["CL_LOG_HNR_MARK"] = "Hit & Run: %s je dobio H&R na %s torrent(a).";

# --- account.php: popunjenost profila ---
$LANG["AVATAR"] = "Avatar";
$LANG['ACC_SEEDBOX_OWNER'] = 'Vlasnik seedboxa';
$LANG['ACC_NO_COUNTRY'] = 'Bez države!';
$LANG['ACC_UNKNOWN'] = 'Nepoznato!';
$LANG['ACC_I_HAVE_SEEDBOX'] = 'Imam seedbox';
$LANG['ACC_ADD_SEEDBOX_IP'] = 'Dodaj seedbox IP';
$LANG['ACC_SETUP_BOX_IP'] = 'Podesi seedbox IP';
$LANG['ACC_CURRENT_BOX_IP'] = 'Trenutni seedbox IP';
$LANG['ACC_BOX_IP_HINT'] = 'Samo IPv4 adresa: četiri broja od 0 do 255 odvojena tačkama, npr. 185.12.34.56';
$LANG['ACC_BOX_IP_INVALID'] = 'Ovo nije ispravna IP adresa. Unesi samo brojeve i tačke, npr. 185.12.34.56';
$LANG['ACC_BOX_IP_PRIVATE'] = 'Lokalne i privatne IP adrese (192.168.x.x, 10.x.x.x, 127.0.0.1 ...) nisu dozvoljene. Unesi javnu IP adresu svog seedboxa.';
$LANG['ACC_VIP_DONATOR'] = 'VIP / Donator';
$LANG['ACC_LIFETIME_VIP'] = 'Trajni VIP';
$LANG['ACC_UNTIL'] = 'do';
$LANG['ACC_DETAILS'] = 'detalji';
$LANG['ACC_SUPPORT_PATREON'] = 'Podrži sajt na Patreonu i postani VIP';
$LANG['ACC_PERSONAL_FREELEECH'] = 'Lični freeleech';
$LANG['ACC_TOTAL_DONATED'] = 'Ukupno donirano';
$LANG['ACC_TORRENTS_WORD'] = 'torrenta';
$LANG['ACC_TH_DL'] = 'DL';
$LANG['ACC_TH_HITS'] = 'Pregledi';
$LANG['ACC_TH_COMM'] = 'Kom.';
$LANG['ACC_TH_DONE'] = 'Završeno';
$LANG['ACC_TH_SEED'] = 'S';
$LANG['ACC_TH_LEECH'] = 'L';
$LANG['ACC_PARKED'] = 'Parkiran nalog';
$LANG['ACC_PARKED_INFO'] = 'Nalog možeš parkirati da ne bude obrisan zbog neaktivnosti dok si odsutan, npr. na godišnjem odmoru. Dok je nalog parkiran, ima ograničenja: npr. ne možeš koristiti tracker niti otvarati neke stranice.';
$LANG['ACC_AVATAR_URL'] = 'URL avatara';
$LANG['ACC_SETTINGS_UPDATED'] = 'Postavke su sačuvane.';
$LANG['ACC_ENTER_SOMETHING'] = 'Moraš nešto unijeti!';
$LANG['NEW_SEEDBOXIP'] = 'Vaš seedbox IP';


$LANG['REFERER_BY_DOMAIN']     = 'Po domenu';
$LANG['REFERER_ALL_LINKS']     = 'Svi linkovi';
$LANG['REFERER_SORT_HITS']     = 'Najviše posjeta';
$LANG['REFERER_SORT_LAST']     = 'Najnovije';
$LANG['REFERER_DOMAIN']        = 'Domen';
$LANG['REFERER_DOMAINS']       = 'Domeni';
$LANG['REFERER_LINKS']         = 'Linkovi';
$LANG['REFERER_HITS']          = 'Posjete';
$LANG['REFERER_TOTAL_HITS']    = 'Ukupno posjeta';
$LANG['REFERER_LAST_SEEN']     = 'Zadnja posjeta';
$LANG['REFERER_LANDING']       = 'Ulazna stranica';
$LANG['REFERER_PERIOD_ALL']    = 'Sve vrijeme';
$LANG['REFERER_SEARCH']        = 'Traži';
$LANG['REFERER_DELETE']        = 'Obriši';
$LANG['REFERER_DELETED']       = 'Urađeno.';
$LANG['REFERER_PRUNE']         = 'Obriši starije od';
$LANG['REFERER_CLEAR_ALL']     = 'Obriši sve';
$LANG['REFERER_CONFIRM']       = 'Jeste li sigurni?';
$LANG['REFERER_CONFIRM_CLEAR'] = 'Obrisati SVE zapise referera? Ovo se ne može vratiti.';


$LANG['DUPIP_DELETED'] = 'Obrisan';
$LANG['DUPIP_ACCOUNTS'] = 'Nalozi';
$LANG['DUPIP_TYPE'] = 'Vrsta';
$LANG['DUPIP_LAST_SEEN'] = 'Zadnja aktivnost';
$LANG['DUPIP_SHARED_NET'] = 'Zajednička mreža';
$LANG['DUPIP_PRIVATE'] = 'Privatna';
$LANG['DUPIP_EV_DEVICE'] = 'Isti uređaj / browser';
$LANG['DUPIP_EV_SAME_TORRENT'] = 'Isti torrent sa iste IP adrese (%d)';
$LANG['DUPIP_EV_SHARED_IPS'] = 'Dijele %d različite IP adrese';
$LANG['DUPIP_EV_OVERLAP'] = 'Aktivni na istoj IP adresi u isto vrijeme';
$LANG['DUPIP_EV_SWARM'] = 'Trenutno zajedno u swarmu';
$LANG['DUPIP_EV_REASSIGNED'] = 'Nikad aktivni istovremeno (razmak %d dana) &ndash; vjerovatno je provajder dodijelio IP drugome';
$LANG['DUPIP_EV_IP_ONLY'] = 'Samo ista IP adresa';
$LANG['DUPIP_PAIRS_INFO'] = 'Parovi naloga bodovani po dokazima. IP adrese koje koristi više od %d naloga (CGNAT, VPN, javni WiFi) ovdje se ne prikazuju &ndash; pogledaj tab <b>Po IP adresi</b>. Izuzeti korisnici i parovi podešavaju se u <b>backend/config.php</b> (exclude_user_id).';
$LANG['DUPIP_FILTER_ALL'] = 'Svi';
$LANG['DUPIP_FILTER_POSSIBLE'] = 'Moguće (30+)';
$LANG['DUPIP_FILTER_LIKELY'] = 'Vrlo vjerovatno (60+)';
$LANG['DUPIP_SCORE'] = 'Bodovi';
$LANG['DUPIP_ACCOUNT_A'] = 'Nalog A';
$LANG['DUPIP_ACCOUNT_B'] = 'Nalog B';
$LANG['DUPIP_EVIDENCE'] = 'Dokazi';
$LANG['DUPIP_VERDICT_LIKELY'] = 'Vrlo vjerovatno ista osoba';
$LANG['DUPIP_VERDICT_POSSIBLE'] = 'Moguće';
$LANG['DUPIP_VERDICT_DIFFERENT'] = 'Vjerovatno različite osobe';
$LANG['DUPIP_TAB_PAIRS'] = 'Parovi naloga';
$LANG['DUPIP_TAB_IPS'] = 'Po IP adresi';
$LANG['DUPIP_NO_LOG'] = 'Tabela <b>user_iplog</b> ne postoji &ndash; koristi se samo zadnja IP adresa iz users (slab rezultat).';
$LANG['DUPIP_EXCLUDED'] = 'Izuzeto: <b>%d</b> korisnik(a), <b>%d</b> par(ova) (backend/config.php &rarr; exclude_user_id).';


$LANG["VIP_ONLY_TITLE"]  = "Samo za VIP članove";
$LANG["VIP_ONLY_TEXT"]   = "Ovaj torrent je označen kao <b style='color:gold;'>VIP</b>. Vaš nalog ga trenutno ne može preuzeti.<br />Preuzimanje je dostupno samo VIP korisnicima.";
$LANG["VIP_ONLY_BECOME"] = "Postani VIP";
$LANG["VIP_ONLY_TARGET"] = "detalje torrenta";


$LANG['CHATEDIT_DEL_TITLE']     = 'Brisanje poruke';
$LANG['CHATEDIT_DEL_CONFIRM']   = 'Jeste li sigurni da želite obrisati poruku?';
$LANG['CHATEDIT_DEL_DONE']      = 'Poruka je obrisana!';
$LANG['CHATEDIT_EDIT_TITLE']    = 'Uređivanje poruke';
$LANG['CHATEDIT_EDIT_DONE']     = 'Poruka je sačuvana!';
$LANG['CHATEDIT_YES']           = 'Da, obriši';
$LANG['CHATEDIT_NO']            = 'Ne';
$LANG['CHATEDIT_SAVE']          = 'Sačuvaj';
$LANG['CHATEDIT_CLOSE']         = 'Zatvori';
$LANG['CHATEDIT_NO_PERM_DEL']   = 'Nemate dozvolu za brisanje poruka.';
$LANG['CHATEDIT_NO_PERM_EDIT']  = 'Nemate dozvolu za uređivanje poruka.';
$LANG['CHATEDIT_INVALID_ID']    = 'Neispravan ID poruke.';
$LANG['CHATEDIT_NOT_FOUND']     = 'Poruka nije pronađena.';
$LANG['CHATEDIT_EMPTY']         = 'Poruka ne može biti prazna.';

//===| Zakazani torrenti (torrents-upload.php, torrents-scheduled.php, backend/scheduled.php, header)
$LANG['SCHED_MENU']             = 'Zakazani torrenti';
$LANG['SCHED_TITLE']            = 'Zakazani torrenti';
$LANG['SCHED_PUBLISH']          = 'Objava torrenta';
$LANG['SCHED_NOW']              = 'Odmah';
$LANG['SCHED_LATER']            = 'Zakaži za';
$LANG['SCHED_HINT']             = 'Datum i vrijeme su po tvojoj vremenskoj zoni (%s). Do tada se torrent ne vidi nigdje na sajtu, a objava u chat-boxu ide tek u trenutku objave.';
$LANG['SCHED_LIST_NOTE']        = 'Ove torrente vide samo staff članovi. Vremena su prikazana po tvojoj vremenskoj zoni (%s).';
$LANG['SCHED_STAFF_ONLY']       = 'Zakazivanje torrenata je dostupno samo staff članovima.';
$LANG['SCHED_NO_TABLE']         = 'Tabela torrents_scheduled ne postoji. Pokrenite SQL za zakazane torrente.';
$LANG['SCHED_BAD_DATE']         = 'Neispravan datum ili vrijeme objave.';
$LANG['SCHED_PAST_DATE']        = 'Vrijeme objave mora biti u budućnosti.';
$LANG['SCHED_TOO_FAR']          = 'Objava se može zakazati najviše 365 dana unaprijed.';
$LANG['SCHED_SAVED_OK']         = 'Torrent %s je zakazan za objavu: %s';
$LANG['SCHED_GOTO_LIST']        = 'Zakazani torrenti';
$LANG['SCHED_DUPE_SCHEDULED']   = 'Ovaj torrent je već zakazan za objavu (%s)';
$LANG['SCHED_EMPTY']            = 'Trenutno nema zakazanih torrenata.';
$LANG['SCHED_COL_WHEN']         = 'Objava';
$LANG['SCHED_COL_ACTIONS']      = 'Akcije';
$LANG['SCHED_ST_PENDING']       = 'Čeka objavu';
$LANG['SCHED_ST_PROCESSING']    = 'Objavljuje se';
$LANG['SCHED_ST_FAILED']        = 'Greška';
$LANG['SCHED_IN']               = 'za %s';
$LANG['SCHED_OVERDUE']          = 'objavljuje se uskoro';
$LANG['SCHED_UNIT_D']           = 'd';
$LANG['SCHED_UNIT_H']           = 'h';
$LANG['SCHED_UNIT_M']           = 'min';
$LANG['SCHED_EDIT']             = 'Uredi zakazani torrent';
$LANG['SCHED_BACK']             = 'Nazad na listu';
$LANG['SCHED_PUBLISH_NOW']      = 'Objavi odmah';
$LANG['SCHED_PUBLISH_CONFIRM']  = 'Objaviti ovaj torrent odmah?';
$LANG['SCHED_CANCEL']           = 'Otkaži';
$LANG['SCHED_DOWNLOAD']         = 'Preuzmi listić';
$LANG['SCHED_CANCEL_CONFIRM']   = 'Otkazati ovaj zakazani torrent? Torrent fajl će biti obrisan.';
$LANG['SCHED_RETRY']            = 'Vrati u red';
$LANG['SCHED_SAVED']            = 'Izmjene su sačuvane.';
$LANG['SCHED_CANCELLED']        = 'Zakazani torrent je otkazan i obrisan.';
$LANG['SCHED_RETRIED']          = 'Torrent je vraćen u red za objavu.';
$LANG['SCHED_PUBLISHED']        = 'Torrent je objavljen:';
$LANG['SCHED_PUBLISH_FAILED']   = 'Objava nije uspjela. Razlog je naveden u koloni Status.';
$LANG['SCHED_BUSY']             = 'Torrent se upravo objavljuje ili je već objavljen. Pokušaj ponovo za minut.';
$LANG['SCHED_NOT_FOUND']        = 'Zakazani torrent nije pronađen.';
$LANG['SCHED_BAD_TOKEN']        = 'Sigurnosni token nije ispravan. Osvježi stranicu i pokušaj ponovo.';
$LANG['SCHED_ERR_NAME']         = 'Naziv torrenta ne može biti prazan.';
$LANG['SCHED_ERR_SUBLANG']      = 'Izaberite jezik titla.';
$LANG['SCHED_ERR_DB']           = 'Greška pri upisu u bazu.';
$LANG['SCHED_ERR_FILE']         = 'Torrent fajl nije pronađen na serveru.';
$LANG['SCHED_ERR_STUCK']        = 'Objava je prekinuta više puta. Provjeri torrent i klikni Vrati u red ili Objavi odmah.';
$LANG['SCHED_SAVE_REQUEUE']     = 'Nakon što sačuvaš izmjene, torrent se ponovo vraća u red za objavu.';
$LANG['SCHED_EXTERNAL']         = 'Eksterni torrent';
$LANG['SCHED_HASH']             = 'Info hash';
$LANG['SCHED_CREATED']          = 'Zakazano: %s';
$LANG['SCHED_LAST_EDIT']        = 'Zadnja izmjena: %s (%s)';
$LANG['SCHED_GAP']              = 'Razmak između torrenata';
$LANG['SCHED_GAP_HINT']         = 'minuta (0 = svi u isto vrijeme, npr. 30 = svaki sljedeći torrent pola sata kasnije)';
$LANG['SCHED_DESCR_HINT']       = 'Najviše 999 znakova, BBCode je dozvoljen. Ako ostaviš prazno, opis, žanr i link se uzimaju sa TMDB/IMDb u trenutku objave.';


$LANG["MOTM_WINNER_TEXT"] = 'Pobjednik takmičenja član mjeseca i nagrade od %1$s poena za mjesec %2$s je %3$s';
$LANG["MOTM_NO_WINNER_YET"] = 'Još nema pobjednika takmičenja Član mjeseca.';
$LANG["MOTM_TOP5_FOR"] = 'Top 5 za %1$s';
$LANG["MOTM_DAY_LEFT"] = 'još %1$s dan';
$LANG["MOTM_DAYS_LEFT"] = 'još %1$s dana';
$LANG["MOTM_MY_POSITION"] = 'Vi: %1$s poena · %2$s. mjesto';
$LANG["MOTM_NO_POINTS_YET"] = 'Još nemate poena ovaj mjesec';
$LANG["MOTM_STAFF_EXCLUDED"] = 'Staff ne učestvuje u takmičenju';
$LANG["MOTM_HOW_TO"] = 'Kako skupiti poene';
$LANG["MOTM_MONTH_1"] = 'Januar';
$LANG["MOTM_MONTH_2"] = 'Februar';
$LANG["MOTM_MONTH_3"] = 'Mart';
$LANG["MOTM_MONTH_4"] = 'April';
$LANG["MOTM_MONTH_5"] = 'Maj';
$LANG["MOTM_MONTH_6"] = 'Juni';
$LANG["MOTM_MONTH_7"] = 'Juli';
$LANG["MOTM_MONTH_8"] = 'Avgust';
$LANG["MOTM_MONTH_9"] = 'Septembar';
$LANG["MOTM_MONTH_10"] = 'Oktobar';
$LANG["MOTM_MONTH_11"] = 'Novembar';
$LANG["MOTM_MONTH_12"] = 'Decembar';



$LANG["SLOTS_DOWNLOAD"]    = "Slotovi za download";
$LANG["SLOTS_UNLIMITED"]   = "Bez ograničenja";
$LANG["SLOTS_TOTAL"]       = "Ukupno";
$LANG["SLOTS_USED"]        = "Zauzeto";
$LANG["SLOTS_FREE"]        = "Slobodno";
$LANG["SLOTS_HNR_PENALTY"] = "H&R kazna, bez extra slotova do";
$LANG["SLOTS_LIMIT_ENDS"]  = "Ograničenje slotova do";
$LANG["SLOTS_BOX_FREE"]        = "Možete pokrenuti preuzimanje novih torrenta.";
$LANG["SLOTS_BOX_FULL"]        = "Svi vaši slotovi su zauzeti. Slot se oslobađa kada preuzeti torrent odseedate 72 sata (ne mora biti u komadu).";
$LANG["SLOTS_BOX_HELD_BY"]     = "Slotove drže";
$LANG["SLOTS_BOX_SEEDED"]      = "odseedano";
$LANG["SLOTS_BOX_LEFT"]        = "još";
$LANG["SLOTS_BOX_DOWNLOADING"] = "skida se / nije dovršen";
$LANG["SLOTS_DL_BUTTON"]   = "NEMA SLOBODNIH SLOTOVA";
$LANG["SLOTS_DL_MY_SLOTS"] = "Moji slotovi";
$LANG["SLOTS_DL_FULL"]     = "Nemate slobodnih slotova za preuzimanje (zauzeto %s od %s).";
$LANG["SLOTS_DL_RELEASE"]  = "Slot se oslobađa kada preuzeti torrent odradi %s sati seeda (ne mora u komadu).";
$LANG["SLOTS_DL_HNR"]      = "H&R kazna: bez dodatnih slotova do %s.";


$LANG["RATIO_DL_BUTTON"]   = "DOWNLOAD ONEMOGUĆEN";
$LANG["RATIO_DL_BLOCKED"]  = "Download vam je onemogućen jer je vaš ratio (%s) ispod %s.";
$LANG["RATIO_DL_HOWTO"]    = "Nastavite seedati svoje torrente: seed je dozvoljen, a download se ponovo otvara čim ratio pređe granicu.";
$LANG["RATIO_DL_DEADLINE"] = "Ako ratio ne dostigne %s do %s, vaš nalog će biti degradiran.";
$LANG["CLEANUP_RATIO_BLOCK_SUBJECT"]   = "Download onemogućen - nizak ratio";
$LANG["CLEANUP_RATIO_BLOCK_BODY"]      = "Vaš ratio (%s) je pao ispod %s, pa vam je download onemogućen.\n\nSeed je i dalje dozvoljen: nastavite seedati svoje torrente i download će se ponovo otvoriti čim ratio pređe %s.";
// cleanup.php adds this sentence only when the user has an active ratio warning (2 values: ratio, deadline)
$LANG["CLEANUP_RATIO_BLOCK_DEADLINE"]  = "Ako ratio ne dostigne %s do %s (UTC), vaš nalog će biti degradiran.";
$LANG["CLEANUP_RATIO_UNBLOCK_SUBJECT"] = "Download ponovo omogućen";
$LANG["CLEANUP_RATIO_UNBLOCK_BODY"]    = "Vaš ratio je ponovo iznad %s, pa možete ponovo preuzimati.";
// cleanup.php adds this sentence only when the user still has an active ratio warning (1 value: ratio)
$LANG["CLEANUP_RATIO_UNBLOCK_WARN"]    = "Upozorenje za ratio ostaje dok ratio ne dostigne %s.";
$LANG["CL_LOG_RATIO_BLOCK"]   = "%s: download onemogućen (ratio %s)";
$LANG["CL_LOG_RATIO_UNBLOCK"] = "%s: download ponovo omogućen";


$LANG["FORUM_SUB_ON"] = "Prati temu";
$LANG["FORUM_SUB_OFF"] = "Ne želim obavijesti za ovu temu";
$LANG["FORUM_SUB_OFF_TITLE"] = "Dobijajte privatnu poruku kad neko odgovori u ovoj temi";
$LANG["FORUM_SUB_ON_TITLE"] = "Pratite ovu temu - klikom prestajete dobijati obavijesti";
$LANG["FORUM_REPLY_PM_SUBJECT"] = "Novi odgovor u temi: %s";
$LANG["FORUM_REPLY_PM_BODY"] = "Korisnik [b]%s[/b] je odgovorio u temi koju pratite: [url=%s][b]%s[/b][/url].\n\nKliknite na naziv teme da pročitate odgovor. Dok ne pročitate ovu poruku, nove obavijesti za ovu temu vam se neće slati.\nAko ne želite više obavijesti, u temi kliknite \"Ne želim obavijesti za ovu temu\".";


$LANG['HNR_CLEAR_WARN'] = "Ukloni HnR";
$LANG['HNR_CLEAR_WARN_CONFIRM'] = "Ukloniti H&R upozorenje za ovaj torrent?";
$LANG['HNR_CLEAR_WARN_ALL'] = "Ukloni sva H&R upozorenja";
$LANG['HNR_CLEAR_WARN_ALL_CONFIRM'] = "Ukloniti SVA H&R upozorenja ovom korisniku?";

$LANG["TC_TITLE"]       = "TOP 5 ZEMALJA";
$LANG["TC_LAST_7_DAYS"] = "Zadnjih 7 dana";
$LANG["TC_VISITS"]      = "Posjete";
$LANG["TC_NO_DATA"]     = "Još nema podataka. Statistika se skuplja od danas.";

$LANG['LS_LOADING']     = "Tražim...";
$LANG['LS_NO_RESULTS']  = "Nema torrenta koji odgovaraju pretrazi.";
$LANG['LS_SHOW_ALL']    = "Prikaži sve rezultate";
$LANG['LS_ERROR']       = "Brza pretraga trenutno nije dostupna.";
$LANG['LS_SEEDERS']     = "Seederi";
$LANG['LS_LEECHERS']    = "Leecheri";
$LANG['LS_FREELEECH']   = "Freeleech";
$LANG['LS_SUGGESTIONS'] = "Prijedlozi pretrage";

$LANG['SLOTS_BANNER_TITLE'] = 'Iskoristili ste sve raspoložive slotove za preuzimanje (%s od %s)';
$LANG['SLOTS_BANNER_TEXT']  = 'Novi torrent možete preuzeti kada se oslobodi slot. Slot se oslobađa kada preuzeti torrent odseedate %s sata (ne mora biti u komadu) - ostavite torrente na seedu.';
$LANG['SLOTS_BANNER_LINK']  = 'Pogledajte koji torrenti drže slotove';
$LANG['SLOTS_BANNER_CLOSE'] = 'Sakrij';

$LANG['MESSAGE_SPY_PP']        = 'Pregled poruka korisnika';
$LANG['MESSAGE_SPY_PP_SEARCH'] = 'Korisničko ime ili tekst';

$LANG['NA_INFO']             = 'Info';
$LANG['NO_FORUM_POSTS_USER'] = 'Ovaj korisnik još nema nijednu poruku na forumu.';


// ----| RSS

$LANG['RSSX_GENERATOR']      = 'Generator RSS feeda';
$LANG['RSSX_QUALITY_SEARCH'] = 'Kvalitet i pretraga';
$LANG['RSSX_SEARCH_PH']      = 'Filtriraj po nazivu, tagu ili ključnoj riječi';
$LANG['RSSX_CATEGORIES']     = 'Kategorije';
$LANG['RSSX_CLICK_HEADER']   = '(klik na naslov bira cijelu grupu)';
$LANG['RSSX_SELECT_ALL']     = 'Izaberi sve';
$LANG['RSSX_CLEAR']          = 'Poništi';
$LANG['RSSX_NO_CATS']        = 'Nema kategorija.';
$LANG['RSSX_ALL_IF_EMPTY']   = 'Ako ništa ne izabereš, u feedu su sve kategorije.';
$LANG['RSSX_MORE_OPTIONS']   = 'Više opcija';
$LANG['RSSX_FEED_TITLE']     = 'Naziv feeda';
$LANG['RSSX_SORT']           = 'Sortiraj po';
$LANG['RSSX_SORT_ADDED']     = 'Najnovije';
$LANG['RSSX_SORT_SEEDERS']   = 'Najviše seedera';
$LANG['RSSX_SORT_COMPLETED'] = 'Najviše preuzimanja';
$LANG['RSSX_SORT_SIZE']      = 'Veličina';
$LANG['RSSX_SORT_NAME']      = 'Naziv';
$LANG['RSSX_ORDER']          = 'Smjer';
$LANG['RSSX_ORDER_DESC']     = 'Od većeg ka manjem';
$LANG['RSSX_ORDER_ASC']      = 'Od manjeg ka većem';
$LANG['RSSX_LIMIT']          = 'Broj stavki';
$LANG['RSSX_MIN_SEEDERS']    = 'Najmanje seedera';
$LANG['RSSX_UPLOADER_ID']    = 'Samo jedan uploader (ID korisnika)';
$LANG['RSSX_DESCRIPTION']    = 'Opis torrenta';
$LANG['RSSX_DESC_FULL']      = 'Cijeli';
$LANG['RSSX_DESC_SHORT']     = 'Kratak';
$LANG['RSSX_DESC_NONE']      = 'Bez opisa';
$LANG['RSSX_EXTRAS']         = 'Dodaci';
$LANG['RSSX_SHOW_POSTER']    = 'Prikaži poster';
$LANG['RSSX_INCLUDE_DEAD']   = 'Uključi i mrtve torrente';
$LANG['RSSX_FEED_TYPE']      = 'Tip feeda';
$LANG['RSSX_WEB_LINK']       = 'Stranica torrenta';
$LANG['RSSX_DL_LINK']        = 'Direktan download';
$LANG['RSSX_DL_INFO']        = 'Download link sadrži tvoj passkey, pa se ne moraš prijavljivati u RSS čitaču.';
$LANG['RSSX_DL_LOGIN']       = 'Download link je dostupan samo prijavljenim članovima.';
$LANG['RSSX_GENERATE']       = 'Napravi RSS feed';
$LANG['RSSX_YOUR_LINK']      = 'Tvoj RSS link';
$LANG['RSSX_COPY']           = 'Kopiraj';
$LANG['RSSX_COPIED']         = 'Kopirano';
$LANG['RSSX_OPEN']           = 'Otvori feed';
$LANG['RSSX_PASS_WARN']      = 'Link sadrži tvoj passkey. Nemoj ga dijeliti s drugima.';
$LANG['RSSX_INFO_TITLE']     = 'Brze informacije';
$LANG['RSSX_INFO_1']         = 'Feed je RSS 2.0 i prolazi provjeru na %s.';
$LANG['RSSX_INFO_2']         = 'Najviše %1$s stavki po feedu, a bez tvog izbora prikazuje se zadnjih %2$s.';
$LANG['RSSX_INFO_3']         = 'Radi sa Feedly, Inoreader, Thunderbird, FreshRSS, qBittorrent i drugim RSS čitačima.';


//========| Snatched 

$LANG['HNR_CLEAR_WARN'] = 'Ukloni upozorenje';
$LANG['HNR_CLEAR_WARN_CONFIRM'] = 'Ukloniti H&R upozorenje za ovaj torrent?';
$LANG['HNR_CLEAR_WARN_ALL'] = 'Ukloni sva H&R upozorenja';
$LANG['HNR_CLEAR_WARN_ALL_CONFIRM'] = 'Ukloniti SVA H&R upozorenja ovom korisniku?';
$LANG['SNT_SNATCH_LIST'] = 'Snatch lista';
$LANG['SNT_UPLOADED_BY'] = 'postavio';
$LANG['SNT_STATUS'] = 'Status';
$LANG['SNT_CLIENT'] = 'Klijent';
$LANG['SNT_CLIENT_IP'] = 'Klijent / IP';
$LANG['SNT_CLIENTS'] = 'Klijenti';
$LANG['SNT_ADDRESSES'] = 'Adrese';
$LANG['SNT_STAFF_ONLY'] = 'vidi samo staff';
$LANG['SNT_LAST_ACTION'] = 'Zadnja akcija';
$LANG['SNT_STARTED'] = 'Započeto';
$LANG['SNT_SEED_COL'] = 'Seed (%d dana ili %s:1)';
$LANG['SNT_FILTER'] = 'Filter';
$LANG['SNT_TAB_ALL'] = 'Sve';
$LANG['SNT_TAB_SEEDING'] = 'Seeda';
$LANG['SNT_TAB_LEECHING'] = 'Skida';
$LANG['SNT_TAB_TO_SEED'] = 'Za seedanje';
$LANG['SNT_TAB_INACTIVE'] = 'Neaktivno';
$LANG['SNT_TAB_HNR'] = 'H&R / upozorenja';
$LANG['SNT_ST_SEEDING'] = 'Seeda';
$LANG['SNT_ST_LEECHING'] = 'Skida %d%%';
$LANG['SNT_ST_INACTIVE'] = 'Neaktivan';
$LANG['SNT_ST_UPLOADER'] = 'Uploader';
$LANG['SNT_CARD_SEEDING'] = 'Seeda';
$LANG['SNT_CARD_LEECHING'] = 'Skida';
$LANG['SNT_CARD_UP_TOTAL'] = 'Upload (ukupno)';
$LANG['SNT_CARD_DL_COUNTED'] = 'Download (uračunato)';
$LANG['SNT_CARD_ON_N'] = 'na %d torrenta';
$LANG['SNT_CARD_TO_SEED'] = 'Za seedanje';
$LANG['SNT_CARD_TO_SEED_SUB'] = 'Još nije %d dana ili %s:1';
$LANG['SNT_CARD_HNR'] = 'H&R / upozorenja';
$LANG['SNT_CARD_SNATCHES'] = 'Snatchova';
$LANG['SNT_CARD_COMPLETED_N'] = '%d završilo';
$LANG['SNT_CARD_SEEDING_NOW'] = 'Seeda sada';
$LANG['SNT_CARD_LEECHING_NOW'] = 'Skida sada';
$LANG['SNT_CARD_AVG_DONE'] = 'prosjek %d%%';
$LANG['SNT_CARD_FULFILLED'] = 'Ispunilo seed';
$LANG['SNT_CARD_RULE'] = '%d dana ili %s:1';
$LANG['SNT_CARD_TOTAL_UP'] = 'Ukupno preneseno';
$LANG['SNT_CARD_ALL_MEMBERS'] = 'svi članovi';
$LANG['SNT_CARD_ON_TORRENT'] = 'na ovom torrentu';
$LANG['SNT_SEED_EXTERNAL'] = 'Externi - nema obaveze';
$LANG['SNT_SEED_OWNER'] = 'Uploader - nema obaveze';
$LANG['SNT_SEED_DONE'] = 'Ispunjeno';
$LANG['SNT_SEED_DONE_RATIO'] = 'Ispunjeno (ratio %s:1)';
$LANG['SNT_SEED_WAIT'] = 'Čeka kraj downloada';
$LANG['SNT_SEED_NOT_DONE'] = 'Download nije završen';
$LANG['SNT_SEED_EXPIRED'] = 'Rok istekao';
$LANG['SNT_SEED_LEFT'] = 'Još %s';
$LANG['SNT_SEED_NOT_SEEDING'] = 'Ne seeda - još %s';
$LANG['SNT_SEEDED'] = '%s seedano';
$LANG['SNT_SEEDED_OF'] = '%s seedano od %s';
$LANG['SNT_FL_TITLE'] = 'Freeleech - ne računa se u statistiku korisnika';
$LANG['SNT_WARNING'] = 'Upozorenje';
$LANG['SNT_WARNED_BEFORE'] = 'Ranije upozoren: %dx';
$LANG['SNT_HNR_WARN_TITLE'] = 'Hit & Run upozorenje - ne seeda (upozoren: %s)';
$LANG['SNT_HNR_WARN_COUNT'] = 'broj upozorenja: %d';
$LANG['SNT_BADGE_FREE'] = 'Free';
$LANG['SNT_BADGE_EXTERNAL'] = 'Extern';
$LANG['SNT_SEARCH_PH_U'] = 'Naziv torrenta ili klijent';
$LANG['SNT_SEARCH_PH_U_STAFF'] = 'Naziv torrenta, klijent ili IP';
$LANG['SNT_SEARCH_PH_T'] = 'Korisnik ili klijent';
$LANG['SNT_SEARCH_PH_T_STAFF'] = 'Korisnik, klijent ili IP';
$LANG['SNT_SEARCH_PH_A'] = 'Korisnik, torrent ili klijent';
$LANG['SNT_SEARCH_PH_A_STAFF'] = 'Korisnik, torrent, klijent ili IP';
$LANG['SNT_SHOWING'] = 'Prikazano %d od %d';
$LANG['SNT_NOTHING_IN_FILTER'] = 'Nema snatchova u ovom filteru.';
$LANG['SNT_DELETE_CONFIRM'] = 'Obrisati označene snatchove?';
$LANG['SNT_SELECT_ALL'] = 'Označi sve';
$LANG['SNT_JUST_NOW'] = 'upravo sada';
$LANG['SNT_AGO'] = 'prije %s';
$LANG['SNT_UNIT_D'] = 'd';
$LANG['SNT_UNIT_H'] = 'h';
$LANG['SNT_UNIT_M'] = 'min';
$LANG['SNT_HNR_COL'] = 'H&R';


$LANG["WAIT_POST_TITLE"] = "Pisanje još nije dozvoljeno";
$LANG["WAIT_POST_TEXT"] = "Novi članovi mogu pisati na forumu i slati privatne poruke tek %s nakon registracije.";
$LANG["WAIT_POST_LEFT"] = "Preostalo vrijeme: %s.";
$LANG["WAIT_TARGET_FORUM"] = "forum";
$LANG["WAIT_TARGET_MAILBOX"] = "sanduče poruka";
$LANG["WAIT_DAY_ONE"] = "dan";
$LANG["WAIT_DAY_FEW"] = "dana";
$LANG["WAIT_DAY_MANY"] = "dana";
$LANG["WAIT_HOUR_ONE"] = "sat";
$LANG["WAIT_HOUR_FEW"] = "sata";
$LANG["WAIT_HOUR_MANY"] = "sati";
$LANG["WAIT_MINUTE_ONE"] = "minuta";
$LANG["WAIT_MINUTE_FEW"] = "minute";
$LANG["WAIT_MINUTE_MANY"] = "minuta";


//===| Uploader Application (uploadapp.php) - redesign B+C
$LANG["UA_INTRO"] = "Postani dio uploader tima. Ispuni uslove, napi&scaron;i &scaron;ta planira&scaron; dijeliti i osoblje &#263;e glasati o tvojoj prijavi.";
$LANG["UA_REQ_UPLOAD"] = "Uploadovano";
$LANG["UA_REQ_RATIO"] = "Ratio";
$LANG["UA_REQ_MEMBER"] = "&#268;lanstvo";
$LANG["UA_NEED_UPLOAD"] = "min. %s GB";
$LANG["UA_NEED_RATIO"] = "iznad %s";
$LANG["UA_NEED_MEMBER"] = "min. %s";
$LANG["UA_MET"] = "Ispunjeno";
$LANG["UA_UPLOAD_MISSING"] = "Nedostaje %s";
$LANG["UA_RATIO_LOW"] = "Mora biti iznad %s";
$LANG["UA_MEMBER_FROM"] = "Mo&#382;e&scaron; aplicirati od %s";
$LANG["UA_MONTH_1"] = "mjesec";
$LANG["UA_MONTH_2"] = "mjeseca";
$LANG["UA_MONTH_5"] = "mjeseci";
$LANG["UA_ALL_MET"] = "Svi uslovi ispunjeni";
$LANG["UA_MET_OF"] = "Ispunjeno %d od %d";
$LANG["UA_PROGRESS"] = "Napredak prijave";
$LANG["UA_STEP_REQ"] = "Uslovi";
$LANG["UA_STEP_APP"] = "Prijava";
$LANG["UA_STEP_CONFIRM"] = "Potvrda";
$LANG["UA_STEP_SEND"] = "Slanje";
$LANG["UA_OBLIGATIONS"] = "Obaveze uploadera";
$LANG["UA_OBL_TORRENTS"] = "Uploaduj najmanje %d torrenta mjese&#269;no";
$LANG["UA_OBL_QUALITY"] = "Uploaduj samo kvalitetne releasove, sa ispravnim nazivom i opisom";
$LANG["UA_OBL_SEED"] = "Seeduj svoje uploade po pravilima seedanja";
$LANG["UA_OBL_RULES"] = "Po&scaron;tuj obavezna pravila na stranici Upload";
$LANG["UA_YOUR_APP"] = "Tvoja prijava";
$LANG["UA_PLANS_PH"] = "npr. doma&#263;i filmovi i serije sa titlovima, dokumentarci u 1080p...";
$LANG["UA_REASON_PH"] = "Tvoje iskustvo, brzina uploada, seedbox...";
$LANG["UA_CONFIRMATION"] = "Potvrda";
$LANG["UA_HINT_OK"] = "Sve je spremno. Osoblje dobija obavijest &#269;im po&scaron;alje&scaron; prijavu.";
$LANG["UA_HINT_LOCKED"] = "Dugme se otklju&#269;ava kad ispuni&scaron; sve uslove.";
$LANG["UA_LOCKED"] = "Prijava zaklju&#269;ana";
$LANG["UA_NOT_ELIGIBLE"] = "Jo&scaron; ne ispunjava&scaron; sve uslove";
$LANG["UA_BAD_TOKEN"] = "Formular je istekao. Osvje&#382;i stranicu i poku&scaron;aj ponovo.";
$LANG["UA_APP_NOT_FOUND"] = "Prijava #%d ne postoji.";
$LANG["UA_ALREADY_VOTED"] = "Ve&#263; ste glasali za prijavu #%d.";
$LANG["UA_EMPTY_COMMENT"] = "Komentar je prazan.";
$LANG["UA_PASS_MEMBER_REQ"] = "Ispunjava uslov &#269;lanstva";
$LANG["UA_DELETED_USER"] = "Obrisan korisnik";
$LANG["UA_YOU_VOTED"] = "glasali ste";
$LANG["UA_REQ_HNR"] = "Hit &amp; Run";
$LANG["UA_REQ_WARN"] = "Upozorenja";
$LANG["UA_NEED_NONE"] = "nijedno nije dozvoljeno";
$LANG["UA_NEED_MAX"] = "max. %d";
$LANG["UA_HNR_NOTE"] = "Prvo rije&scaron;i svoje H&amp;R zapise";
$LANG["UA_WARN_NOTE"] = "Sa&#269;ekaj da ti upozorenja budu uklonjena";
$LANG["UA_PASS_HNR_REQ"] = "Bez Hit &amp; Run zapisa";
$LANG["UA_PASS_WARN_REQ"] = "Bez upozorenja";
$LANG["UA_OBL_NOLINKS"] = "Bez reklama i linkova ka drugim stranicama u uploadovanom materijalu - odnosi se i na titlove i na video";
$LANG["UA_PENALTY"] = "Svaki upload koji sadr&#382;i reklame ili linkove ka drugim stranicama bi&#263;e ograni&#269;en i uklonjen, a uploader upozoren. Ko to ponovi vi&scaron;e puta ostaje bez statusa Uploader i vra&#263;a se u klasu User.";
$LANG["UA_CONFIRM_NOLINKS"] = "Razumijem da se uploadi sa reklamama ili linkovima ka drugim stranicama uklanjaju, a da ponavljanje donosi gubitak statusa Uploader";
$LANG["UA_MUST_ACCEPT_NOLINKS"] = "Mora&scaron; prihvatiti pravilo o reklamama i linkovima ka drugim stranicama";
$LANG['CAT_ALL_IN_GROUP'] = "Prikaži sve";
$LANG['MB_PAGE_TITLE'] = "Seedbonus";
$LANG['MB_FRAME_TITLE'] = "Razmjena bonusa";
$LANG['MB_HERO_TITLE'] = "Iskoristite svoje seedbonus poene";
$LANG['MB_HERO_TEXT'] = "Na ovoj stranici navedene su dostupne opcije sa kojima možete zamijeniti svoje akumulirane poene za adekvatnu količinu uploada u GiB.";
$LANG['MB_INFO'] = "Informacije";
$LANG['MB_HERO_INFO'] = "Nemojte zaustavljati seed na torrentima u klijentu (uTorrent, itd.). Ostavite ih da su aktivni kako bi se vaš seedbonus nastavio povećavati.";
$LANG['MB_PILL_TIP'] = "Savjet";
$LANG['MB_PILL_TIP_TXT'] = "više torrenta na seedu";
$LANG['MB_PILL_BONUS'] = "Bonus";
$LANG['MB_PILL_BONUS_TXT'] = "raste sa više torrenata na seedu";
$LANG['MB_PILL_AUTO'] = "Automatski";
$LANG['MB_PILL_AUTO_TXT'] = "update vaših torrenata i poena";
$LANG['MB_YOUR_POINTS'] = "Ukupan zbir vaših poena";
$LANG['MB_POINTS_CAP'] = "Prikaz";
$LANG['MB_POINTS_CAP_TXT'] = "bodova po članu";
$LANG['MB_VIEW_PROFILE'] = "Pogledajte vaš profil";
$LANG['MB_VIEW_OPTIONS'] = "Pogledajte vaše opcije";
$LANG['MB_OPTIONS'] = "Opcije zamjene";
$LANG['MB_EXCHANGE'] = "Razmijeni";
$LANG['MB_BUY_OFF'] = "Otkupi";
$LANG['MB_MISSING'] = "Nedostaje";
$LANG['MB_NOT_AVAILABLE'] = "Nije dostupno";
$LANG['MB_NO_HNR_TITLE'] = "Svaka čast!";
$LANG['MB_NO_HNR'] = "Nemate nijednu H&R oznaku, nema šta da se otkupljuje.";
$LANG['MB_ALL_CLEAN'] = "Sve čisto";
$LANG['MB_NO_OPTIONS'] = "Trenutno nema opcija za razmjenu.";
$LANG['MB_NOTE_GET'] = "Dobijate";
$LANG['MB_NOTE_EVERY'] = "bodova svakih";
$LANG['MB_NOTE_OR'] = "ili";
$LANG['MB_NOTE_MIN'] = "minuta";
$LANG['MB_NOTE_AUTO'] = "Tracker vas automatski registruje kao seedera (po torrentu).";
$LANG['MB_CSRF_FAILED'] = "Sigurnosna provjera nije uspjela. Osvježite stranicu i pokušajte ponovo.";
$LANG['MB_OPTION_MISSING'] = "Ova opcija ne postoji ili više nije dostupna.";
$LANG['MB_HNR_CHOOSE'] = "Morate odabrati torrent sa H&R oznakom.";
$LANG['MB_HNR_NOT_YOURS'] = "Na odabranom torrentu nemate H&R oznaku.";
$LANG['MB_NOT_ENOUGH'] = "Nemate dovoljno poena za ovu razmjenu.";
$LANG['MB_EXCHANGE_OK'] = "Razmjena je uspješno obavljena.";
$LANG['MB_OPT_TRAFFIC_TITLE'] = "%s uploada";
$LANG['MB_OPT_TRAFFIC_DESC'] = "Zamijenite %s poena za %s uploada.";
$LANG['MB_OPT_INVITE_TITLE'] = "%s";
$LANG['MB_OPT_INVITE_DESC'] = "Dobijte %s za %s poena seedbonusa.";
$LANG['MB_OPT_HNR_TITLE'] = "Otkup H&R oznake";
$LANG['MB_OPT_HNR_DESC'] = "Uklonite H&R oznaku sa jednog od vaših torrenata za %s poena.";
$LANG['MB_INVITE_ONE'] = "pozivnica";
$LANG['MB_INVITE_FEW'] = "pozivnice";
$LANG['MB_INVITE_MANY'] = "pozivnica";




// Ciscenje pomocnih varijabli (da ne smetaju stranici koja ucita jezik)
unset($_lang_cfg, $_lang_sitename, $_lang_new_time, $_lang_dead_time, $_lang_img_max, $_lang_img_max_tx);
// Namjerno BEZ zatvarajuceg PHP taga na kraju - sprecava "headers already sent" zbog razmaka/novog reda na kraju fajla

$LANG['SITEMAP_TITLE']   = 'Mapa sajta';
$LANG['SITEMAP_INFO']    = 'Ovaj fajl sadrži javne stranice sajta za pretraživače.';
$LANG['SITEMAP_PAGE']    = 'Stranica';
$LANG['SITEMAP_LASTMOD'] = 'Zadnja izmjena';
$LANG['SITEMAP_COUNT']   = 'Broj stranica';
$LANG['SITEMAP_HOME']    = 'Nazad na sajt';

//==| Smajliji kao emoji: naslovi u opisu torrenta (:info:, :plot: ...)
$LANG['SMILEY_HDR_INFO']      = 'Info';
$LANG['SMILEY_HDR_INSTALL']   = 'Instalacija';
$LANG['SMILEY_HDR_PLOT']      = 'Radnja';
$LANG['SMILEY_HDR_SCREENS']   = 'Slike';
$LANG['SMILEY_HDR_TRAILER']   = 'Trailer';
$LANG['SMILEY_HDR_TRACKLIST'] = 'Lista pjesama';
$LANG['SMILEY_HDR_SYSREQ']    = 'Sistemski zahtjevi';
$LANG['SMILEY_HDR_SUBS']      = 'Titlovi';
$LANG['SMILEY_PICK']          = 'Izaberi emoji';
$LANG['SMILEY_TAB_FACES']     = 'Lica';
$LANG['SMILEY_TAB_HANDS']     = 'Ruke i gestovi';
$LANG['SMILEY_TAB_NATURE']    = 'Ljudi, životinje, aktivnosti';
$LANG['SMILEY_TAB_FOOD']      = 'Hrana i piće';
$LANG['SMILEY_TAB_OBJECTS']   = 'Stvari i simboli';
$LANG['SMILEY_TAB_PERSONAL']  = 'Lični';
$LANG['SMILEY_TAB_HEADERS']   = 'Naslovi opisa';


include __DIR__ . '/bosnian_security.php';   // na kraj tvog bosanskog fajla