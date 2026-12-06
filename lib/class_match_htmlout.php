<?php

// Fields used in match reports
# Stored name => display name
# Don't touch - order dependant entries!!!
$T_MOUT_REL = array('nr' => '#', 'name' => 'Name', 'pos' => 'Position',);
$T_MOUT_ACH = array_combine($T_PMD_ACH, array('MVP','Cp','Td','Int','BH','SI','Ki','Misc SPP',));
$T_MOUT_IR  = array_combine($T_PMD_IR, array('IR1 D1','IR1 D2','IR2 D1','IR2 D2','IR3 D1','IR3 D2',));
$T_MOUT_INJ = array_combine($T_PMD_INJ, array('Inj','Ageing'));
$T_MOUT_HAT = array_combine($T_PMD_HAT, array('Hatred'));

class Match_HTMLOUT extends Match
{
	const T_HTML_MATCHES_PER_PAGE = 100;

	public static function recentMatches() {
		global $lng;
		title($lng->getTrn('menu/matches_menu/recent'));
		list($node, $node_id) = HTMLOUT::nodeSelector(array());
		echo '<br>';
		HTMLOUT::recentGames(false,false,$node,$node_id, false,false,array('url' => 'index.php?section=matches&amp;type=recent', 'n' => MAX_RECENT_GAMES));
	}

	public static function upcomingMatches() {
		global $lng;
		title($lng->getTrn('menu/matches_menu/upcoming'));
		list($node, $node_id) = HTMLOUT::nodeSelector(array());
		echo '<br>';
		HTMLOUT::upcomingGames(false,false,$node,$node_id, false,false,array('url' => 'index.php?section=matches&amp;type=upcoming', 'n' => MAX_RECENT_GAMES));
	}

	public static function matchActions($IS_LOCAL_ADMIN) {
		// Admin actions made?
		if (isset($_GET['action']) && $IS_LOCAL_ADMIN) {
			$match = new Match((int) $_GET['mid']);
			switch ($_GET['action']) {
				case 'lock':   status($match->setLocked(true)); break;
				case 'unlock': status($match->setLocked(false)); break;
				case 'delete': status($match->delete()); break;
				case 'reset':  status($match->reset()); break;
			}
		}
		else if (isset($_GET['action'])) {
			status(false, 'Sorry, you do not have permission to do that.');
		}
	}

	public static function tourMatches() {
		global $lng, $coach;
		global $leagues, $divisions, $tours;
		$trid = (int) $_GET['trid']; # Shortcut for string interpolation.
		if (!isset($trid) || !in_array($trid, array_keys($tours))) { # Not set or not viewable -> deny access.
			fatal('Invalid tournament ID.');
		}
		$IS_LOCAL_ADMIN = (is_object($coach) && $coach->isNodeCommish(T_NODE_TOURNAMENT, (int) $trid));
		self::matchActions($IS_LOCAL_ADMIN);

		$query = "SELECT COUNT(*) FROM matches WHERE f_tour_id = $trid";
		$result = mysql_query($query);
		list($cnt) = mysql_fetch_row($result);
		$pages = ($cnt == 0) ? 1 : ceil($cnt/self::T_HTML_MATCHES_PER_PAGE);
		global $page;
		$page = isset($_GET['page']) ? $_GET['page'] : 1; # Page 1 is default, of course.
		$_url = "?section=matches&amp;type=tourmatches&amp;trid=$trid&amp;";
		title(get_alt_col('tours', 'tour_id', $trid, 'name'));
		echo '<!-- Following HTML from ./lib/class_match_htmlout.php tourMatches -->';
		echo "<div class='tourMatchesSummary'>\n";
		echo '<center><table>';
		echo '<tr><td>';
		echo 'Page: '.implode(', ', array_map(create_function('$nr', 'global $page; return ($nr == $page) ? $nr : "<a href=\''.$_url.'page=$nr\'>$nr</a>";'), range(1,$pages)));
		echo '</td></td>';
		echo "<tr><td>    Matches: $cnt</td></td>";
		echo '</table></center>';
		echo "</div>\n";

		$rnd = 0; # Initial round number must be lower than possible round numbers.
		$cols = 7; # Common columns counter.
		$ROUND_SORT_DIR = (get_alt_col('tours', 'tour_id', $trid, 'type') == TT_RROBIN) ? 'ASC' : 'DESC'; # Sort differently depeding on tour type.
		$query = "SELECT t1.name AS 't1_name', t1.team_id AS 't1_id', t2.name AS 't2_name', t2.team_id AS 't2_id', match_id, date_played, locked, round, team1_score, team2_score, t1.owned_by_coach_id AS 'c1_id', t2.owned_by_coach_id AS 'c2_id',t1.f_cname AS 'c1_name', t2.f_cname AS 'c2_name'
			FROM matches, teams AS t1, teams AS t2 WHERE f_tour_id = $trid AND team1_id = t1.team_id AND team2_id = t2.team_id
			ORDER BY round $ROUND_SORT_DIR, date_played DESC, date_created ASC LIMIT ".(($page-1)*self::T_HTML_MATCHES_PER_PAGE).', '.(($page)*self::T_HTML_MATCHES_PER_PAGE);
		$result = mysql_query($query);
		echo "<div class='tourMatches'>\n";
		echo "<table class='tours'>\n";
		while ($m = mysql_fetch_object($result)) {
			if ($m->round != $rnd) {
				$rnd = $m->round;
				$round = '';
				if     ($rnd == RT_FINAL)         $round = $lng->getTrn('matches/tourmatches/roundtypes/final');
				elseif ($rnd == RT_3RD_PLAYOFF)   $round = $lng->getTrn('matches/tourmatches/roundtypes/thirdPlayoff');
				elseif ($rnd == RT_SEMI)          $round = $lng->getTrn('matches/tourmatches/roundtypes/semi');
				elseif ($rnd == RT_QUARTER)       $round = $lng->getTrn('matches/tourmatches/roundtypes/quarter');
				elseif ($rnd == RT_ROUND16)       $round = $lng->getTrn('matches/tourmatches/roundtypes/rnd16');
				else                              $round = $lng->getTrn('matches/tourmatches/roundtypes/rnd').": $rnd";
				echo "<tr><td colspan='$cols' class='seperator'></td></tr>";
				echo "<tr><td colspan='$cols' class='round'><center><b>$round</b></center></td></tr>";
				echo "<tr><td colspan='$cols' class='seperator'></td></tr>";
			}
			?>
			<tr>
				<td><?php echo !empty($m->date_played) ? textdate($m->date_played, true) : ''; ?></td>
				<td class="match" style="text-align: right;">
					<?php 
					echo "<a href='".urlcompile(T_URL_PROFILE,T_OBJ_TEAM,$m->t1_id,false,false)."'>$m->t1_name</a><i>(<a href='".urlcompile(T_URL_PROFILE,T_OBJ_COACH,$m->c1_id,false,false)."'>$m->c1_name</a>)</i>";
					?>
				</td>
				<td class="match divider" style="text-align: center;"><?php echo !empty($m->date_played) ? $m->team1_score : '';?></td>
				<td class="match divider" style="text-align: center;">-</td>
				<td class="match divider" style="text-align: center;"><?php echo !empty($m->date_played) ? $m->team2_score : '';?></td>
				<td class="match" style="text-align: left;">
					<?php 
					echo "<a href='".urlcompile(T_URL_PROFILE,T_OBJ_TEAM,$m->t2_id,false,false)."'>$m->t2_name</a><i>(<a href='".urlcompile(T_URL_PROFILE,T_OBJ_COACH,$m->c2_id,false,false)."'>$m->c2_name</a>)</i>";
					?>
				</td>
				<?php
				// Does the user have edit or view rights?
				$matchURL = "index.php?section=matches&amp;type=tourmatches&amp;trid=$trid&amp;mid=$m->match_id";
				?>
				<td class="matchManagement">
				<?php
				echo "<a href='index.php?section=matches&amp;type=report&amp;mid=$m->match_id'>".$lng->getTrn('common/view')."</a>\n";
				if ($IS_LOCAL_ADMIN) {
					?>
					<script language="JavaScript" type="text/javascript">
						function match_delete() {
							return confirm('<?php echo $lng->getTrn('matches/tourmatches/matchdelete'); ?>');
						}
						function match_reset() {
							return confirm('<?php echo $lng->getTrn('matches/tourmatches/reset_notice'); ?>');
						}
					</script>
					<?php
					echo "<a onclick=\"return match_reset();\" href='$matchURL&amp;action=reset'>".$lng->getTrn('common/reset')."</a>\n";
					echo "<a onclick=\"return match_delete();\" href='$matchURL&amp;action=delete' style='color:".(!empty($m->date_played) ? 'Red' : 'Blue').";'>".$lng->getTrn('common/delete')."</a>\n";
					echo "<a href='$matchURL&amp;action=".(($m->locked) ? 'unlock' : 'lock')."'>" . ($m->locked ? $lng->getTrn('common/unlock') : $lng->getTrn('common/lock')) . "</a>\n";
				}
				?>
				</td>
			</tr>
			<?php
		}
		echo "</table>\n";
		echo "</div>\n";
	}

	public static function tours() {
		global $rules, $settings, $lng, $coach;
		title($lng->getTrn('menu/matches_menu/tours'));
		$flist = Coach::allowedNodeAccess(Coach::NODE_STRUCT__TREE, is_object($coach) ? $coach->coach_id : false);
		$tourObjs = array();
		$flist_JShides = array();
		$divsToFoldUp = array();

		// Run through the tours to see which nodes should be hidden.
		$ENABLE_LEAG_HIDING = in_array('league', $settings['tourlist_hide_nodes']);
		$ENABLE_DIV_HIDING  = in_array('division', $settings['tourlist_hide_nodes']);
		$ENABLE_TOUR_HIDING = in_array('tournament', $settings['tourlist_hide_nodes']);
		foreach ($flist as $lid => $divs) {
			$HIDE_LEAG = $ENABLE_LEAG_HIDING;
			foreach ($divs as $did => $tours) {
				if ($did == 'desc') continue;
				$HIDE_DIV = $ENABLE_DIV_HIDING;
				$FOLDUP_DIV = $settings['tourlist_foldup_fin_divs'];
				foreach ($tours as $trid => $desc) {
					if ($trid == 'desc') continue;
					$tourObjs[$trid] = new Tour($trid);
					if ($ENABLE_TOUR_HIDING && $tourObjs[$trid]->is_finished) $flist_JShides[] = "trid_$trid";
					$HIDE_DIV   &= $tourObjs[$trid]->is_finished;
					$FOLDUP_DIV &= $tourObjs[$trid]->is_finished;
				}
				if ($HIDE_DIV) $flist_JShides[] = "did_$did";
				if ($FOLDUP_DIV) $divsToFoldUp[] = $did;
				$HIDE_LEAG &= $HIDE_DIV;
			}
			if ($HIDE_LEAG) $flist_JShides[] = "lid_$lid";
		}

		// Print show hidden button.
		?>
		<!-- Following HTML from ./lib/class_match_htmlout.php tours -->
		<script language="JavaScript" type="text/javascript">
			function showFullTourList()
			{
				var hidden=[<?php echo array_strpack("'%s'", $flist_JShides, ',') ?>];
				for (var h in hidden) {
					slideToggleFast(hidden[h]+'_head');
					slideToggleFast(hidden[h]+'_cont');
				}
				return;
			}
		</script>
		<?php
		echo "<a href='javascript:void(0)' onClick='showFullTourList();'>".$lng->getTrn('matches/tours/showhidden')."</a><br>";

		// Print fixture list.
		foreach ($flist as $lid => $divs) {
			# Container
			echo "<div id='lid_${lid}_cont' class='leaguesNCont' style='".((in_array("lid_${lid}", $flist_JShides)) ? "display:none;" : '')."'>";
			# Title
			echo "<div class='leagues'><b><a href='javascript:void(0);' onClick=\"slideToggleFast('lid_$lid');\">[+/-]</a>&nbsp;".$flist[$lid]['desc']['lname']."</b></div>\n";
			# Body
			echo "<div id='lid_$lid'>";
		foreach ($divs as $did => $tours) {
			if ($did == 'desc') continue;
			# Container
			echo "<div id='did_${did}_cont' class='divisionsNCont' style='".((in_array("did_${did}", $flist_JShides)) ? "display:none;" : '')."'>";
			# Title
			echo "<div class='divisions'><b><a href='javascript:void(0);' onClick=\"slideToggleFast('did_$did');\">[+/-]</a>&nbsp;".$flist[$lid][$did]['desc']['dname']."</b></div>";
			# Body
			echo "<div id='did_$did' ".((in_array($did, $divsToFoldUp)) ? 'style="display:none;"' : '').">";
		foreach ($tours as $trid => $desc) {
			if ($trid == 'desc') continue;
			# Container
			echo "<div id='trid_${trid}_cont' class='toursNCont' style='".((in_array("trid_${trid}", $flist_JShides)) ? "display:none;" : '')."'>";
			# Title
			echo "<div class='tours'><a href='index.php?section=matches&amp;type=tourmatches&amp;trid=$trid'>".$flist[$lid][$did][$trid]['desc']['tname']."</a>";
			$tr = $tourObjs[$trid]; # We already have loaded these - reuse them!
			$suffix = '';
			if ($tr->is_finished) { $suffix .= '-&nbsp;&nbsp;<i>'.$lng->getTrn('common/finished').'</i>&nbsp;&nbsp;';}
			if ($tr->locked)      { $suffix .= '-&nbsp;&nbsp;<i>'.$lng->getTrn('common/locked').'</i>&nbsp;&nbsp;';}
			if (!empty($suffix)) { echo '&nbsp;&nbsp;'.$suffix;}
			echo "</div>\n"; # tour title container
			echo "</div>\n"; # tour container
		}
		echo "</div>\n"; # div body container
		echo "</div>\n"; # div container
		}
		echo "</div>\n"; # league body container
		echo "</div>\n"; # league container
		}

	}

	public static function report() {
		// Is $match_id valid?
		$match_id = (int) $_GET['mid'];
		if (!get_alt_col('matches', 'match_id', $match_id, 'match_id'))
			fatal("Invalid match ID.");
		global $lng, $stars, $rules, $settings, $coach, $racesHasNecromancer, $racesHasSkelemancer, $racesMayRaiseRotters, $racesMayRaiseThrall, $DEA, $T_PMD__ENTRY_EXPECTED;
		global $T_MOUT_REL, $T_MOUT_ACH, $T_MOUT_IR, $T_MOUT_INJ, $T_MOUT_HAT, $T_HATS;
		global $leagues,$divisions,$tours;
		$T_ROUNDS = Match::getRounds();
		// Perform actions (delete, lock/unlock and reset). Needs the
		$IS_LOCAL_ADMIN = (is_object($coach) && $coach->isNodeCommish(T_NODE_TOURNAMENT, get_alt_col('matches', 'match_id', $match_id, 'f_tour_id')));
		self::matchActions($IS_LOCAL_ADMIN);
		// Create objects
		$m = new Match($match_id);
		$team1 = new Team($m->team1_id);
		$team2 = new Team($m->team2_id);
		if ($team1->format =='SV' && $team2->format == 'SV') {
			$is_sevens = true;
		} else {
			$is_sevens = false;
		}
		// Determine visitor privileges.
		$lid = $divisions[$tours[$m->f_tour_id]['f_did']]['f_lid'];
		$ALLOW_EDIT = (!$m->locked && is_object($coach) && ($coach->ring == Coach::T_RING_GLOBAL_ADMIN || $leagues[$lid]['ring'] == Coach::T_RING_LOCAL_ADMIN || $coach->isInMatch($m->match_id)));
		$DIS = ($ALLOW_EDIT) ? '' : 'DISABLED';
		// Lock page for other reasons? (Used journeys etc)
		$USED_JOURNEYMAN_PRESENT = false;
		foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
			foreach ($t->getPlayers() as $p) {
				if (!self::player_validation($p, $m)) {continue;}
				if (!$m->is_played && $p->is_journeyman_used) {$USED_JOURNEYMAN_PRESENT = true;}
			}
		}
		if ($USED_JOURNEYMAN_PRESENT) {$DIS = 'DISABLED';}
		// Relay to ES report page?
		if (isset($_GET['es_report'])) { # Don't care what value the GET field has!
			self::report_ES($match_id, !$ALLOW_EDIT);
			return;
		}
		$easyconvert = new array_to_js();
		@$easyconvert->add_array($stars, 'phpStars'); // Load stars array into JavaScript array.
		// Keyword id -> display name, so addStarMerc() (misc_functions.js) can add a newly-added Star's Hatred
		// keyword(s) to the OPPOSING team's Hatred dropdowns live, without requiring the report to be saved first.
		@$easyconvert->add_array($T_HATS, 'phpHatNames');
		echo $easyconvert->output_all();
		echo '<!-- Following HTML from ./lib/class_match_htmlout.php report -->
			<script language="JavaScript" type="text/javascript">
			var ID_MERCS = '.ID_MERCS.';
			var ID_STARS_BEGIN = '.ID_STARS_BEGIN.';
			</script>';

		if ($ALLOW_EDIT) {
			// Greys the Hatred select back out (and resets it to "NONE") whenever its row's "inj" select is changed to
			// something that can't have caused Hatred — mirrors the DISABLED state _print_player_row() already renders
			// server-side for the initial page load; this just keeps it in sync live as the coach fills the form in.
			// NOTE: kept as plain string concatenation (no heredoc/nowdoc) for PHP 5.6 compatibility.
			echo "<script language=\"JavaScript\" type=\"text/javascript\">\n"
			   . "var HAT_INJ_NONE = ".NONE.", HAT_INJ_DEAD = ".DEAD.";\n"
			   . "function bbSyncHatredEnabled(injSelect) {\n"
			   . "	var suffix = injSelect.name.replace(/^inj_/, '');\n"
			   . "	var hatSelect = injSelect.form.elements['hat_' + suffix];\n"
			   . "	if (!hatSelect) { return; }\n"
			   . "	var qualifies = injSelect.value != '' + HAT_INJ_NONE && injSelect.value != '' + HAT_INJ_DEAD;\n"
			   . "	hatSelect.disabled = !qualifies;\n"
			   . "	if (!qualifies) { hatSelect.value = '99'; }\n" // Reset to NONE so a stale pick can't be re-enabled and submitted by mistake later.
			   . "}\n"
			   . "</script>\n";
		}

		/*****************
		 * Submitted form?
		 *****************/
		if (isset($_POST['button']) && $ALLOW_EDIT) {
			if (get_magic_quotes_gpc())
				$_POST['summary'] =  stripslashes($_POST['summary']);
			MTS('Report submit STARTED');
			// FIRST, if any raised zombies are kept we need to create their player objects in order have the correct player- vs. match creation & played dates.
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				if (in_array($t->f_race_id, $racesHasNecromancer) && isset($_POST["t${id}zombie"])) {
					$pos_id = $DEA[$t->f_rname]['players']['Zombie Lineman']['pos_id'];
					list($exitStatus,$pid) = Player::create(
						array(
							'nr' => $t->getFreePlayerNr(),
							'f_pos_id' => $pos_id,
							'team_id' => $t->team_id,
							'name' => 'RAISED ZOMBIE'
						),
						array(
							'free' => true,
						));
					/*
						Knowing the new zombie's PID we relocate the zombie match data to regular player data - this allows us to use the same loop for submitting the zombie's match data.
					*/
					foreach ($T_PMD__ENTRY_EXPECTED as $f) {
						$postName = "${f}_t${id}zombie";
						$_POST["${f}_$pid"] = isset($_POST[$postName]) ? $_POST[$postName] : 0;
						unset($_POST[$postName]);
					}
				}
			}
			// SECOND, same as above for zombie but for skeletons instead.
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				if (in_array($t->f_race_id, $racesHasSkelemancer) && isset($_POST["t${id}skeleton"])) {
					$pos_id = $DEA[$t->f_rname]['players']['Skeleton Lineman']['pos_id'];
					list($exitStatus,$pid) = Player::create(
						array(
							'nr' => $t->getFreePlayerNr(),
							'f_pos_id' => $pos_id,
							'team_id' => $t->team_id,
							'name' => 'RAISED SKELETON'
						),
						array(
							'free' => true,
						));
					/*
						Knowing the new skeleton's PID we relocate the skeleton match data to regular player data - this allows us to use the same loop for submitting the skeleton's match data.
					*/
					foreach ($T_PMD__ENTRY_EXPECTED as $f) {
						$postName = "${f}_t${id}skeleton";
						$_POST["${f}_$pid"] = isset($_POST[$postName]) ? $_POST[$postName] : 0;
						unset($_POST[$postName]);
					}
				}
			}
			// THIRD, look for raised rotters too, do same as above with skeleton/zombies (except they are a journeyman that must be bought, not free)...
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				if (in_array($t->f_race_id, $racesMayRaiseRotters) && isset($_POST["t${id}rotter"]))  {
						$pos_id = $DEA[$t->f_rname]['players']['Rotter Lineman']['pos_id'];
						list($exitStatus,$pid) = Player::create(
							array(
								'nr' => $t->getFreePlayerNr(),
								'f_pos_id' => $pos_id,
								'team_id' => $t->team_id,
								'name' => "RAISED ROTTER JOURNEYMAN"
							),
							array(
								'JM' => true,'free' => true,'force' => true,	
							));
						/*
							Knowing the new rotter's PID we relocate the rotter match data to regular player data - this allows us to use the same loop for submitting the rotter's match data.
						*/
						foreach ($T_PMD__ENTRY_EXPECTED as $f) {
							$postName = "${f}_t${id}rotter";
							$_POST["${f}_$pid"] = isset($_POST[$postName]) ? $_POST[$postName] : 0;
							unset($_POST[$postName]);
						}
					
				}
			}
			// FOURTH, look for summoned thralls too, do same as above with zombies...
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				if (in_array($t->f_race_id, $racesMayRaiseThrall) && isset($_POST["t${id}thrall"]))  {
						$pos_id = $DEA[$t->f_rname]['players']['Thrall Lineman']['pos_id'];
						list($exitStatus,$pid) = Player::create(
							array(
								'nr' => $t->getFreePlayerNr(),
								'f_pos_id' => $pos_id,
								'team_id' => $t->team_id,
								'name' => "SUMMONED THRALL"
							),
							array(
								'free' => true,	
							));
						/*
							Knowing the new thrall's PID we relocate the thrall match data to regular player data - this allows us to use the same loop for submitting the thrall's match data.
						*/
						foreach ($T_PMD__ENTRY_EXPECTED as $f) {
							$postName = "${f}_t${id}thrall";
							$_POST["${f}_$pid"] = isset($_POST[$postName]) ? $_POST[$postName] : 0;
							unset($_POST[$postName]);
						}
					
				}
			}
			// Update general match data
			status($m->update(array(
				'submitter_id'  => (int) $_SESSION['coach_id'],
				'stadium'       => (int) $_POST['stadium'],
				'gate'          => (int) $_POST['gate']*1000,
				'fans'          => (int) $_POST['fans'],
				'ffactor1'      => (int) $_POST['ff1'],
				'ffactor2'      => (int) $_POST['ff2'],
				'income1'       => (int) $_POST['inc1']*1000,
				'income2'       => (int) $_POST['inc2']*1000,
				'team1_score'   => (int) $_POST['result1'],
				'team2_score'   => (int) $_POST['result2'],
				'smp1'          => (int) $_POST['smp1'],
				'smp2'          => (int) $_POST['smp2'],
				'tcas1'         => (int) $_POST['tcas1'],
				'tcas2'         => (int) $_POST['tcas2'],
				'fame1'         => (int) $_POST['fame1'],
				'fame2'         => (int) $_POST['fame2'],
				'tv1'           => (int) $_POST['tv1']*1000,
				'tv2'           => (int) $_POST['tv2']*1000,
			)), 'Saving match report');
			if (!empty($_POST['summary'])) {
				$m->saveText($_POST['summary']); # Save summery.
			}
			MTS('matches entry submitted');
			// Update match's player data
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				/* Save ordinary players */
				foreach ($t->getPlayers() as $p) {
					if (!self::player_validation($p, $m))
						continue;
					// We create zero entries for MNG player(s). This is required!
					$pid = $p->player_id; # Shortcut
					if ($p->getStatus($m->match_id) == MNG) {
						$_POST["mvp_$pid"]      = 0;
						$_POST["cp_$pid"]       = 0;
						$_POST["td_$pid"]       = 0;
						$_POST["intcpt_$pid"]   = 0;
						$_POST["bh_$pid"]       = 0;
						$_POST["si_$pid"]       = 0;
						$_POST["ki_$pid"]       = 0;
						$_POST["misc_$pid"]     = 0;
						$_POST["ir1_d1_$pid"]   = 0;
						$_POST["ir1_d2_$pid"]   = 0;
						$_POST["ir2_d1_$pid"]   = 0;
						$_POST["ir2_d2_$pid"]   = 0;
						$_POST["ir3_d1_$pid"]   = 0;
						$_POST["ir3_d2_$pid"]   = 0;
						$_POST["inj_$pid"]      = NONE;
						$_POST["agn_$pid"]      = NONE;
						$_POST["hat_$pid"]      = 99; //99 = No hatred
					}
					// NOTE: no elseif for RETIRED here - Match::player_validation() already excludes a
					// retired player from this loop entirely for any match played after their retirement
					// (and getPlayerStatus() no longer reports RETIRED for a match at/before it), so a
					// player reaching this point is never RETIRED for the purposes of this match.
					// Sevens: Draft Payoff (reusing the mvp field) permanently adds 15k to a paid-off
					// player's value. Match reports can be re-saved, so only apply the delta when the
					// checkbox state actually changes from what's already stored, in either direction.
					if ($is_sevens) {
						$newPayoff = (isset($_POST["mvp_$pid"]) && $_POST["mvp_$pid"]) ? 1 : 0;
						$oldEntry  = $m->getPlayerEntry($pid);
						$oldPayoff = (isset($oldEntry['mvp']) && $oldEntry['mvp'] == 1) ? 1 : 0;
						if ($newPayoff == 1 && $oldPayoff == 0) {
							$p->addValue(15000);
						} elseif ($newPayoff == 0 && $oldPayoff == 1) {
							$p->addValue(-15000);
						}
					}
					$m->entry($p->player_id, array(
						'mvp'     => (isset($_POST["mvp_$pid"]) && $_POST["mvp_$pid"]) ? 1 : 0, # Checkbox
						//'mvp'     => $_POST["mvp_$pid"], # NOT checkbox
						'cp'      => isset($_POST["cp_$pid"]) ? $_POST["cp_$pid"] : 0,
						'td'      => isset($_POST["td_$pid"]) ? $_POST["td_$pid"] : 0,
						'intcpt'  => isset($_POST["intcpt_$pid"]) ? $_POST["intcpt_$pid"] : 0,
						'bh'      => isset($_POST["bh_$pid"]) ? $_POST["bh_$pid"] : 0,
						'si'      => isset($_POST["si_$pid"]) ? $_POST["si_$pid"] : 0,
						'ki'      => isset($_POST["ki_$pid"]) ? $_POST["ki_$pid"] : 0,
						'misc'    => $_POST["misc_$pid"],
						'ir1_d1'  => 0,
						'ir1_d2'  => 0,
						'ir2_d1'  => 0,
						'ir2_d2'  => 0,
						'ir3_d1'  => 0,
						'ir3_d2'  => 0,
						'inj'     => $_POST["inj_$pid"],
						'agn'     => isset($_POST["agn_$pid"]) ? $_POST["agn_$pid"] : NONE,
						// The Hatred select is now DISABLED (and so omitted from $_POST entirely by the browser) whenever
						// "inj" doesn't qualify for it — that's the normal case for most players in most matches, so this
						// must default rather than assume the key is present.
						'hat'     => isset($_POST["hat_$pid"]) ? $_POST["hat_$pid"] : 99,
					));
				}
				MTS('Saved all REGULAR player entries in match_data for team '.$id);
				/*
					Save stars entries.
				*/
				foreach ($stars as $star) {
					$s = new Star($star['id']);
					if (isset($_POST['team_'.$star['id']]) && $_POST['team_'.$star['id']] == $id) {
						$sid = $s->star_id;
						$m->entry($sid, array(
							// Star required input
							'f_team_id' => $t->team_id,
							// Regular input
							//'mvp'     => (isset($_POST["mvp_$sid"]) && $_POST["mvp_$sid"]) ? 1 : 0, # Checkbox
							'mvp'     => 0,
							'cp'      => $_POST["cp_$sid"],
							'td'      => $_POST["td_$sid"],
							'intcpt'  => $_POST["intcpt_$sid"],
							'bh'      => $_POST["bh_$sid"],
							'si'      => $_POST["si_$sid"],
							'ki'      => $_POST["ki_$sid"],
							'misc'    => $_POST["misc_$sid"],
							'ir1_d1'  => 0,
							'ir1_d2'  => 0,
							'ir2_d1'  => 0,
							'ir2_d2'  => 0,
							'ir3_d1'  => 0,
							'ir3_d2'  => 0,
							'inj'     => NONE,
							'agn'     => NONE,
							'hat'     => 99,  //99 = No hatred
						));
					} else {
						$s->rmMatchEntry($m->match_id, $t->team_id);
					}
				}
				MTS('Saved all STAR player entries in match_data for team '.$id);
				/*
					Save mercenary entries.
				*/
				Mercenary::rmMatchEntries($m->match_id, $t->team_id); // Remove all previously saved mercs in this match.
				for ($i = 0; $i <= 20; $i++)  { # We don't expect over 20 mercs. This is just some large random number.
					$idm = '_'.ID_MERCS.'_'.$i;
					if (isset($_POST["team$idm"]) && $_POST["team$idm"] == $id) {
						$m->entry(ID_MERCS, array(
							// Merc required input
							'f_team_id' => $t->team_id,
							'nr'        => $i,
							'skills'    => $_POST["skills$idm"],
							// Regular input
							//'mvp'     => (isset($_POST["mvp$idm"]) && $_POST["mvp$idm"]) ? 1 : 0, # Checkbox
							'mvp'  	  => 0,
							'cp'      => $_POST["cp$idm"],
							'td'      => $_POST["td$idm"],
							'intcpt'  => $_POST["intcpt$idm"],
							'bh'      => $_POST["bh$idm"],
							'si'      => $_POST["si$idm"],
							'ki'      => $_POST["ki$idm"],
							'misc'    => $_POST["misc$idm"],
							'ir1_d1'  => 0,
							'ir1_d2'  => 0,
							'ir2_d1'  => 0,
							'ir2_d2'  => 0,
							'ir3_d1'  => 0,
							'ir3_d2'  => 0,
							'inj'     => NONE,
							'agn'     => NONE,
							'hat'     => NONE,
						));
					}
				}
				MTS('Saved all MERC player entries in match_data for team '.$id);
			}
			$m->finalizeMatchSubmit(); # Required!
			// Clear hire/fire phase session for both teams after match submission
			unset($_SESSION['hire_fire_phase_' . $m->team1_id]);
			unset($_SESSION['hire_fire_phase_' . $m->team2_id]);
			MTS('Report submit ENDED');
			
			//Discord webhook 
			if (!empty($rules['discord_webhook_url'])
					&& isset($_POST['discord_post'])) {
				$mPost    = new Match($match_id);
				$t1Post   = new Team($mPost->team1_id);
				$t2Post   = new Team($mPost->team2_id);
				$coach1name = get_alt_col('coaches', 'coach_id',
					$t1Post->owned_by_coach_id, 'name');
				$coach2name = get_alt_col('coaches', 'coach_id',
					$t2Post->owned_by_coach_id, 'name');
				$tourName   = get_alt_col('tours', 'tour_id',
					$mPost->f_tour_id, 'name');
				$datePlayed = !empty($mPost->date_played)
					? date('j M Y', strtotime($mPost->date_played))
					: 'Unknown';
				// Colours: green=winner, red=loser, yellow=draw
				if ($mPost->team1_score > $mPost->team2_score) {
					$color1 = 0x2ecc71; $color2 = 0xe74c3c;
				} elseif ($mPost->team1_score < $mPost->team2_score) {
					$color1 = 0xe74c3c; $color2 = 0x2ecc71;
				} else {
					$color1 = 0xf1c40f; $color2 = 0xf1c40f;
				}
				$inj1 = self::discordInjurySummary($mPost->team1_id, $match_id);
				$inj2 = self::discordInjurySummary($mPost->team2_id, $match_id);
				$headline = sprintf('**%s %d – %d %s**',
					$mPost->team1_name, $mPost->team1_score,
					$mPost->team2_score, $mPost->team2_name);
				$embeds = array(
					array(
						'title' => '🏈 ' . $mPost->team1_name,
						'color'  => $color1,
						'fields' => self::discordTeamFields(
							$t1Post, $coach1name,
							$mPost->team1_score, $mPost->tcas1, $inj1),
					),
					array(
						'title' => '🏈 ' . $mPost->team2_name,
						'color'  => $color2,
						'fields' => self::discordTeamFields(
							$t2Post, $coach2name,
							$mPost->team2_score, $mPost->tcas2, $inj2),
					),
				);
				$matchNotes = trim($mPost->getText());
				if (!empty($matchNotes)) {
					$embeds[] = array(
						'title' => '📝 Match Report',
						'color'       => 0x95a5a6,
						'description' => $matchNotes,
					);
				}
				$payload = json_encode(array(
					'content' => $headline . "\n_"
						. $tourName . ' — ' . $datePlayed . '_',
					'embeds'  => $embeds,
				));
				$ch = curl_init($rules['discord_webhook_url']);
				curl_setopt($ch, CURLOPT_HTTPHEADER,
					array('Content-Type: application/json'));
				curl_setopt($ch, CURLOPT_POST,        true);
				curl_setopt($ch, CURLOPT_POSTFIELDS,  $payload);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
				curl_exec($ch);
				curl_close($ch);
			}
			//End Discord webhook 
		}	
		
		// Refresh objects used to display form.
		$m = new Match($match_id);
		$team1 = new Team($m->team1_id);
		$team2 = new Team($m->team2_id);
		if ($team1->format =='SV' && $team2->format == 'SV') {
			$is_sevens = true;
			$format_txt = 'Sevens';
		} elseif ($team1->format =='DB' && $team2->format == 'DB') {
			$is_sevens = false;
			$format_txt = 'Dungeon Bowl';
		} else {
			$is_sevens = false;
			$format_txt = 'Blood Bowl';
		}
		
		// Change round form submitted?
		if ($IS_LOCAL_ADMIN && isset($_POST['round'])) {
			status($m->chRound((int) $_POST['round']));
		}

		/****************
		 * Generate form
		 ****************/
		$teamUrl1 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_TEAM,$m->team1_id,false,false) . "\">" . htmlspecialchars($m->team1_name) . "</a>";
		$teamUrl2 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_TEAM,$m->team2_id,false,false) . "\">" . htmlspecialchars($m->team2_name) . "</a>";
		$coachUrl1 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_COACH,$team1->owned_by_coach_id,false,false) . "\">" . htmlspecialchars($team1->f_cname) . "</a>";
		$coachUrl2 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_COACH,$team2->owned_by_coach_id,false,false) . "\">" . htmlspecialchars($team2->f_cname) . "</a>";
		$raceUrl1 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_RACE,$team1->f_race_id,false,false) . "\">" .$lng->getTrn('race/'.strtolower(str_replace(' ','', $team1->f_rname))) . "</a>";
		$raceUrl2 = "<a href=\"" . urlcompile(T_URL_PROFILE,T_OBJ_RACE,$team2->f_race_id,false,false) . "\">" .$lng->getTrn('race/'.strtolower(str_replace(' ','', $team2->f_rname))). "</a>";

		$leagueUrl = League::getLeagueUrl(get_parent_id(T_NODE_MATCH, $m->match_id, T_NODE_LEAGUE));
		$divUrl = "<a href=\"" . urlcompile(T_URL_STANDINGS,T_OBJ_TEAM,false,T_NODE_DIVISION,get_parent_id(T_NODE_MATCH, $m->match_id, T_NODE_DIVISION)) . "\">" . get_parent_name(T_NODE_MATCH, $m->match_id, T_NODE_DIVISION) . "</a>";
		$tourUrl = Tour::getTourUrl(get_parent_id(T_NODE_MATCH, $m->match_id, T_NODE_TOURNAMENT));

		title($teamUrl1 . " - " . $teamUrl2);
		
		if ($rules['major_win_pts'] > 0 || $rules['major_beat_pts'] > 0 || $rules['clean_sheet_pts'] > 0) {
			$CP = 9; // Colspan.
		} else {
			$CP = 8; // Colspan
		}

		?>
		<!-- Following HTML from ./lib/class_match_htmlout.php report -->
		<div class='tableResponsive'>
		<table>
		<tr><td></td><td style='text-align: right;'><i><?php echo $lng->getTrn('common/home');?></i></td><td>&mdash;</td><td style='text-align: left;'><i><?php echo $lng->getTrn('common/away');?></i></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/teams');?></b>:</td><td style='text-align: right;'><?php echo "$teamUrl1</td><td> &mdash; </td><td style='text-align: left;'>$teamUrl2";?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/coaches');?></b>:</td><td style='text-align: right;'><?php echo "$coachUrl1</td><td> &mdash; </td><td style='text-align: left;'>$coachUrl2";?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/races');?></b>:</td><td style='text-align: right;'><?php echo "$raceUrl1</td><td> &mdash; </td><td style='text-align: left;'>$raceUrl2";?></td></tr>
		<tr><td colspan="4"><hr></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/league');?></b>:</td><td colspan="3">    <?php   echo $leagueUrl; ?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/division');?></b>:</td><td colspan="3">  <?php   echo $divUrl;?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/tournament');?></b>:</td><td colspan="3"><?php   echo $tourUrl;?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/format');?></b>:</td><td colspan="3"><?php   echo $format_txt;?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/round');?></b>:</td><td colspan="3">     <?php   echo $T_ROUNDS[$m->round];?></td></tr>
		<tr><td><b><?php echo $lng->getTrn('common/dateplayed');?></b>:</td><td colspan="3"><?php   echo ($m->is_played) ? textdate($m->date_played) : '<i>'.$lng->getTrn('matches/report/notplayed').'</i>';?></td></tr>
		<?php
		if (Module::isRegistered('PDFMatchReport')) {
			$str = '<a href="handler.php?type=pdfmatchreport&amp;tid1='.$team1->team_id.'&amp;tid2='.$team2->team_id.'&amp;mid='.$m->match_id.'" TARGET="_blank">Download PDF report</a>';
			echo "<tr><td><b>Match report</b>:</td><td>$str</td></tr>";
		}
		if (Module::isRegistered('UPLOAD_BOTOCS')) {
			echo "<tr><td><b>Replay</b>:</td><td colspan='3'><a href='handler.php?type=leegmgr&amp;replay=$m->match_id'>View replay</a></td></tr>";
		}
		if ($IS_LOCAL_ADMIN) {
			?>
			<script language="JavaScript" type="text/javascript">
				function match_delete() {
					return confirm('<?php echo $lng->getTrn('matches/tourmatches/matchdelete'); ?>');
				}
				function match_reset() {
					return confirm('<?php echo $lng->getTrn('matches/tourmatches/reset_notice'); ?>');
				}
			</script>
			<?php
			$matchURL = "index.php?section=matches&type=report&amp;mid=$m->match_id";
			$deleteURL = "index.php?section=matches&amp;type=tourmatches&amp;trid=$m->f_tour_id&amp;mid=$m->match_id";
			echo "<tr><td><b>Admin:</b></td><td colspan='3'><b>";
			echo "<a onclick=\"return match_reset();\" href='$matchURL&amp;action=reset'>".$lng->getTrn('common/reset')."</a>&nbsp;\n";
			echo "<a onclick=\"return match_delete();\" href='$deleteURL&amp;action=delete' style='color:".(!empty($m->date_played) ? 'Red' : 'Blue').";'>".$lng->getTrn('common/delete')."</a>&nbsp;\n";
			echo "<a href='$matchURL&amp;action=".(($m->locked) ? 'unlock' : 'lock')."'>" . ($m->locked ? $lng->getTrn('common/unlock') : $lng->getTrn('common/lock')) . "</a>&nbsp;\n";
			echo "<br><a href='javascript:void(0);' onClick='slideToggleFast(\"chRound\");'>".$lng->getTrn('matches/report/chround')."</a><div id='chRound' style='display:none;'>
			<form method='POST'>
			<select name='round'>";
			foreach ($T_ROUNDS as $id => $desc ) {
				echo "<option value='$id'>".$desc."</option>\n";
			}
			echo "</select>
			<input type='submit' value='".$lng->getTrn('matches/report/chround')."'>
			</form>
			</div>";
			echo "</b></td></tr>";
		}
	?>
		</table>
		</div>
		<br>
		<?php echo "<b><a TARGET='_blank' href='".DOC_URL_GUIDE."'>".$lng->getTrn('common/needhelp')."</a></b><br><br>"; ?>
		<form method="POST" enctype="multipart/form-data">
			<div class='tableResponsive'>
			<table class="common">
				<tr class='commonhead'><td colspan="<?php echo $CP;?>"><b><?php echo $lng->getTrn('matches/report/info');?></b></td></tr>
				<tr><td class='seperator' colspan='<?php echo $CP;?>'></td></tr>
				<tr><td colspan='<?php echo $CP;?>'>
					<b><?php echo $lng->getTrn('matches/report/stadium');?></b>&nbsp;
					<select name="stadium" <?php echo $DIS;?>>
						<?php
						$stad = ($m->stadium) ? $m->stadium : $m->team1_id;
						foreach (array($team1, $team2) as $_t) {
							echo "<option value='$_t->team_id'".(($stad == $_t->team_id) ? 'SELECTED' : '').">".htmlspecialchars($_t->name)."</option>\n";
						}
						?>
					</select>
				</td></tr>
				<tr><td colspan='<?php echo $CP;?>'>
					<b><?php echo $lng->getTrn('common/gate');?></b>&nbsp;
					<input type="text" name="gate" onChange='numError(this);' value="<?php echo $m->gate ? $m->gate/1000 : 0;?>" size="4" maxlength="4" <?php echo $DIS;?>>k
				</td></tr>
				<tr><td colspan='<?php echo $CP;?>'>
					<b><?php echo $lng->getTrn('matches/report/fans');?></b>&nbsp;
					<input type="text" name="fans" onChange='numError(this);' value="<?php echo $m->fans;?>" size="7" maxlength="12" <?php echo $DIS;?>>
				</td></tr>
				<?php
				if (!$settings['hide_ES_extensions']) {
					?>
					<tr><td colspan='<?php echo $CP;?>'>
						<b>E</b>xtra player <b>S</b>tats (ES) <a href="index.php?section=matches&amp;type=report&amp;mid=<?php echo $m->match_id?>&amp;es_report=1">report page here</a>
					</td></tr>
					<?php
				}
				?>
				<tr><td class="seperator" colspan='<?php echo $CP;?>'></td></tr>
				<tr class='commonhead'>
					<td><b><?php echo $lng->getTrn('common/teams');?></b></td>
					<td><b><?php echo $lng->getTrn('common/score');?></b></td>
					<td><b>&Delta; <?php echo $lng->getTrn('matches/report/treas');?></b></td>
					<td><b><?php echo $lng->getTrn('matches/report/ff');?></b></td>
					<td><b><?php echo $lng->getTrn('matches/report/smp');?></b></td>
					<?php if ($rules['major_win_pts'] > 0 || $rules['major_beat_pts'] > 0 || $rules['clean_sheet_pts'] > 0)  : ?>
					<td><b><?php echo $lng->getTrn('matches/report/bonus');?></b></td>
					<?php endif; ?>
					<td><b><?php echo $lng->getTrn('matches/report/tcas');?></b></td>
					<td><b><?php echo $lng->getTrn('matches/report/fame');?></b></td>
					<td><b><?php echo $lng->getTrn('matches/report/tv');?></b></td>
				</tr>

				<tr><td class='seperator' colspan='<?php echo $CP;?>'></td></tr>
				<?php
				foreach (array(1,2) as $N) {
					echo "<tr>\n";
					echo "<td>".${"teamUrl$N"}."</td>\n";
					echo "<td><input type='text' onChange='numError(this);' name='result$N' value='".((int) $m->{"team${N}_score"})."' size='1' maxlength='2' $DIS></td>\n";
					echo "<td><input type='text' onChange='numErrorAllowNegative(this);' name='inc$N' value='".(((int) $m->{"income$N"})/1000)."' size='4' maxlength='4' $DIS>k</td>\n";
					echo "<td>";
					foreach (array('1' => 'green', '0' => 'blue', '-1' => 'red') as $Nff => $color) {
						echo "<input $DIS type='radio' name='ff$N' value='$Nff' ".(($m->{"ffactor$N"} == (int) $Nff) ? 'CHECKED' : '')."><font color='$color'><b>$Nff</b></font>";
					}
					echo "</td>\n";
					echo "<td><input type='text' onChange='numError(this);' name='smp$N' value='".($m->{"smp$N"})."' size='1' maxlength='2' $DIS>".$lng->getTrn('matches/report/pts')."</td>\n";
					if ($rules['major_win_pts'] > 0 || $rules['major_beat_pts'] > 0 || $rules['clean_sheet_pts'] > 0) {
						echo "<td>".$m->{"bonus$N"}." bonus points</td>\n";
					}
					echo "<td><input type='text' onChange='numError(this);' name='tcas$N' value='".($m->{"tcas$N"})."' size='1' maxlength='2' $DIS></td>\n";
					echo "<td><input type='text' onChange='numError(this);' name='fame$N' value='".($m->{"fame$N"})."' size='1' maxlength='2' $DIS></td>\n";
					echo "<td><input type='text' onChange='numError(this);' name='tv$N' value='".($m->is_played ? $m->{"tv$N"}/1000 : ${"team$N"}->value/1000)."' size='4' maxlength='10' $DIS>k</td>\n";
					echo "</tr>\n";
				}
				?>
			</table>
			</div>

			<?php
			$playerFields = array_merge($T_MOUT_REL, $T_MOUT_ACH, $T_MOUT_INJ, $T_MOUT_HAT);
			// Ageing isn't part of the current ruleset, so its column is hidden for every match, not just Sevens.
			unset($playerFields['agn']);
			if ($is_sevens) {
				foreach (array('cp','td','intcpt','bh','si','ki') as $hf) {
					unset($playerFields[$hf]);
				}
			}
			$CPP = count($playerFields);
			if ($is_sevens == true) {
				echo "<br><br><tr><td colspan=$CPP><b><i>".$lng->getTrn('matches/sevens/instructionshead')."</i></b><br>\n";
				echo $lng->getTrn('matches/sevens/instructionstext');
				echo "</td></tr>\n";
				}
			foreach (array(1 => $team1, 2 => $team2) as $id => $t) {
				// Hatred is usually gained against whoever's actually on the other side of the pitch, so build the
				// filtered option list once per team from the OPPONENT's roster + any Star Players they've hired for
				// this match (see _hatredKeywordOptions()) — used for every one of this team's own player rows below.
				$opponent  = ($id == 1) ? $team2 : $team1;
				$hatOptions = self::_hatredKeywordOptions($opponent, $m);
				// Hatred can also be gained when injured by a TEAM-MATE (eg. Throw Team-mate, Animal Savagery), so this team's
				// own keywords (roster + its hired Stars) are offered too, in a separate "Self Injured" group below the opponent's.
				// array_diff_key() drops NONE and any keyword the opponent list already offers, so no value appears twice.
				$hatSelfOptions = array_diff_key(self::_hatredKeywordOptions($t, $m), $hatOptions);
				?>
				<div class='tableResponsive'>
				<table class='common' data-team='<?php echo $id;?>'>
				<tr><td class='seperator' colspan='<?php echo $CPP;?>'></td></tr>
				<tr class='commonhead'><td colspan='<?php echo $CPP;?>'>
					<b><a href="<?php echo urlcompile(T_URL_PROFILE,T_OBJ_TEAM,$t->team_id,false,false);?>"><?php echo htmlspecialchars($t->name);?></a> <?php echo $lng->getTrn('matches/report/report');?></b>
				</td></tr>
				<tr><td class='seperator' colspan='<?php echo $CPP;?>'></td></tr>
				<?php
				echo "<tr>\n";
				foreach (array_values($playerFields) as $f) {
				   // We need to translate table headers
				   switch(strtolower(str_replace(' ', '', $f)))
				   {
					   case 'name': $header_text = $lng->getTrn('common/name'); break;
					   case 'mvp': $header_text = $is_sevens ? 'Draft Payoff' : $lng->getTrn('matches/report/mvp'); break;
					   case 'cp': $header_text = $lng->getTrn('matches/report/cp'); break;
					   case 'bh': $header_text = $lng->getTrn('matches/report/bh'); break;
					   case 'si': $header_text = $lng->getTrn('matches/report/si'); break;
					   case 'ki': $header_text = $lng->getTrn('matches/report/ki'); break;
					   case 'ir1d1': $header_text = $lng->getTrn('matches/report/ir1')." D1"; break;
					   case 'ir1d2': $header_text = $lng->getTrn('matches/report/ir1')." D2"; break;
					   case 'ir2d1': $header_text = $lng->getTrn('matches/report/ir2')." D1"; break;
					   case 'ir2d2': $header_text = $lng->getTrn('matches/report/ir2')." D2"; break;
					   case 'ir3d1': $header_text = $lng->getTrn('matches/report/ir3')." D1"; break;
					   case 'ir3d2': $header_text = $lng->getTrn('matches/report/ir3')." D2"; break;
					   case 'inj': $header_text = $lng->getTrn('matches/report/inj'); break;
					   case 'ageing': $header_text = $lng->getTrn('matches/report/ageing'); break;
					   case 'hatred': $header_text = $lng->getTrn('matches/report/hatred'); break;
					   default: $header_text = $f;
					 }
					 echo "<td><i>$header_text</i></td>\n";
				}
				echo "</tr>\n";

				$NORMSTAT = true; // only normal player statuses
				foreach ($t->getPlayers() as $p) {

					if (!self::player_validation($p, $m))
						continue;

					// Fetch player data from match
					$status = $p->getStatus($m->match_id);
					$mdat   = $m->getPlayerEntry($p->player_id);

					// Print player row
					// NOTE: no RETIRED case here - Match::player_validation() already excludes a retired
					// player from this loop entirely for any match played after their retirement (and
					// getPlayerStatus() no longer reports RETIRED for a match at/before it), so $status is
					// never RETIRED for a player reaching this point.
					if ($p->is_journeyman_used && !$m->is_played)   {$bgcolor = COLOR_HTML_JOURNEY_USED;    $NORMSTAT = false;}
					elseif ($p->is_journeyman)                      {$bgcolor = COLOR_HTML_JOURNEY;         $NORMSTAT = false;}
					elseif ($status == MNG)                         {$bgcolor = COLOR_HTML_MNG;             $NORMSTAT = false;}
					elseif ($p->mayHaveNewSkill())                  {$bgcolor = COLOR_HTML_NEWSKILL;        $NORMSTAT = false;}
					else {$bgcolor = false;}
					self::_print_player_row($p->player_id, '<a href="index.php?section=objhandler&type=1&obj=1&obj_id='.$p->player_id.'">'.htmlspecialchars($p->name).'</a>', $p->nr, $lng->getTrn('position/'.strtolower($lng->FilterPosition($p->position))).(($status == MNG) ? '&nbsp;[MNG]' : ''),$bgcolor, $mdat, $DIS || ($status == MNG),$is_sevens, $p->numberOfAchSkill(), $p->value, $hatOptions, $hatSelfOptions);
				}
				echo "</table>\n";
				echo "<br>\n";
				if (!$NORMSTAT) {
				?>
					<div class="tableResponsive">
						<table class="text">
							<tr>
								<td style="width: 100%;"></td>
								<?php
									if (1) {
										?>
										<td style="background-color: <?php echo COLOR_HTML_MNG;     ?>;"><font color='black'><b>&nbsp;MNG&nbsp;</b></font></td>
										<td style="background-color: <?php echo COLOR_HTML_JOURNEY; ?>;"><font color='black'><b>&nbsp;Journeyman&nbsp;</b></font></td>
										<td style="background-color: <?php echo COLOR_HTML_JOURNEY_USED; ?>;"><font color='black'><b>&nbsp;Used&nbsp;journeyman&nbsp;</b></font></td>
										<td style="background-color: <?php echo COLOR_HTML_NEWSKILL;?>;"><font color='black'><b>&nbsp;New&nbsp;skill&nbsp;available&nbsp;</b></font></td>
										<?php
									}
								?>
							</tr>
						</table>
					</div>
				<?php
				}

				// Add raised zombies
				global $racesHasNecromancer;
				if (in_array($t->f_race_id, $racesHasNecromancer)) {
					echo "<hr style='width:200px;float:left;'><br>
					<b>Raised Zombie?:</b> <input type='checkbox' name='t${id}zombie' value='1' onclick='slideToggleFast(\"t${id}zombie\");'><br>\n";
					echo "<div id='t${id}zombie' style='display:none;'>\n";
					echo "<div class='tableResponsive'>\n";
					echo "<table class='common' data-team='$id'>\n";
					self::_print_player_row("t${id}zombie", 'Raised Zombie', '&mdash;', 'Zombie Lineman', false, array(), $DIS, $is_sevens, 0, 0, $hatOptions, $hatSelfOptions);
					echo "</table>\n";
					echo "</div>\n";
					echo "</div>\n";
				}
				// Add raised skeletons
				global $racesHasSkelemancer;
				if (in_array($t->f_race_id, $racesHasSkelemancer)) {
					echo "<hr style='width:200px;float:left;'><br>
					<b>Raised Skeleton?:</b> <input type='checkbox' name='t${id}skeleton' value='1' onclick='slideToggleFast(\"t${id}skeleton\");'><br>\n";
					echo "<div id='t${id}skeleton' style='display:none;'>\n";
					echo "<div class='tableResponsive'>\n";
					echo "<table class='common' data-team='$id'>\n";
					self::_print_player_row("t${id}skeleton", 'Raised skeleton', '&mdash;', 'Skeleton Lineman', false, array(), $DIS, $is_sevens, 0, 0, $hatOptions, $hatSelfOptions);
					echo "</table>\n";
					echo "</div>\n";
					echo "</div>\n";
				}
				// Add raised rotters
				global $racesMayRaiseRotters;
				if (in_array($t->f_race_id, $racesMayRaiseRotters)) {
					//$maxRotters = 6; # Note there is no real limit for raised rotters.
					echo "<hr style='width:200px;float:left;'><br>
					<b>Raised Rotter?:</b>  <input type='checkbox' name='t${id}rotter' value='1' onclick='slideToggleFast(\"t${id}rotter\");'><br>\n";
					echo "<div id='t${id}rotter' style='display:none;'>\n";
					echo "<div class='tableResponsive'>\n";
					echo "<table class='common' data-team='$id'>\n";
					self::_print_player_row("t${id}rotter", "Raised Rotter Journeyman", '&mdash;', 'Rotter Lineman', false, array(), $DIS, $is_sevens, 0, 0, $hatOptions, $hatSelfOptions);
					echo "</table></div>\n";
					echo "</div>\n";	
				}
				// Add summoned thrall
				global $racesMayRaiseThrall;
				if (in_array($t->f_race_id, $racesMayRaiseThrall)) {
					echo "<hr style='width:200px;float:left;'><br>
					<b>Summoned Thrall?:</b>  <input type='checkbox' name='t${id}thrall' value='1' onclick='slideToggleFast(\"t${id}thrall\");'><br>\n";
					echo "<div id='t${id}thrall' style='display:none;'>\n";
					echo "<div class='tableResponsive'>\n";
					echo "<table class='common' data-team='$id'>\n";
					self::_print_player_row("t${id}thrall", "Summoned Thrall", '&mdash;', 'Thrall Lineman', false, array(), $DIS, $is_sevens, 0, 0, $hatOptions, $hatSelfOptions);
					echo "</table></div>\n";
					echo "</div>\n";	
				}
				?>

				<div class='tableResponsive'>
				<table style='border-spacing: 0px 10px;'>
					<tr><td align="left" valign="top">
						<b>Star Players</b>:
						<input type='button' id="addStarsBtn_<?php echo $id;?>" value="<?php echo $lng->getTrn('common/add');?>"
						onClick="stars = document.getElementById('stars_<?php echo $id;?>'); addStarMerc(<?php echo $id;?>, stars.options[stars.selectedIndex].value);" <?php echo $DIS; ?>>
						<select id="stars_<?php echo $id;?>" <?php echo $DIS; ?>>
							<?php
							if (strlen($t->getLeaguechosen()) == 0) {
								$teamdefrules = explode(",", $t->getLeagueoptions());
							} else {
								$teamdefrules = explode(",", $t->getLeaguechosen());
							}
							$teamdfavrule  = explode(",", $t->getFavrulechosen());
							$teamdspecrule = explode(",", $t->getTeamrules());
							$allteamrules  = array_merge($teamdefrules, $teamdfavrule, $teamdspecrule);

							foreach ($stars as $s => $d) {
								// Filter banned stars
								if (isset($rules['banned_stars']) && !empty($rules['banned_stars'])) {
									$bannedStarsArray = is_array($rules['banned_stars']) ? $rules['banned_stars'] : explode(',', $rules['banned_stars']);
									if (in_array($d['id'], $bannedStarsArray)) continue;
								}
								// Filter megastars
								if (!($rules['megastars'] == 0 || ($d['megastar'] == 0 && $rules['megastars'] == 1))) continue;
								// Filter by team special rules
								$starcanplay = array_intersect($d['teamrules'], $allteamrules);
								if (empty($starcanplay)) continue;

								echo "<option value='$d[id]'>$s</option>\n";
							}
							?>
						</select>
					</td></tr>
					<tr><td align="left" valign="top">
						<b>Mercenaries</b>: <input type='button' id="addMercsBtn_<?php echo $id;?>" value="<?php echo $lng->getTrn('common/add');?>" onClick="addStarMerc(<?php echo "$id, ".ID_MERCS;?>);" <?php echo $DIS; ?>>
					</td></tr>
				</table>
				</div>

				<div class='tableResponsive'>
				<table class='common' id='<?php echo "starsmercs_$id";?>'>
				</table>
				</div>
				<?php
			}
			?>
			<div class='tableResponsive'>
			<table class='common'>
				<tr><td class='seperator' colspan='13'></td></tr>
				<tr class='commonhead'><td colspan='13'><b><?php echo $lng->getTrn('matches/report/summary');?></b></td></tr>
				<tr><td colspan='13'><textarea name='summary' rows='10' cols='100' <?php echo $DIS . ">" . htmlspecialchars($m->getText(), ENT_QUOTES); /* Security: was echoed raw - a </textarea><script> payload in a match summary fired for anyone who viewed the match. */ ?></textarea></td></tr>
			</table>
			</div>
			<br>
			<?php
            // Determine whether to show the Discord post checkbox.
            $showDiscordCheckbox = false;
            if (!empty($rules['discord_webhook_url'])) {
                if ($IS_LOCAL_ADMIN) {
                    $showDiscordCheckbox = true;
                } elseif (
                    $rules['discord_post_permission'] == 'coaches'
                    && is_object($coach)
                    && ($coach->coach_id == $team1->owned_by_coach_id
                        || $coach->coach_id == $team2->owned_by_coach_id)
                ) {
                    $showDiscordCheckbox = true;
                }
            }
            ?>
            <center>
                <?php if ($showDiscordCheckbox): ?>
                <label>
                    <input type="checkbox" name="discord_post" value="1">
                    Post result to Discord
                </label>
                <br><br>
                <?php endif; ?>
                <input type="submit" name='button'
                       value="<?php echo $lng->getTrn('common/save');?>"
                       <?php echo $DIS; ?>>
                <?php if ($USED_JOURNEYMAN_PRESENT) {
                    echo "<br><br><b>"
                        .$lng->getTrn('matches/report/usedjourney')
                        ."</b>";
                } ?>
            </center>
		</form>
		<br><br>
		<?php

		/*
			Now, we call javascript routine(s) to fill out stars and mercs rows, if such entries exist in database.
		*/

		$i = 0; // Counter. Used to pass PHP-data to Javascript.
		foreach (array(1 => $team1->team_id, 2 => $team2->team_id) as $id => $t) {
			foreach (Star::getStars(STATS_TEAM, $t, STATS_MATCH, $m->match_id) as $s) {
				echo "<script language='JavaScript' type='text/javascript'>\n";
				echo "var mdat$i = [];\n";
				$mdat = $s->getStats(T_NODE_MATCH,$m->match_id);
				foreach (array_keys($T_MOUT_ACH) as $f) {
					echo "mdat${i}['$f'] = ".$mdat[$f].";\n";
				}
				echo "existingStarMerc($id, $s->star_id, mdat$i);\n";
				echo "</script>\n";
				$i++;
			}
			foreach (Mercenary::getMercsHiredByTeam($t, $m->match_id) as $merc) {
				echo "<script language='JavaScript' type='text/javascript'>\n";
				echo "var mdat$i = [];\n";
				foreach (array_merge(array_keys($T_MOUT_ACH), array('skills')) as $f) {
					echo "mdat${i}['$f'] = ".$merc->$f.";\n";
				}
				echo "existingStarMerc($id, ".ID_MERCS.", mdat$i);\n";
				echo "</script>\n";
				$i++;
			}
		}
	}

	protected static function _hatredKeywordOptions($opponent, $m) {
		/*
			Builds the Hatred dropdown's option list for players on the team FACING $opponent in match $m: just
			"NONE" plus whichever non-positional (race/creature-type) keywords are actually present on $opponent's
			side for this match — that team's current roster, plus any Star Players they've hired for this specific
			match. Mercenaries are deliberately not considered here: a hired mercenary is drawn from the team's own
			standard roster, so its keywords are already covered by the roster loop below (per Val).

			Positional keywords (Blitzer, Lineman, etc.) are excluded by only keeping ids that exist in $T_HATS,
			which never lists them in the first place.
		*/
		global $T_HATS, $playerkeywordsarray, $stars;
		$present = array();
		foreach ($opponent->getPlayers() as $op) {
			if (!self::player_validation($op, $m)) {
				continue;
			}
			foreach ((array) $op->keywords as $kw) {
				$present[(int) $kw] = true;
			}
		}
		foreach (Star::getStars(STATS_TEAM, $opponent->team_id, STATS_MATCH, $m->match_id) as $s) {
			foreach ($stars as $starDef) {
				if ($starDef['id'] == $s->star_id && isset($starDef['keyword'])) {
					foreach ($starDef['keyword'] as $kw) {
						$present[(int) $kw] = true;
					}
					break;
				}
			}
		}
		$opts = array(99 => $T_HATS[99]); // "NONE" is always selectable, eg. to clear a previous mistaken choice.
		foreach (array_keys($playerkeywordsarray['K']) as $kid) {
			if (isset($present[$kid]) && isset($T_HATS[$kid])) {
				$opts[$kid] = $T_HATS[$kid];
			}
		}
		return $opts;
	}

	protected static function _print_player_row($FS, $name, $nr, $pos, $bgcolor, $mdat, $DISABLE, $is_sevens, $skillno, $value = 0, $hatOptions = null, $hatSelfOptions = array()) {
		global $T_MOUT_REL, $T_MOUT_ACH, $T_MOUT_IR, $T_MOUT_INJ, $T_MOUT_HAT, $DEA;
		$DIS = ($DISABLE) ? 'DISABLED' : '';
		echo "<tr".(($bgcolor) ? " style='background-color: $bgcolor;'" : '').">\n";
		echo "<td>$nr</td>\n";
		echo "<td>$name</td>\n";
		if ($is_sevens == true) {
			$valueTxt = ' ('.($value/1000).'k)';
			$costs = Team_HTMLOUT::_sppCostTable();
			$n = min($skillno, 5);
			$c = $costs[$n];
			echo "<td>$pos - Next Skill {$c[1]}/{$c[2]} SPP$valueTxt</td>\n";
		} else {
		echo "<td>$pos</td>\n";
		}
		// MVP
		echo "<!-- Following HTML from ./lib/class_match_htmlout.php _print_player_row -->";
		//echo "<td><input $DIS type='checkbox' name='mvp_$FS' value='1'>\n";
		echo "<td><input $DIS type='checkbox' name='mvp_$FS' value='1' ".((isset($mdat['mvp']) && $mdat['mvp'] == 1) ? 'CHECKED' : '').">".($is_sevens ? ' '.($value/1000).'k' : '')."\n";
		//echo "<td><select $DIS name='mvp_$FS'>";
		//foreach (range(0,1) as $n) {echo "<option value='$n' ".((isset($mdat['mvp']) && $mdat['mvp'] == $n) ? 'SELECTED' : '').">$n</option>";}
		//echo "</select>\n";
		// Rest of ACH.
		foreach (array_diff(array_keys($T_MOUT_ACH), array('mvp')) as $f) {
			if ($is_sevens && in_array($f, array('cp','td','intcpt','bh','si','ki'))) {
				continue;
			}
			echo "<td><input $DIS type='text' onChange='numError(this);' size='1' maxlength='2' name='${f}_$FS' value='".(isset($mdat[$f]) ? $mdat[$f] : 0)."'></td>\n";
		}
		//foreach (array_keys($T_MOUT_IR) as $irl) {
		//	echo "<select name='${irl}_$FS' $DIS>";
		//	foreach (range(0,6) as $N) {
		//		echo "<option value='$N' ".((isset($mdat[$irl]) && $mdat[$irl] == $N) ? 'SELECTED' : '').">$N</option>";
		//	}
		//	echo "</select>\n";
		//}
		global $T_INJS;
		$T_INJS_AGN = array_diff_key($T_INJS, array(MNG => null, DEAD => null));
		$T_INJS_MAIN = $is_sevens ? array_intersect_key($T_INJS, array(NONE => null, MNG => null, DEAD => null)) : $T_INJS;
		foreach (array_combine(array_keys($T_MOUT_INJ), array($T_INJS_MAIN, $T_INJS_AGN)) as $f => $opts) {
			// Ageing isn't part of the current ruleset, so its column is hidden for every match, not just Sevens.
			if ($f == 'agn') {
				continue;
			}
			// The main "inj" select drives bbSyncHatredEnabled() below, which greys the Hatred select out again whenever
			// it's changed back to a non-injury result.
			$injOnchange = ($f == 'inj') ? " onchange='bbSyncHatredEnabled(this);'" : '';
			echo "<td><select name='${f}_$FS' $DIS$injOnchange>";
			$DISABLE = true;
			foreach ($opts as $status => $name) {
				// BUGFIX: was comparing against the string 'RETIRE' (a typo for the RETIRED
				// constant, which is 0). In PHP 5.6 this "worked" only by accident, because a
				// non-numeric string compared to an int is coerced to 0 first, so 0 == 'RETIRE'
				// happened to be true. PHP 8 removed that coercion, so this would silently stop
				// skipping the RETIRED option (letting a match report mark a player's injury
				// result as "RETIRED", which should never be selectable here). Comparing to the
				// actual constant works correctly on both.
				if ($status == RETIRED)
					continue;
				echo "<option value='$status' ".((isset($mdat[$f]) && $mdat[$f] == $status) ? 'SELECTED' : '').">$name</option>";
				$DISABLE = false;
			}
			echo "</select></td>\n";
		}

		global $T_HATS;
		// Hatred can only ever be gained from an injury, so grey the select out unless "inj" is currently something other
		// than NONE or DEAD (a dead player didn't live to hate anyone). $hatOptions (built by _hatredKeywordOptions()) is
		// also pre-filtered to only the keywords actually present on the opposing side for this match; NONE (99) is
		// always kept so a coach can clear a previous selection. Falls back to the full, unfiltered list if a caller
		// hasn't been updated to pass $hatOptions (eg. a future call site) so nothing silently breaks.
		$hatOptions = is_array($hatOptions) ? $hatOptions : $T_HATS;
		$hasQualifyingInjury = isset($mdat['inj']) && !in_array($mdat['inj'], array(NONE, DEAD));
		$hatDIS = ($DISABLE || !$hasQualifyingInjury) ? 'DISABLED' : '';
		global $lng;
		$selfLabel = htmlspecialchars($lng->getTrn('matches/report/hatredselfinjured'), ENT_QUOTES);
		foreach (array($hatOptions) as $id => $hatred) {
			// data-self-label lets misc_functions.js create the "Self Injured" group itself when a Star is added client-side.
			echo "<td><select name='hat_$FS' $hatDIS data-self-label='$selfLabel'>";
			foreach ($hatred as $id => $hatred) {
				echo "<option value='$id' ".((isset($mdat['hat']) && $mdat['hat'] == $id) ? 'SELECTED' : '').">$hatred</option>";
			}
			if (!empty($hatSelfOptions)) {
				echo "<optgroup label='$selfLabel'>";
				foreach ($hatSelfOptions as $sid => $shatred) {
					echo "<option value='$sid' ".((isset($mdat['hat']) && $mdat['hat'] == $sid) ? 'SELECTED' : '').">$shatred</option>";
				}
				echo "</optgroup>";
			}
			echo "</select></td>\n";
		}
		echo "</tr>\n";
	}

	public static function report_ES($mid, $DIS) {
		global $lng, $ES_fields;
		$ES_grps = array();
		foreach ($ES_fields as $f) {
			if (!in_array($f['group'], $ES_grps)) {
				$ES_grps[] = $f['group'];
			}
		}
		$players = self::report_ES_loadPlayers($mid);
		// Update entries if requested.
		if (!$DIS && isset($_POST['ES_submitted'])) {
			$query = "SELECT tour_id AS 'trid', did, f_lid AS 'lid' FROM matches, tours, divisions WHERE match_id = $mid AND f_tour_id = tour_id AND f_did = did";
			$result = mysql_query($query);
			$NR = mysql_fetch_assoc($result); # Node Relations.
			$m = new Match($mid);
			global $p; # Dirty trick to make $p accessible within create_function() below.
			$status = true;
			foreach ($players as $teamPlayers) {
			foreach ($teamPlayers as $p) {
				$status &= Match::ESentry(
					array(
						'f_pid' => $p['pid'], 'f_tid' => $p['f_tid'], 'f_cid' => $p['f_cid'], 'f_rid' => $p['f_rid'],
						'f_mid' => $mid, 'f_trid' => $NR['trid'], 'f_did' => $NR['did'], 'f_lid' => $NR['lid']
					),
					array_combine(array_keys($ES_fields), array_map(create_function('$f', 'global $p; return (int) $_POST["${f}_$p[pid]"];'), array_keys($ES_fields)))
				);
			}
			}
			status($status);
			$m->finalizeMatchSubmit(); // Run MySQL triggers
			$players = self::report_ES_loadPlayers($mid); # Reload!
		}

		// Create form
		title('ES submission');
		echo "<!-- Following HTML from ./lib/class_match_htmlout.php report_ES -->";
		echo "<center><a href='index.php?section=matches&amp;type=report&amp;mid=$mid'>".$lng->getTrn('common/back')."</a></center>\n";
		HTMLOUT::helpBox('<b>Field explanations</b><br><div class="tableResponsive"><table>'.implode("\n", array_map(create_function('$f,$def', 'return "<tr><td>$f</td><td>$def[desc]</td></tr>";'), array_keys($ES_fields), array_values($ES_fields))).'</table></div>', '<b>'.$lng->getTrn('common/needhelp').'</b>');
		echo "<form method='POST'>\n";
		foreach ($players as $teamPlayers) {
			echo "<br>\n";
			echo "<div class='tableResponsive'>\n";
			echo "<table style='font-size: small;'>\n";
			$COLSPAN = count($teamPlayers)+1; # +1 for field desc.
			$tid = $teamPlayers[0]['f_tid'];
			echo "<tr><td colspan='$COLSPAN'><b><a name='thead$tid'>".get_alt_col('teams', 'team_id', $tid, 'name')."</a></b></td></tr>";
			echo "<tr><td colspan='$COLSPAN'>Player number references:</td></tr>";
			echo implode('', array_map(create_function('$p', 'return "<tr><td colspan=\''.$COLSPAN.'\'>#$p[nr] $p[name]</td></tr>";'), $teamPlayers));
			echo "<tr><td colspan='$COLSPAN'>GOTO anchor ".implode(', ', array_map(create_function('$anc', 'return "<a href=\'#'.$tid.'$anc\'>$anc</a>";'), $ES_grps))."</td></tr>";
			$grp = null;
			foreach ($ES_fields as $f => $def) {
				if ($def['group'] != $grp) {
					$grp = $def['group'];
					echo "<tr><td colspan='$COLSPAN'>&nbsp;</td></tr>";
					echo "<tr style='font-style: italic;'><td><a name='$tid$grp'>$grp</a>&nbsp;|&nbsp;<a href='#thead$tid'>GOTO team head</a></td>".implode('', array_map(create_function('$p', 'return "<td>#$p[nr]</td>";'), $teamPlayers))."</tr>";
					echo "<tr><td colspan='$COLSPAN'><hr></td></tr>";
				}
				echo "<tr><td>$f</td>".implode('', array_map(
					create_function('$p', 'return "<td><input '.(($DIS) ? 'DISABLED' : '').' size=\'2\' maxlength=\'4\' name=\''.$f.'_$p[pid]\' value=\'".(($p[\''.$f.'\']) ? (int) $p[\''.$f.'\'] : 0)."\'></td>";'), $teamPlayers
				))."</tr>\n";
			}
			echo "</table>\n";
			echo "</div>\n";
		}
		echo "<br><br><input type='submit' name='submit' value='".$lng->getTrn('common/submit')."'>\n";
		echo "<input type='hidden' name='ES_submitted' value='1'>\n";
		echo "</form>\n";
	}

	protected static function report_ES_loadPlayers($mid) {
		global $ES_fields;
		$query = "SELECT
				players.player_id AS 'pid', players.owned_by_team_id AS 'f_tid', players.f_cid AS 'f_cid', players.f_rid AS 'f_rid',
				players.name AS 'name', players.nr AS 'nr',
				".implode(',', array_keys($ES_fields))."
			FROM matches, match_data, players LEFT JOIN match_data_es ON (match_data_es.f_mid = $mid AND players.player_id = match_data_es.f_pid)
			WHERE
				matches.match_id = $mid AND matches.match_id = match_data.f_match_id AND match_data.f_player_id = players.player_id AND (owned_by_team_id = team1_id OR owned_by_team_id = team2_id)
			ORDER BY f_tid ASC, nr ASC";
		$result = mysql_query($query);
		$players = array();
		while ($p = mysql_fetch_assoc($result)) {
			$players[$p['f_tid']][] = $p;
		}
		return $players;
	}
	
	 /**
     * Build a human-readable injury summary for one team in a match.
     * Returns e.g. "Badly Hurt x2, Serious Injury x1, Dead x1" or "None".
     */
    private static function discordInjurySummary($team_id, $match_id) {
		$tid = (int) $team_id;
		$mid = (int) $match_id;

		$injLabels = array(
			2 => 'Miss Next Game',
			3 => 'Niggling Injury',
			4 => 'Movement',
			5 => 'Armour',
			6 => 'Agility',
			7 => 'Strength',
			8 => 'Passing',
			9 => 'Dead',
		);

		$result = mysql_query(
			"SELECT md.inj
			 FROM match_data md
			 INNER JOIN players p ON md.f_player_id = p.player_id
			 WHERE md.f_match_id = $mid
			 AND p.owned_by_team_id = $tid
			 AND md.inj != 1"
		);

		if (!$result) return 'None';

		$counts = array();
		while ($row = mysql_fetch_assoc($result)) {
			$inj = $row['inj'];
			if (isset($injLabels[$inj])) {
				$label = $injLabels[$inj];
				$counts[$label] = isset($counts[$label])
					? $counts[$label] + 1 : 1;
			}
		}

		if (empty($counts)) return 'None';

		$parts = array();
		foreach ($counts as $label => $count) {
			$parts[] = ($count > 1) ? "$label x$count" : $label;
		}
		return implode(', ', $parts);
	}
    /**
     * Build the Discord embed fields array for one team.
     */
    private static function discordTeamFields(
            $teamObj, $coachName, $score, $cas, $injSummary) {
        return array(
            array('name' => 'Race',
                  'value' => $teamObj->f_rname,       'inline' => false),
            array('name' => 'Coach',
                  'value' => $coachName,              'inline' => false),
            array('name' => 'TV',
                  'value' => ($teamObj->value / 1000) . 'k', 'inline' => true),
            array('name' => 'Score (TDs)',
                  'value' => (string) $score,         'inline' => true),
            array('name' => 'CAS caused',
                  'value' => (string) $cas,           'inline' => true),
            array('name' => 'Injuries suffered',
                  'value' => $injSummary,             'inline' => false),
        );
    }

	public static function userSched() {
		global $lng, $coach, $settings, $leagues,$divisions,$tours;
		if (!is_object($coach)){
			status(false, "You must be logged in to schedule games");
			return;
		}
		if (isset($_POST['creategame'])) {
			// Test input
			$trid     = (int) $_POST['trid'];
			$round    = (int) $_POST['round'];
			$own_team = (int) $_POST['own_team'];
			$errmsg = '';
			// Logged in coach has access to the tour?
			if (!in_array($trid, array_keys($tours))) {
				// BUGFIX: $trid is (by definition, since we're in this branch) NOT a key of
				// $tours, so $tours[$trid] was always undefined here - the error message could
				// never actually show the tournament name (just an undefined-index warning and a
				// blank). Look the name up directly instead, the same way the team name is looked
				// up two lines below.
				$errmsg = 'You do not have access to the tournament '.get_alt_col('tours', 'tour_id', $trid, 'name');
			}
			// Is the team is really owned by the logged in coach?
			if ($coach->coach_id != get_alt_col('teams', 'team_id', $own_team, 'owned_by_coach_id')) {
				$errmsg = 'The team '.get_alt_col('teams', 'team_id', $own_team, 'name').' is not owned by you';
			}
			// Create match
			if (!$errmsg) {
				list($exitStatus, $mid) = Match::create(array(
					'team1_id'  => $own_team,
					'team2_id'  => get_alt_col('teams', 'name', $_POST['opposing_team_autocomplete'], 'team_id'),
					'round'     => $round,
					'f_tour_id' => $trid,
				));
				$backFromMatchLink = "index.php?section=matches&amp;type=report&amp;mid=$mid";
				status(!$exitStatus, 
					$exitStatus 
						? Match::$T_CREATE_ERROR_MSGS[$exitStatus] 
						: "<a href='$backFromMatchLink'>Click here</a> to open the match report");
				if (!$exitStatus) {
					echo "<br>";
				}
			} else {
				status(false, $errmsg);
			}
		}
		$trid  = (isset($_GET['trid']) && is_numeric($_GET['trid'])) ? (int) $_GET['trid'] : 0;
		$lid   = $trid ? get_parent_id(T_NODE_TOURNAMENT, $trid, T_NODE_LEAGUE) : false;
		$lname = $lid ? get_parent_name(T_NODE_TOURNAMENT, $trid, T_NODE_LEAGUE) : '- N/A -';
		$did   = ($trid && get_alt_col('leagues', 'lid', $lid, 'tie_teams') == 1) ? get_parent_id(T_NODE_TOURNAMENT, $trid, T_NODE_DIVISION) : false;
		$dname = $did ? get_parent_name(T_NODE_TOURNAMENT, $trid, T_NODE_DIVISION) : false;
		$_DISABLED = (!$trid) ? 'DISABLED' : '';
		title($lng->getTrn('menu/matches_menu/usersched'));
		$LOCK_FORMS = false;
		?>
		<!-- Following HTML from ./lib/class_match_htmlout.php userSched -->
		<div class='boxCommon'>
			<h3 class='boxTitle<?php echo T_HTMLBOX_MATCH;?>'><?php echo $lng->getTrn('menu/matches_menu/usersched');?></h3>
			<div class='boxBody'>
				<form method="POST" id="usersched">
					<?php 
					echo "In tournament "; 
					echo HTMLOUT::nodeList(T_NODE_TOURNAMENT,'trid',array(T_NODE_TOURNAMENT => array('locked' => 0, 'type' => TT_FFA, 'allow_sched' => 1)), array(), array('sel_id' => $trid, 'extra_tags' => array('onChange="document.location.href = \'' . getFormAction('?section=matches&type=usersched') . '&trid=\' + $(this).val();"' ), 'init_option' => '<option value="0">- '.$lng->getTrn('matches/usersched/selecttour')." -</option>\n"));
					echo ' as ';
					echo '<select name="round" id="round" '.$_DISABLED.'>';
					$T_ROUNDS = Match::getRounds();
					foreach ($T_ROUNDS as $r => $d) {
						echo "<option value='$r' ".(($r == 1) ? 'SELECTED' : '').">".$d."</option>\n";
					}
					?>
					</select>
					<br><br>
					Your team
					<?php
					$teams = array();
					foreach ($coach->getTeams($lid, $did, array('sortby' => 'team_id DESC')) as $t) {
						if (!$t->rdy || $t->is_retired)
							continue;
						$teams[] = $t;
					}
					?>
					<select name='own_team' id='own_team' <?php echo $_DISABLED;?>>
						<?php
						echo "<optgroup class='leagues' label='".htmlspecialchars($lname)."'>\n";
						if ($dname) {
							echo "<optgroup class='divisions' label='&nbsp;&nbsp;".htmlspecialchars($dname)."'>\n";
						}
						foreach ($teams as $t) {
							echo "<option style='background-color: white; margin-left: -1em;' value='$t->team_id'>&nbsp;&nbsp;&nbsp;".htmlspecialchars($t->name)."</option>\n";
						}
						?>
					</select>
					&nbsp;
					VS.
					<input type="text" id='opposing_team_autoselect' name="opposing_team_autocomplete" size="30" maxlength="50" <?php echo $_DISABLED;?>>
					<script>
						$(document).ready(function(){
							var options, b;

							options = {
								minChars:2,
								serviceUrl:'handler.php?type=autocomplete&obj=<?php echo T_OBJ_TEAM;?>&trid=<?php echo $trid; ?>',
							};
							b = $('#opposing_team_autoselect').autocomplete(options);
						});
					</script>
					<br><br><br>
					<input type="submit" name="creategame" value="<?php echo $lng->getTrn('menu/matches_menu/usersched');?>" <?php if (empty($teams) || $_DISABLED) echo 'DISABLED';?>>
				</form>
			</div>
		</div>
		<?php
	}
}