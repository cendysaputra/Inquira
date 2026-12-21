<?php
/**
 * Rate limiter.
 *
 * @package Inquira
 */

namespace Inquira\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Rate limiter.
 */
class RateLimiter {

	/**
	 * Is limited.
	 *
	 * @param string $ip     IP.
	 * @param string $bucket Counter name; empty for saved submissions.
	 * @return bool
	 */
	public function is_limited( $ip, $bucket = '' ) {
		if ( '' === $ip ) {
			return false;
		}

		$state = get_transient( $this->get_key( $ip, $bucket ) );

		return is_array( $state ) && $state['count'] >= $this->get_max() && $state['expires'] > time();
	}

	/**
	 * Record hit.
	 *
	 * @param string $ip     IP.
	 * @param string $bucket Counter name; empty for saved submissions.
	 * @return void
	 */
	public function hit( $ip, $bucket = '' ) {
		if ( '' === $ip ) {
			return;
		}

		$key   = $this->get_key( $ip, $bucket );
		$state = get_transient( $key );

		if ( ! is_array( $state ) || $state['expires'] <= time() ) {
			$state = array(
				'count'   => 0,
				'expires' => time() + $this->get_window(),
			);
		}

		++$state['count'];

		set_transient( $key, $state, max( 1, $state['expires'] - time() ) );
	}

	/**
	 * Count one submission and say whether it is still within the limit.
	 *
	 * The check and the count happen under one database lock, so parallel
	 * requests from the same visitor cannot all pass the check before any of
	 * them is counted.
	 *
	 * @param string $ip     IP.
	 * @param string $bucket Counter name; empty for saved submissions.
	 * @return bool False when the limit is already reached.
	 */
	public function reserve( $ip, $bucket = '' ) {
		if ( '' === $ip ) {
			return true;
		}

		$lock   = 'inquira_' . md5( $this->get_key( $ip, $bucket ) );
		$locked = $this->lock( $lock );

		try {
			if ( $this->is_limited( $ip, $bucket ) ) {
				return false;
			}

			$this->hit( $ip, $bucket );

			return true;
		} finally {
			if ( $locked ) {
				$this->unlock( $lock );
			}
		}
	}

	/**
	 * Give back a count taken by reserve() when the submission was not saved.
	 *
	 * @param string $ip     IP.
	 * @param string $bucket Counter name; empty for saved submissions.
	 * @return void
	 */
	public function release( $ip, $bucket = '' ) {
		if ( '' === $ip ) {
			return;
		}

		$key   = $this->get_key( $ip, $bucket );
		$state = get_transient( $key );

		if ( ! is_array( $state ) || $state['expires'] <= time() || $state['count'] < 1 ) {
			return;
		}

		--$state['count'];

		if ( $state['count'] < 1 ) {
			delete_transient( $key );
			return;
		}

		set_transient( $key, $state, max( 1, $state['expires'] - time() ) );
	}

	/**
	 * Take a MySQL named lock.
	 *
	 * @param string $name Lock name, at most 64 characters.
	 * @return bool Whether the lock was taken.
	 */
	private function lock( $name ) {
		global $wpdb;

		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Named locks have no WordPress API.
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $name, 3 ) );
	}

	/**
	 * Release a MySQL named lock.
	 *
	 * @param string $name Lock name.
	 * @return void
	 */
	private function unlock( $name ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Named locks have no WordPress API.
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
	}

	/**
	 * Get max.
	 *
	 * @return int
	 */
	private function get_max() {
		return max( 1, absint( inquira_get_setting( 'rate_limit_max' ) ) );
	}

	/**
	 * Get window.
	 *
	 * @return int
	 */
	private function get_window() {
		return max( 1, absint( inquira_get_setting( 'rate_limit_window' ) ) ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Get key.
	 *
	 * @param string $ip     IP.
	 * @param string $bucket Counter name.
	 * @return string
	 */
	private function get_key( $ip, $bucket = '' ) {
		$bucket = sanitize_key( (string) $bucket );

		return 'inquira_rl_' . ( '' !== $bucket ? $bucket . '_' : '' ) . md5( $this->normalize( $ip ) );
	}

	/**
	 * Group IPv6 addresses by their /64 network.
	 *
	 * One IPv6 connection usually gets a whole /64, so limiting single
	 * addresses would let a visitor rotate through billions of them.
	 *
	 * @param string $ip IP.
	 * @return string
	 */
	private function normalize( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			return $ip;
		}

		$packed = inet_pton( $ip );

		if ( false === $packed || 16 !== strlen( $packed ) ) {
			return $ip;
		}

		return bin2hex( substr( $packed, 0, 8 ) ) . '::/64';
	}
}
