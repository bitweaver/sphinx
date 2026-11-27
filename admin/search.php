<?php
/**
 * $Header$
 * @package sphinx
 **/

// +----------------------------------------------------------------------+
// | Copyright (c) 2009, bitweaver.org
// +----------------------------------------------------------------------+
// | All Rights Reserved. See copyright.txt for details and a complete list of authors.
// | Licensed under the GNU LESSER GENERAL PUBLIC LICENSE. See license.txt for details
// |
// | For comments, please use phpdocu.sourceforge.net documentation standards!!!
// | -> see http://phpdocu.sourceforge.net/
// +----------------------------------------------------------------------+
// | Authors: spider <spider@steelsun.com>
// +----------------------------------------------------------------------+

require_once( '../../kernel/includes/setup_inc.php' );
require_once( SPHINX_PKG_INCLUDE_PATH.'sphinx_setup_inc.php' );
global $gSphinxSystem;

$feedback = array();

if( !empty( $_REQUEST["sphinx_save_index"] )) {
	if( $gSphinxSystem->saveIndex( $_REQUEST ) ) {
		$feedback['success' ] = tra( 'Index saved' );
	} else {
		$feedback['error' ] = $gSphinxSystem->mErrors;
	}
}

$indexOptions = array();
$indexes = $gSphinxSystem->getIndexList();
if( empty( $indexes ) || !is_array( $indexes ) ) {
	$indexes = array();
}
foreach( $indexes as $i=>$index ) {
	$indexOptions[$i] = "$index[index_title] ($index[index_name] @ $index[host]:$index[port] $index[result_processor_function])";
}

$gBitSmarty->assign( 'searchIndex', array() );
if( !empty( $_REQUEST['ssearch'] ) ) {
	$sidx = BitBase::getParameter( $_REQUEST, 'sidx', '' );
	if( empty( $indexes[$sidx] ) ) {
		$feedback['error'] = tra( 'Search index was not found.' );
	} else {
		$gBitSmarty->assign( 'searchIndex', $indexes[$sidx] );
		$gSphinxSystem->SetServer( $indexes[$sidx]['host'],  (int)$indexes[$sidx]['port'] );

		$res = $gSphinxSystem->Query( $_REQUEST['ssearch'], $indexes[$sidx]['index_name'], "",  $indexes[$sidx]['result_processor_function'] );
		if ($res === false) {
		    $feedback['error'] = "Search Failure: ".$gSphinxSystem->GetLastError() ;
		} else {
			$gBitSmarty->assignByRef( "sphinxResults", $res );
		}
	}
}

$gBitSmarty->assign( 'indexOptions', $indexOptions );

$gBitSmarty->assignByRef( 'feedback', $feedback );

$gBitSystem->display('bitpackage:sphinx/admin_sphinx_search.tpl','Sphinx Admin Search');
?>
