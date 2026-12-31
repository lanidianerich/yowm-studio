<?php
/**
 * Automated Cohort Schedule & Holiday Watch for YOWM Classroom.
 *
 * Calculates the full annual YOWM rhythm from one anchor date (defaulting to
 * the 2nd Saturday in March for the cohort's year, with an optional per-cohort
 * override), matches lessons dynamically so released lessons become clickable
 * links, includes the Saturday-submission scene critique timeline, and flags
 * major US holidays landing on or near any live-session Saturday for admins.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class YOWM_Schedule {

	const MODULES = array(
		array(
			'key'         => 'mindset',
			'label'       => 'Mindset',
			'weeks'       => 4,
			'week_offset' => 0,
			'has_lessons' => true,
		),
		array(
			'key'         => 'discovery',
			'label'       => 'Discovery',
			'weeks'       => 6,
			'week_offset' => 6,
			'has_lessons' => true,
		),
		array(
			'key'         => 'drafting',
			'label'       => 'Drafting',
			'weeks'       => 12,
			'week_offset' => 14,
			'has_lessons' => false,
		),
		array(
			'key'         => 'craft',
			'label'       => 'Craft + Revision',
			'weeks'       => 6,
			'week_offset' => 28,
			'has_lessons' => true,
		),
		array(
			'key'         => 'next_chapter',
			'label'       => 'The Next Chapter',
			'weeks'       => 4,
			'week_offset' => 36,
			'has_lessons' => true,
		),
	);

	/**
	 * Default anchor: the 2nd Saturday in March for the given year.
	 */
	public static function default_anchor( int $year ): DateTimeImmutable {
		$tz    = YOWM_Studio::release_timezone();
		$first = new DateTimeImmutable( sprintf( '%04d-03-01 13:00:00', $year ), $tz );
		$dow   = (int) $first->format( 'N' ); // 1=Mon .. 6=Sat, 7=Sun.
		$delta = ( ( 6 - $dow + 7 ) % 7 ) + 7;
		return $first->modify( '+' . $delta . ' days' );
	}

	/**
	 * Anchor Saturday for a cohort (custom override if set, else 2nd Saturday in March).
	 */
	public static function cohort_anchor( int $cohort_id ): ?DateTimeImmutable {
		$year = YOWM_Studio::cohort_year( $cohort_id );
		if ( ! $year ) {
			return null;
		}

		$override = trim( (string) get_post_meta( $cohort_id, YOWM_Studio::META_SCHEDULE_START, true ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $override ) ) {
			$tz   = YOWM_Studio::release_timezone();
			$date = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $override . ' 13:00:00', $tz );
			if ( $date ) {
				$dow = (int) $date->format( 'N' );
				if ( 7 === $dow ) {
					// Sunday lecture date entered — snap forward to that week's Saturday live session.
					return $date->modify( '+6 days' );
				}
				if ( 6 !== $dow ) {
					$shift = ( 6 - $dow + 7 ) % 7;
					return $date->modify( '+' . $shift . ' days' );
				}
				return $date;
			}
		}

		return self::default_anchor( $year );
	}

	/**
	 * Gregorian Easter Sunday using the Meeus/Jones/Butcher algorithm
	 * (no dependency on PHP's optional calendar extension).
	 */
	public static function easter_sunday( int $year ): DateTimeImmutable {
		$a     = $year % 19;
		$b     = intdiv( $year, 100 );
		$c     = $year % 100;
		$d     = intdiv( $b, 4 );
		$e     = $b % 4;
		$f     = intdiv( $b + 8, 25 );
		$g     = intdiv( $b - $f + 1, 3 );
		$h     = ( 19 * $a + $b - $d - $g + 15 ) % 30;
		$i     = intdiv( $c, 4 );
		$k     = $c % 4;
		$l     = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
		$m     = intdiv( $a + 11 * $h + 22 * $l, 451 );
		$month = intdiv( $h + $l - 7 * $m + 114, 31 );
		$day   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;

		return new DateTimeImmutable( sprintf( '%04d-%02d-%02d 12:00:00', $year, $month, $day ), YOWM_Studio::release_timezone() );
	}

	/**
	 * Major US holidays for a given year (March through December).
	 *
	 * @return array<int, array{name:string, date:DateTimeImmutable}>
	 */
	public static function major_holidays( int $year ): array {
		$tz = YOWM_Studio::release_timezone();

		// Memorial Day: last Monday of May.
		$may_end  = new DateTimeImmutable( sprintf( '%04d-05-31 12:00:00', $year ), $tz );
		$memorial = $may_end->modify( '-' . ( ( (int) $may_end->format( 'N' ) - 1 + 7 ) % 7 ) . ' days' );

		// Labor Day: first Monday of September.
		$sep_start = new DateTimeImmutable( sprintf( '%04d-09-01 12:00:00', $year ), $tz );
		$labor     = $sep_start->modify( '+' . ( ( 1 - (int) $sep_start->format( 'N' ) + 7 ) % 7 ) . ' days' );

		// Thanksgiving: fourth Thursday of November.
		$nov_start    = new DateTimeImmutable( sprintf( '%04d-11-01 12:00:00', $year ), $tz );
		$first_thu    = ( 4 - (int) $nov_start->format( 'N' ) + 7 ) % 7;
		$thanksgiving = $nov_start->modify( '+' . ( $first_thu + 21 ) . ' days' );

		return array(
			array(
				'name' => 'Easter Sunday',
				'date' => self::easter_sunday( $year ),
			),
			array(
				'name' => 'Memorial Day',
				'date' => $memorial,
			),
			array(
				'name' => 'Juneteenth',
				'date' => new DateTimeImmutable( sprintf( '%04d-06-19 12:00:00', $year ), $tz ),
			),
			array(
				'name' => 'Independence Day',
				'date' => new DateTimeImmutable( sprintf( '%04d-07-04 12:00:00', $year ), $tz ),
			),
			array(
				'name' => 'Labor Day',
				'date' => $labor,
			),
			array(
				'name' => 'Halloween',
				'date' => new DateTimeImmutable( sprintf( '%04d-10-31 12:00:00', $year ), $tz ),
			),
			array(
				'name' => 'Thanksgiving',
				'date' => $thanksgiving,
			),
			array(
				'name' => 'Christmas Day',
				'date' => new DateTimeImmutable( sprintf( '%04d-12-25 12:00:00', $year ), $tz ),
			),
		);
	}

	/**
	 * Map a module taxonomy name to one of the five canonical module keys.
	 */
	private static function module_key_from_name( string $name ): string {
		$lower = strtolower( trim( $name ) );
		if ( str_starts_with( $lower, 'mindset' ) ) {
			return 'mindset';
		}
		if ( str_starts_with( $lower, 'discovery' ) ) {
			return 'discovery';
		}
		if ( str_starts_with( $lower, 'drafting' ) ) {
			return 'drafting';
		}
		if ( str_starts_with( $lower, 'craft' ) || str_starts_with( $lower, 'revision' ) ) {
			return 'craft';
		}
		if ( str_starts_with( $lower, 'next chapter' ) || str_starts_with( $lower, 'the next chapter' ) || str_starts_with( $lower, 'next steps' ) ) {
			return 'next_chapter';
		}
		return '';
	}

	/**
	 * Index lessons by module key → 1-based slot index.
	 *
	 * @param WP_Post[] $lessons
	 * @return array<string, array<int, WP_Post>>
	 */
	private static function index_lessons_by_module( array $lessons ): array {
		$grouped = array();
		foreach ( $lessons as $lesson ) {
			$key = self::module_key_from_name( YOWM_Studio::lesson_module_name( $lesson->ID ) );
			if ( ! $key ) {
				continue;
			}
			$grouped[ $key ][] = $lesson;
		}

		$indexed = array();
		foreach ( $grouped as $key => $list ) {
			usort( $list, array( 'YOWM_Studio', 'compare_lessons' ) );
			$slots = array();
			$next  = 1;
			foreach ( $list as $lesson ) {
				$raw_num = trim( (string) get_post_meta( $lesson->ID, YOWM_Studio::META_NUMBER, true ) );
				$slot    = ( '' !== $raw_num && is_numeric( $raw_num ) && (int) $raw_num > 0 ) ? (int) $raw_num : $next;
				while ( isset( $slots[ $slot ] ) ) {
					$slot++;
				}
				$slots[ $slot ] = $lesson;
				$next           = max( $next, $slot + 1 );
			}
			$indexed[ $key ] = $slots;
		}

		return $indexed;
	}

	/**
	 * All published lessons in the library (used only as title fallbacks for
	 * future cohorts whose lessons haven't been assigned yet).
	 *
	 * @return array<string, array<int, WP_Post>>
	 */
	private static function library_lesson_index(): array {
		$all = get_posts(
			array(
				'post_type'      => YOWM_Studio::LESSON,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			)
		);
		return self::index_lessons_by_module( $all );
	}

	/**
	 * Build the full structured schedule data for a cohort.
	 */
	public static function build( int $cohort_id ): ?array {
		$anchor = self::cohort_anchor( $cohort_id );
		$year   = YOWM_Studio::cohort_year( $cohort_id );
		if ( ! $anchor || ! $year ) {
			return null;
		}

		$tz             = YOWM_Studio::release_timezone();
		$now            = current_time( 'timestamp' );
		$cohort_lessons = self::index_lessons_by_module( YOWM_Studio::get_cohort_lessons( $cohort_id ) );
		$library_index  = self::library_lesson_index();

		$holidays = self::major_holidays( (int) $anchor->format( 'Y' ) );
		$next_yr  = (int) $anchor->modify( '+39 weeks' )->format( 'Y' );
		if ( $next_yr !== (int) $anchor->format( 'Y' ) ) {
			$holidays = array_merge( $holidays, self::major_holidays( $next_yr ) );
		}

		$modules       = array();
		$holiday_flags = array();

		foreach ( self::MODULES as $def ) {
			$start_sat = $anchor->modify( '+' . $def['week_offset'] . ' weeks' );
			$end_sat   = $anchor->modify( '+' . ( $def['week_offset'] + $def['weeks'] - 1 ) . ' weeks' );
			$sessions  = array();

			for ( $w = 0; $w < $def['weeks']; $w++ ) {
				$slot     = $w + 1;
				$calc_sat = $start_sat->modify( '+' . $w . ' weeks' );
				$calc_sun = $calc_sat->modify( '-6 days' );

				$assigned = $cohort_lessons[ $def['key'] ][ $slot ] ?? null;
				$fallback = $library_index[ $def['key'] ][ $slot ] ?? null;

				$lecture_date = $calc_sun;
				$session_date = $calc_sat;
				$lesson_url   = '';
				$title        = '';

				if ( $def['has_lessons'] ) {
					if ( $assigned instanceof WP_Post ) {
						$title      = YOWM_Studio::clean_title( $assigned->ID );
						$release_ts = YOWM_Studio::lesson_release_at( $assigned->ID, $cohort_id );
						if ( $release_ts ) {
							$lecture_date = ( new DateTimeImmutable( '@' . $release_ts ) )->setTimezone( $tz );
							$session_date = $lecture_date->modify( '+6 days' );
						}
						// Only link lessons whose release date has actually arrived (matching
						// what students see, even when previewed by an admin).
						if ( 0 === $release_ts || $release_ts <= $now ) {
							$lesson_url = home_url( '/' . $year . '/' . $assigned->post_name . '/' );
						}
					} elseif ( $fallback instanceof WP_Post ) {
						$title = YOWM_Studio::clean_title( $fallback->ID );
					} else {
						$title = $def['label'] . ' Week ' . $slot;
					}
				} else {
					$title = 'Pomodoro co-writing (Week ' . $slot . ')';
				}

				$sessions[] = array(
					'slot'         => $slot,
					'title'        => $title,
					'lecture_date' => $lecture_date,
					'session_date' => $session_date,
					'lesson_url'   => $lesson_url,
					'released'     => '' !== $lesson_url && ( ! $assigned || 0 === YOWM_Studio::lesson_release_at( $assigned->ID, $cohort_id ) || YOWM_Studio::lesson_release_at( $assigned->ID, $cohort_id ) <= $now ),
				);

				// Check for major holidays within ±2 days of this Saturday live session.
				$sat_noon = new DateTimeImmutable( $session_date->format( 'Y-m-d' ) . ' 12:00:00', $tz );
				foreach ( $holidays as $h ) {
					$diff_days = (int) $sat_noon->diff( $h['date'] )->format( '%r%a' );
					if ( abs( $diff_days ) <= 2 ) {
						$proximity = match ( $diff_days ) {
							0       => 'same day',
							1       => 'the next day (' . $h['date']->format( 'D, M j' ) . ')',
							-1      => 'the day before (' . $h['date']->format( 'D, M j' ) . ')',
							default => $h['date']->format( 'D, M j' ),
						};
						$holiday_flags[] = array(
							'session_date' => $session_date,
							'module'       => $def['label'],
							'title'        => $title,
							'holiday'      => $h['name'],
							'holiday_date' => $h['date'],
							'proximity'    => $proximity,
						);
					}
				}
			}

			// Refresh module end date if the final assigned lesson shifted.
			$actual_start = $sessions ? $sessions[0]['session_date'] : $start_sat;
			$actual_end   = $sessions ? $sessions[ count( $sessions ) - 1 ]['session_date'] : $end_sat;

			$modules[] = array(
				'key'         => $def['key'],
				'label'       => $def['label'],
				'weeks'       => $def['weeks'],
				'has_lessons' => $def['has_lessons'],
				'start_date'  => $actual_start,
				'end_date'    => $actual_end,
				'sessions'    => $sessions,
			);
		}

		// Critique dates sit in the 2-week break between Craft + Revision (W+33)
		// and The Next Chapter (W+36), with Saturday submissions.
		$wyfp_due        = $anchor->modify( '+34 weeks' );              // Sat, Break Week 1
		$wyfp_dist       = $wyfp_due->modify( '+1 day' );              // Sun, Break Week 1
		$opening_due     = $anchor->modify( '+35 weeks' );              // Sat, Break Week 2
		$opening_dist    = $opening_due->modify( '+1 day' );           // Sun, Break Week 2
		$nc_week1_sat    = $anchor->modify( '+36 weeks' );              // Sat, Next Chapter Wk 1
		$wyfp_return     = $nc_week1_sat->modify( '-1 day' );          // Fri before NC Wk 1
		$nc_week2_sat    = $anchor->modify( '+37 weeks' );              // Sat, Next Chapter Wk 2
		$opening_return  = $nc_week2_sat->modify( '-1 day' );          // Fri before NC Wk 2

		$coord_name = trim( (string) get_option( YOWM_Studio::OPTION_COORDINATOR_NAME, 'Crystal Williams' ) ) ?: 'Crystal Williams';
		$coord_first = explode( ' ', $coord_name )[0];

		return array(
			'year'             => $year,
			'anchor'           => $anchor,
			'start_date'       => $modules[0]['start_date'],
			'end_date'         => $modules[ count( $modules ) - 1 ]['end_date'],
			'modules'          => $modules,
			'critiques'        => array(
				'wyfp_due'       => $wyfp_due,
				'wyfp_dist'      => $wyfp_dist,
				'wyfp_return'    => $wyfp_return,
				'wyfp_live'      => $nc_week1_sat,
				'opening_due'    => $opening_due,
				'opening_dist'   => $opening_dist,
				'opening_return' => $opening_return,
				'opening_live'   => $nc_week2_sat,
				'wyfp_form_url'    => trim( (string) get_post_meta( $cohort_id, YOWM_Studio::META_WYFP_FORM_URL, true ) ),
				'opening_form_url' => trim( (string) get_post_meta( $cohort_id, YOWM_Studio::META_OPENING_FORM_URL, true ) ),
				'coordinator'      => $coord_first,
			),
			'holiday_flags'    => $holiday_flags,
		);
	}

	/**
	 * Short date-range summary for Class Info cards.
	 */
	public static function summary_line( int $cohort_id ): string {
		$data = self::build( $cohort_id );
		if ( ! $data ) {
			return 'Full workshop schedule, module dates, and scene critique deadlines.';
		}
		return sprintf(
			'%s – %s · Modules, live sessions, and scene critique dates.',
			$data['start_date']->format( 'F j' ),
			$data['end_date']->format( 'F j, Y' )
		);
	}

	/**
	 * Format a date range cleanly (e.g. "March 13 – April 3").
	 */
	private static function format_range( DateTimeImmutable $start, DateTimeImmutable $end ): string {
		if ( $start->format( 'F' ) === $end->format( 'F' ) ) {
			return $start->format( 'F j' ) . ' – ' . $end->format( 'j' );
		}
		return $start->format( 'F j' ) . ' – ' . $end->format( 'F j' );
	}

	/**
	 * Render the admin-only holiday watch & schedule summary inside Cohort details.
	 */
	public static function render_admin_preview( int $cohort_id ): void {
		$data = self::build( $cohort_id );
		if ( ! $data ) {
			echo '<p class="description">Save the cohort year first to preview its auto-generated schedule and holiday watch.</p>';
			return;
		}

		echo '<div class="yowm-note yowm-schedule-preview">';
		echo '<h3>' . esc_html( (string) $data['year'] ) . ' Schedule preview &amp; holiday watch</h3>';
		echo '<p class="description">Calculated automatically from the first live session Saturday (<strong>' . esc_html( $data['anchor']->format( 'l, F j, Y' ) ) . '</strong>). Dates are not shifted for holidays—flags below are just so nothing sneaks up on you.</p>';

		echo '<ul class="yowm-schedule-summary-list">';
		foreach ( $data['modules'] as $mod ) {
			echo '<li><strong>' . esc_html( $mod['label'] ) . '</strong> (' . esc_html( (string) $mod['weeks'] ) . ' weeks): ' . esc_html( self::format_range( $mod['start_date'], $mod['end_date'] ) ) . '</li>';
		}
		$c = $data['critiques'];
		echo '<li><strong>Scene critiques:</strong> WYFP due ' . esc_html( $c['wyfp_due']->format( 'D, M j' ) ) . ' · Opening due ' . esc_html( $c['opening_due']->format( 'D, M j' ) ) . '</li>';
		echo '</ul>';

		if ( $data['holiday_flags'] ) {
			echo '<div class="yowm-holiday-watch">';
			echo '<p><strong>Holiday watch (' . esc_html( (string) count( $data['holiday_flags'] ) ) . ' live-session weekends):</strong></p>';
			echo '<ul>';
			foreach ( $data['holiday_flags'] as $flag ) {
				echo '<li><strong>' . esc_html( $flag['session_date']->format( 'D, M j' ) ) . '</strong> (' . esc_html( $flag['module'] . ' — ' . $flag['title'] ) . ') — <strong>' . esc_html( $flag['holiday'] ) . '</strong> is ' . esc_html( $flag['proximity'] ) . '.</li>';
			}
			echo '</ul></div>';
		} else {
			echo '<p class="yowm-ok">No major US holidays land within two days of any ' . esc_html( (string) $data['year'] ) . ' live session.</p>';
		}

		echo '</div>';
	}

	/**
	 * Render the full student-facing Schedule page body (inside single-resource.php).
	 */
	public static function render_front( WP_Post $cohort ): void {
		$data = self::build( $cohort->ID );
		if ( ! $data ) {
			echo '<p>The schedule for this cohort is not available yet.</p>';
			return;
		}

		// Admin/editor-only holiday watch banner at the top of the schedule.
		if ( current_user_can( 'edit_posts' ) && ! empty( $data['holiday_flags'] ) ) {
			echo '<aside class="yowm-admin-holiday-banner" aria-label="Admin holiday watch">';
			echo '<p class="yowm-admin-banner-kicker">Admin note (not visible to students) — ' . esc_html( (string) $data['year'] ) . ' Holiday Watch</p>';
			echo '<ul>';
			foreach ( $data['holiday_flags'] as $flag ) {
				echo '<li><strong>' . esc_html( $flag['session_date']->format( 'D, M j' ) ) . '</strong> (' . esc_html( $flag['module'] ) . ' — ' . esc_html( $flag['title'] ) . '): <strong>' . esc_html( $flag['holiday'] ) . '</strong> is ' . esc_html( $flag['proximity'] ) . '.</li>';
			}
			echo '</ul></aside>';
		}

		echo '<div class="yowm-schedule">';
		echo '<p class="yowm-schedule-intro">Lectures drop on Sundays at 6:00 AM Mountain Time; live sessions meet the following Saturday from 1:00–2:00 PM Mountain Time. Published lessons link directly below as they release.</p>';

		// Quick at-a-glance module overview table.
		echo '<div class="yowm-schedule-overview">';
		foreach ( $data['modules'] as $mod ) {
			echo '<div class="yowm-schedule-overview-item">';
			echo '<span class="yowm-schedule-overview-label">' . esc_html( $mod['label'] ) . '</span>';
			echo '<span class="yowm-schedule-overview-dates">' . esc_html( self::format_range( $mod['start_date'], $mod['end_date'] ) ) . '</span>';
			echo '<small>' . esc_html( (string) $mod['weeks'] ) . ' weeks</small>';
			echo '</div>';
		}
		echo '</div>';

		foreach ( $data['modules'] as $mod ) {
			echo '<section class="yowm-schedule-module">';
			echo '<h2>' . esc_html( $mod['label'] ) . '</h2>';
			echo '<p class="yowm-schedule-range">' . esc_html( self::format_range( $mod['start_date'], $mod['end_date'] ) . ' · ' . $mod['weeks'] . ' weeks' ) . '</p>';

			if ( ! $mod['has_lessons'] ) {
				echo '<ul class="yowm-schedule-notes">';
				echo '<li>Weekly Pomodoro co-writing sessions every Saturday, 1:00–2:00 PM Mountain Time (25 minutes writing / 5 minutes break).</li>';
				echo '<li><strong>Goal draft completion date:</strong> ' . esc_html( $mod['end_date']->format( 'l, F j, Y' ) ) . '.</li>';
				echo '<li>Finishing early or continuing past this date is completely fine. Drafting sessions are mostly silent and are not recorded.</li>';
				echo '</ul>';
			} else {
				echo '<ul class="yowm-schedule-list">';
				foreach ( $mod['sessions'] as $item ) {
					$sun_str = $item['lecture_date']->format( 'n/j' );
					$sat_str = $item['session_date']->format( 'n/j' );
					echo '<li>';
					echo '<span class="yowm-schedule-dates">';
					echo '<strong>Sun ' . esc_html( $sun_str ) . '</strong> lecture · <strong>Sat ' . esc_html( $sat_str ) . '</strong> live';
					echo '</span> ';
					if ( $item['lesson_url'] ) {
						echo '<a class="yowm-schedule-lesson-link" href="' . esc_url( $item['lesson_url'] ) . '">' . esc_html( $item['title'] ) . '</a>';
					} else {
						echo '<span class="yowm-schedule-lesson-upcoming">' . esc_html( $item['title'] ) . '</span>';
					}
					echo '</li>';
				}
				echo '</ul>';
			}
			echo '</section>';

			// Place Scene Submissions + Critique Dates right after Craft + Revision
			// (where the 2-week critique turnaround happens before The Next Chapter).
			if ( 'craft' === $mod['key'] ) {
				self::render_critique_section( $data['critiques'] );
			}
		}

		echo '</div>';
	}

	private static function render_critique_section( array $c ): void {
		$coord = $c['coordinator'];
		echo '<section class="yowm-schedule-module yowm-schedule-critiques">';
		echo '<h2>Scene Submissions + Critique Dates</h2>';
		echo '<p><em>Reminder: Please keep all scenes in the neighborhood of 3,000 words as a kindness to your reader.</em></p>';

		echo '<div class="yowm-critique-grid">';
		echo '<div class="yowm-critique-card">';
		echo '<h3>What’s Your Favorite Part (WYFP) scene</h3>';
		echo '<ul>';
		echo '<li><strong>' . esc_html( $c['wyfp_due']->format( 'l, F j' ) ) . ':</strong> ';
		if ( ! empty( $c['wyfp_form_url'] ) ) {
			echo '<a href="' . esc_url( $c['wyfp_form_url'] ) . '" target="_blank" rel="noopener noreferrer">Scenes due via Google Form</a>';
		} else {
			echo 'Scenes due via Google Form';
		}
		echo '</li>';
		echo '<li><strong>' . esc_html( $c['wyfp_dist']->format( 'l, F j' ) ) . ':</strong> ' . esc_html( $coord ) . ' distributes scenes to readers</li>';
		echo '<li><strong>' . esc_html( $c['wyfp_return']->format( 'l, F j' ) ) . ':</strong> Readers return WYFP feedback to writers</li>';
		echo '<li><strong>' . esc_html( $c['wyfp_live']->format( 'l, F j' ) ) . ':</strong> Live session discussion</li>';
		echo '</ul></div>';

		echo '<div class="yowm-critique-card">';
		echo '<h3>Opening scene</h3>';
		echo '<ul>';
		echo '<li><strong>' . esc_html( $c['opening_due']->format( 'l, F j' ) ) . ':</strong> ';
		if ( ! empty( $c['opening_form_url'] ) ) {
			echo '<a href="' . esc_url( $c['opening_form_url'] ) . '" target="_blank" rel="noopener noreferrer">Scenes due via Google Form</a>';
		} else {
			echo 'Scenes due via Google Form';
		}
		echo '</li>';
		echo '<li><strong>' . esc_html( $c['opening_dist']->format( 'l, F j' ) ) . ':</strong> ' . esc_html( $coord ) . ' distributes scenes to readers</li>';
		echo '<li><strong>' . esc_html( $c['opening_return']->format( 'l, F j' ) ) . ':</strong> Readers return opening scene feedback to writers</li>';
		echo '<li><strong>' . esc_html( $c['opening_live']->format( 'l, F j' ) ) . ':</strong> Live session discussion</li>';
		echo '</ul></div>';
		echo '</div>';

		echo '<h3>How to submit</h3>';
		$has_wyfp    = ! empty( $c['wyfp_form_url'] );
		$has_opening = ! empty( $c['opening_form_url'] );
		if ( $has_wyfp || $has_opening ) {
			echo '<p class="yowm-form-buttons">';
			if ( $has_wyfp ) {
				echo '<a class="button" href="' . esc_url( $c['wyfp_form_url'] ) . '" target="_blank" rel="noopener noreferrer">Submit WYFP scene (Google Form)</a> ';
			}
			if ( $has_opening ) {
				echo '<a class="button" href="' . esc_url( $c['opening_form_url'] ) . '" target="_blank" rel="noopener noreferrer">Submit Opening scene (Google Form)</a>';
			}
			echo '</p>';
			if ( ! $has_wyfp || ! $has_opening ) {
				$missing = ! $has_wyfp ? 'WYFP scene' : 'Opening scene';
				echo '<p class="yowm-form-pending">The ' . esc_html( $missing ) . ' Google Form link will be posted here once it’s ready.</p>';
			}
		} else {
			echo '<p class="yowm-form-pending">Submissions will be collected via Google Form (separate forms for the WYFP scene and the Opening scene)—check back on this schedule for the links once they’re posted.</p>';
		}
		echo '<ul>';
		echo '<li>Put your email address at the top of the scene so your reader can return it to you easily.</li>';
		echo '<li>Save the file in either <code>.docx</code> or <code>.PDF</code> format.</li>';
		echo '<li>Name the file with your LAST NAME and SCENE TYPE in the title (for example: <code>RICH WYFP.docx</code>, <code>RICH Opening Scene.pdf</code>).</li>';
		echo '</ul>';

		echo '<h3>Reading &amp; critique request letters</h3>';
		echo '<ul>';
		echo '<li>You’ll read one WYFP scene and one opening scene for another writer in the cohort. The writer’s email should be at the top of the scene; if it isn’t, return your feedback by DM in Discord.</li>';
		echo '<li>The WYFP scene doesn’t need a critique request letter. The opening scene does—more on that in the Feedback lecture.</li>';
		echo '</ul>';
		echo '</section>';
	}
}
