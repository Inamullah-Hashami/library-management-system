<?php
require_once __DIR__.'/config/database.php';
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function ask(string $prompt):string{fwrite(STDOUT,$prompt);return trim((string)fgets(STDIN));}
$name=getenv('LMS_ADMIN_NAME')?:ask('Administrator name: ');$email=getenv('LMS_ADMIN_EMAIL')?:ask('Administrator email: ');$password=getenv('LMS_ADMIN_PASSWORD')?:ask('Password (10+ characters): ');
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<10){fwrite(STDERR,"Invalid name/email or password too short.\n");exit(1);}
$s=db()->prepare("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'super_admin')");$s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);echo "Administrator created.\n";
