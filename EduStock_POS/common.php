<?php
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function peso($v): string { return '₱'.number_format((float)$v,2); }
function token_field(): void { echo '<input type="hidden" name="csrf_token" value="'.h(csrf_token()).'">'; }
function page_start(string $title, string $desc): void { ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($title)?> | EduStock POS</title><link rel="stylesheet" href="style.css"></head><body><?php include __DIR__.'/navbar.php'; ?><main class="container"><header class="page-header"><h1><?=h($title)?></h1><p><?=h($desc)?></p></header>
<?php }
function page_end(): void { echo '</main></body></html>'; }
function field(string $key, int $limit, bool $required=true): string { $v=$_POST[$key]??''; if(!is_string($v)) throw new InvalidArgumentException('Invalid field.'); $v=trim($v); if(($required&&$v==='')||strlen($v)>$limit) throw new InvalidArgumentException('Check '.str_replace('_',' ',$key).'.'); return $v; }
function message($error): void { if($error) echo '<div class="notice error">'.h($error).'</div>'; elseif(isset($_GET['saved'])) echo '<div class="notice">Changes saved successfully.</div>'; }
function safe_error(Throwable $e): string { if($e instanceof InvalidArgumentException) return $e->getMessage(); if($e instanceof mysqli_sql_exception && $e->getCode()===1062) return 'A record with that name, SKU or barcode already exists.'; if($e instanceof mysqli_sql_exception && $e->getCode()===1452) return 'Select a valid category or supplier.'; error_log($e->getMessage()); return 'Unable to save changes. Please try again.'; }
