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
