<?php
namespace YaySMTPSendgrid\Helper;

defined( 'ABSPATH' ) || exit;

class Installer {
	protected static $instance = null;

	public static function getInstance() {
		if ( null == self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		$this->setupPages();
		$this->createTables();
	}

	public function setupPages() {

	}

	public function pageExit( $postTitle ) {
		$foundPost = post_exists( $postTitle );
		return $foundPost;
	}

	public function createTables() {
		include_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$this->createYaySMTPEmailLogs();
	}

	public function createYaySMTPEmailLogs() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$table = $wpdb->prefix . YAY_SMTP_SENDGRID_PREFIX . '_email_logs';
		$sql   = "CREATE TABLE $table (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `subject` varchar(1000) DEFAULT NULL,
    `email_from` varchar(300) DEFAULT NULL,
    `email_to` longtext DEFAULT NULL,
    `mailer` varchar(300) DEFAULT NULL,
    `date_time` datetime NOT NULL,
    `status` int(1) DEFAULT NULL,
    `content_type` varchar(300) DEFAULT NULL,
    `body_content` longtext DEFAULT NULL,
    `reason_error` varchar(300) DEFAULT NULL,
    `flag_delete` int(1) DEFAULT 0,
    PRIMARY KEY (`id`)
    ) ENGINE=InnoDB $charset_collate;";

		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) != $table ) {
			dbDelta( $sql );
		} else {
			// Old versions created the table with utf8 (utf8mb3), so emails with emoji were not logged.
			$table_status = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $table ) );
			$collation    = $table_status ? strtolower( (string) $table_status->Collation ) : '';

			// MySQL 8 / MariaDB 10.6+ report utf8mb3_*, older servers report utf8_*.
			if ( 'utf8mb4' === $wpdb->charset && ( strpos( $collation, 'utf8mb3' ) === 0 || strpos( $collation, 'utf8_' ) === 0 ) ) {
				$wpdb->query( "ALTER TABLE $table CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci" );
			}
		}
	}
}
