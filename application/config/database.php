<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');
/*
| -------------------------------------------------------------------
| DATABASE CONNECTIVITY SETTINGS
| -------------------------------------------------------------------
| This file will contain the settings needed to access your database.
|
| For complete instructions please consult the "Database Connection"
| page of the User Guide.
|
| -------------------------------------------------------------------
| EXPLANATION OF VARIABLES
| -------------------------------------------------------------------
|
|	['hostname'] The hostname of your database server.
|	['username'] The username used to connect to the database
|	['password'] The password used to connect to the database
|	['database'] The name of the database you want to connect to
|	['dbdriver'] The database type. ie: mysql.  Currently supported:
				 mysql, mysqli, postgre, odbc, mssql, sqlite, oci8
|	['dbprefix'] You can add an optional prefix, which will be added
|				 to the table name when using the  Active Record class
|	['pconnect'] TRUE/FALSE - Whether to use a persistent connection
|	['db_debug'] TRUE/FALSE - Whether database errors should be displayed.
|	['cache_on'] TRUE/FALSE - Enables/disables query caching
|	['cachedir'] The path to the folder where cache files should be stored
|	['char_set'] The character set used in communicating with the database
|	['dbcollat'] The character collation used in communicating with the database
|
| The $active_group variable lets you choose which connection group to
| make active.  By default there is only one group (the "default" group).
|
| The $active_record variables lets you determine whether or not to load
| the active record class
*/

$active_group = "default";
$active_record = TRUE;


$http_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$is_local = (
	strpos($http_host, 'localhost') !== false
	|| strpos($http_host, '127.0.0.1') !== false
	|| strpos($http_host, '192.168.') === 0
	|| strpos($http_host, '10.') === 0
);
$db['default']['hostname'] = "localhost";
if ($is_local) {
	$db['default']['username'] = "root";
	$db['default']['password'] = "";
	$db['default']['database'] = "everything_api";
} else {
	$db['default']['username'] = "demo";
	$db['default']['password'] = "8XoynqWn2p0l5CfPOBQTMtPP1";
	$db['default']['database'] = "demo";
}
$db['default']['dbdriver'] = "mysqli";
$db['default']['dbprefix'] = "everything_api_";
$db['default']['pconnect'] = TRUE;
$db['default']['db_debug'] = TRUE;// chinh ve bang false neu muon dung transaction.
$db['default']['cache_on'] = FALSE;
$db['default']['cachedir'] = "";
$db['default']['char_set'] = "utf8mb4";
$db['default']['dbcollat'] = "utf8mb4_unicode_ci";


/* End of file database.php */
/* Location: ./system/application/config/database.php */