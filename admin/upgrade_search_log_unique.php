<?php
/**
 * @package sphinx
 *
 * Collapse duplicate sphinx_search_log rows so PostgreSQL
 * ON CONFLICT (index_id, search_phrase) DO UPDATE has a single target.
 * Sums search_count onto the newest last_searched row, then deletes extras.
 * Updating duplicates in place hits the unique index.
 *
 * Idempotent. PostgreSQL only. Run once per site database after deploying
 * the search-log upsert. A site walker can invoke this script as the child.
 *
 *   php search/admin/upgrade_search_log_unique.php --site_name=<site>
 *   php search/admin/upgrade_search_log_unique.php --site_name=<site> --dry_run
 */

chdir( dirname( __FILE__ ) );
global $gShellScript;
$gShellScript = TRUE;

define( 'DOCUMENT_ROOT', dirname( dirname( dirname( __FILE__ ) ) ).'/' );
$fileRootName = pathinfo( __FILE__, PATHINFO_FILENAME );

require_once( DOCUMENT_ROOT.'kernel/includes/classes/BitCli.php' );
require_once( DOCUMENT_ROOT.'kernel/includes/classes/BitLogger.php' );

$cli = new BitCliArgs( __FILE__ );
$cli->addOption( 'site_name', 'Site name for this database', NULL, TRUE );
$cli->addOption( 'log_file', 'Path to log file', sys_get_temp_dir().'/'.$fileRootName.'_log', TRUE );
$cli->addOption( 'dry_run', 'Report duplicate counts; write nothing', NULL );
$cmdOptions = $cli->parse();
if( !empty( $cmdOptions['site_name'] ) ) {
	putenv( 'SITE_NAME='.$cmdOptions['site_name'] );
}
$logger = new BitLogger( $cmdOptions['log_file'], !empty( $cmdOptions['site_name'] ) ? $cmdOptions['site_name'] : 'sphinx' );

require_once( DOCUMENT_ROOT.'kernel/includes/cron_setup_inc.php' );
require_once( DOCUMENT_ROOT.'kernel/includes/setup_inc.php' );

function sphinx_search_log_say( $logger, $msg ) {
	$logger->info( $msg );
	echo $msg."\n";
}

$dbType = $gBitDb->mDb->databaseType;
if( stripos( $dbType, 'postgres' ) === FALSE && stripos( $dbType, 'pgsql' ) === FALSE ) {
	sphinx_search_log_say( $logger, 'Skip: not PostgreSQL ('.$dbType.')' );
	exit( 0 );
}

$logTable = BIT_DB_PREFIX.'sphinx_search_log';
$regclass = $gBitDb->getOne( "SELECT to_regclass(?)", array( $logTable ) );
if( empty( $regclass ) ) {
	sphinx_search_log_say( $logger, 'Skip: '.$logTable.' is not present' );
	exit( 0 );
}

$dryRun = $cmdOptions['dry_run'] !== NULL;
$gBitDb->StartTrans();
if( !$dryRun ) {
	$gBitDb->query( "LOCK TABLE `".$logTable."` IN ACCESS EXCLUSIVE MODE" );
}
$gBitDb->query( "SET LOCAL enable_indexscan = off" );
$gBitDb->query( "SET LOCAL enable_indexonlyscan = off" );
$gBitDb->query( "SET LOCAL enable_bitmapscan = off" );

$dupGroups = (int)$gBitDb->getOne(
	"SELECT COUNT(*) FROM (SELECT 1 FROM `".$logTable."` GROUP BY `index_id`, `search_phrase` HAVING COUNT(*) > 1) d"
);
$extraRows = (int)$gBitDb->getOne(
	"SELECT COALESCE(SUM(cnt - 1), 0) FROM (SELECT COUNT(*) AS cnt FROM `".$logTable."` GROUP BY `index_id`, `search_phrase` HAVING COUNT(*) > 1) d"
);

if( $dupGroups === 0 ) {
	if( !$dryRun ) {
		$gBitDb->query( "REINDEX TABLE `".$logTable."`" );
	}
	$gBitDb->CompleteTrans();
	sphinx_search_log_say( $logger, $logTable.': no duplicate (index_id, search_phrase) groups'.( $dryRun ? '' : '; reindexed' ) );
	exit( 0 );
}

sphinx_search_log_say( $logger, $logTable.': '.$dupGroups.' duplicate groups, '.$extraRows.' extra rows' );

if( $dryRun ) {
	$gBitDb->CompleteTrans();
	sphinx_search_log_say( $logger, 'Dry run: nothing written' );
	exit( 0 );
}

$gBitDb->query(
	"CREATE TEMP TABLE sphinx_search_log_sum ON COMMIT DROP AS
	SELECT index_id, search_phrase,
		SUM(COALESCE(search_count, 1)) AS total,
		MAX(last_searched) AS last_searched,
		(ARRAY_AGG(last_searched_ip ORDER BY last_searched DESC NULLS LAST, ctid))[1] AS last_searched_ip
	FROM `".$logTable."`
	GROUP BY 1, 2
	HAVING COUNT(*) > 1"
);
$gBitDb->query(
	"DELETE FROM `".$logTable."` a
	WHERE a.ctid IN (
		SELECT ctid FROM (
			SELECT ctid,
				row_number() OVER (
					PARTITION BY index_id, search_phrase
					ORDER BY last_searched DESC NULLS LAST, ctid
				) AS rn
			FROM `".$logTable."`
		) x
		WHERE rn > 1
	)"
);
$gBitDb->query( "REINDEX TABLE `".$logTable."`" );
$gBitDb->query(
	"UPDATE `".$logTable."` s
	SET search_count = t.total,
		last_searched = t.last_searched,
		last_searched_ip = t.last_searched_ip
	FROM sphinx_search_log_sum t
	WHERE s.index_id = t.index_id
	  AND s.search_phrase = t.search_phrase"
);
$gBitDb->CompleteTrans();

$left = (int)$gBitDb->getOne(
	"SELECT COUNT(*) FROM (SELECT 1 FROM `".$logTable."` GROUP BY `index_id`, `search_phrase` HAVING COUNT(*) > 1) d"
);
if( $left !== 0 ) {
	sphinx_search_log_say( $logger, $logTable.': still '.$left.' duplicate groups after collapse' );
	exit( 1 );
}
sphinx_search_log_say( $logger, $logTable.': collapsed '.$extraRows.' extra rows in '.$dupGroups.' groups' );
exit( 0 );
