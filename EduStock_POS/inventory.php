<?php
require_once 'authorize.php'; authorize(['admin','manager']); require_once 'validation.php'; require_once 'common.php';
$error=null;
if($_SERVER['REQUEST_METHOD']==='POST') {
    $tx=false;
    try {
        if(!csrf_valid($_POST['csrf_token']??null)) throw new InvalidArgumentException('Session expired. Refresh the page.');
        $uid=(int)$_SESSION['user_id']; $action=$_POST['action']??'';
        $conn->begin_transaction(); $tx=true;
        if(in_array($action,['add','edit'],true)) {
            $sku=field('sku',60); $name=field('name',150); $barcode=field('barcode',80,false); $barcode=$barcode===''?null:$barcode;
            $cat=($_POST['category_id']??'')===''?null:positive_int($_POST['category_id']);
            $supplier=($_POST['supplier_id']??'')===''?null:positive_int($_POST['supplier_id']);
            $cost=money_cents($_POST['cost_price']??null)/100; $price=money_cents($_POST['selling_price']??null)/100;
            $reorder=positive_int($_POST['reorder_level']??null,0);
            if($action==='add') {
                $qty=positive_int($_POST['stock_qty']??null,0);
                $s=$conn->prepare('INSERT INTO products (sku,name,barcode,category_id,supplier_id,cost_price,selling_price,reorder_level,stock_qty) VALUES (?,?,?,?,?,?,?,?,?)');
                $s->bind_param('sssiiddii',$sku,$name,$barcode,$cat,$supplier,$cost,$price,$reorder,$qty); $s->execute(); $pid=$conn->insert_id;
                if($qty>0){$s=$conn->prepare("INSERT INTO stock_logs (product_id,user_id,change_qty,type,reason) VALUES (?,?,?,'initial','Initial stock')");$s->bind_param('iii',$pid,$uid,$qty);$s->execute();}
            } else {
                $pid=positive_int($_POST['product_id']??null);
                $s=$conn->prepare('UPDATE products SET sku=?,name=?,barcode=?,category_id=?,supplier_id=?,cost_price=?,selling_price=?,reorder_level=? WHERE id=?');
                $s->bind_param('sssiiddii',$sku,$name,$barcode,$cat,$supplier,$cost,$price,$reorder,$pid);$s->execute();
            }
        } elseif($action==='restock') {
            $pid=positive_int($_POST['product_id']??null);$qty=positive_int($_POST['add_qty']??null);$reason=field('reason',255,false)?:'Manual restock';
            $s=$conn->prepare('UPDATE products SET stock_qty=stock_qty+? WHERE id=? AND stock_qty<=100000000-?');$s->bind_param('iii',$qty,$pid,$qty);$s->execute();if($s->affected_rows!==1)throw new InvalidArgumentException('Product not found or stock limit exceeded.');
            $s=$conn->prepare("INSERT INTO stock_logs (product_id,user_id,change_qty,type,reason) VALUES (?,?,?,'restock',?)");$s->bind_param('iiis',$pid,$uid,$qty,$reason);$s->execute();
        } else throw new InvalidArgumentException('Unknown action.');
        $conn->commit();$tx=false;header('Location: inventory.php?saved=1');exit;
    } catch(Throwable $e){if($tx)$conn->rollback();$error=safe_error($e);}
}
$cats=$conn->query('SELECT * FROM categories ORDER BY name')->fetch_all(MYSQLI_ASSOC);$suppliers=$conn->query('SELECT * FROM suppliers ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$edit=null;if(isset($_GET['edit'])){$id=(int)$_GET['edit'];$s=$conn->prepare('SELECT * FROM products WHERE id=?');$s->bind_param('i',$id);$s->execute();$edit=$s->get_result()->fetch_assoc();}
$products=$conn->query('SELECT p.*,c.name category_name,s.name supplier_name FROM products p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN suppliers s ON s.id=p.supplier_id ORDER BY p.stock_qty,p.name');
page_start('Inventory Management','Maintain your school supply catalog, monitor availability and replenish stock.');message($error);
?>
<div class="card"><h3><?=$edit?'Edit product':'Add a new product'?></h3><form method="post" class="form-grid"><?php token_field(); ?><input type="hidden" name="action" value="<?=$edit?'edit':'add'?>"><input type="hidden" name="product_id" value="<?=h($edit['id']??'')?>">
<?php foreach(['sku'=>'SKU','barcode'=>'Barcode','name'=>'Product name'] as $k=>$label): ?><div><label><?=h($label)?></label><input name="<?=$k?>" value="<?=h($edit[$k]??'')?>" maxlength="<?=$k==='name'?150:($k==='barcode'?80:60)?>" <?=$k==='barcode'?'':'required'?>></div><?php endforeach; ?>
<?php foreach(['category_id'=>['Category',$cats],'supplier_id'=>['Supplier',$suppliers]] as $key=>[$label,$options]): ?><div><label><?=$label?></label><select name="<?=$key?>"><option value="">Not assigned</option><?php foreach($options as $o):?><option value="<?=$o['id']?>" <?=((string)($edit[$key]??'')===(string)$o['id'])?'selected':''?>><?=h($o['name'])?></option><?php endforeach;?></select></div><?php endforeach;?>
<?php foreach(['cost_price'=>'Cost price (₱)','selling_price'=>'Retail price (₱)','reorder_level'=>'Reorder threshold'] as $k=>$label):?><div><label><?=$label?></label><input type="number" min="0" step="<?=$k==='reorder_level'?'1':'0.01'?>" name="<?=$k?>" value="<?=h($edit[$k]??($k==='reorder_level'?10:''))?>" required></div><?php endforeach;?>
<?php if(!$edit):?><div><label>Opening stock</label><input type="number" min="0" name="stock_qty" value="0" required></div><?php endif;?><div><button class="btn btn-primary"><?=$edit?'Save product':'Add product'?></button> <?php if($edit):?><a class="btn btn-secondary" href="inventory.php">Cancel</a><?php endif;?></div></form><p class="muted">Manage category and supplier lists in <a href="catalog.php">Categories &amp; Suppliers</a>. Use restock to change quantities and preserve the audit trail.</p></div>
<div class="card"><h3>Stock overview</h3><div class="toolbar"><input id="filter" placeholder="Search SKU, barcode, product or supplier"><select id="status"><option value="">All stock statuses</option><option>Low Stock</option><option>Out of Stock</option><option>In Stock</option></select></div><div class="table-wrap"><table id="inventoryTable"><thead><tr><th>SKU / Barcode</th><th>Product</th><th>Category / Supplier</th><th>Cost / Retail</th><th>Stock / Reorder</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php while($r=$products->fetch_assoc()):$status=$r['stock_qty']==0?'Out of Stock':($r['stock_qty']<=$r['reorder_level']?'Low Stock':'In Stock');?><tr data-status="<?=$status?>"><td><strong><?=h($r['sku'])?></strong><br><small><?=h($r['barcode']??'—')?></small></td><td><?=h($r['name'])?></td><td><?=h($r['category_name']??'—')?><br><small><?=h($r['supplier_name']??'—')?></small></td><td><?=peso($r['cost_price'])?><br><strong><?=peso($r['selling_price'])?></strong></td><td><?=h($r['stock_qty'])?> / <?=h($r['reorder_level'])?></td><td><span class="badge <?=$status==='In Stock'?'badge-success':'badge-danger'?>"><?=$status?></span></td><td><a class="btn btn-secondary" href="?edit=<?=$r['id']?>">Edit</a><form method="post" style="display:flex;gap:5px;margin-top:6px;min-width:125px"><?php token_field();?><input type="hidden" name="action" value="restock"><input type="hidden" name="product_id" value="<?=$r['id']?>"><input type="number" name="add_qty" min="1" placeholder="Qty" aria-label="Restock quantity" required><button class="btn btn-primary">Restock</button></form></td></tr><?php endwhile;?></tbody></table></div></div>
<script>const f=document.getElementById('filter'),s=document.getElementById('status');function apply(){document.querySelectorAll('#inventoryTable tbody tr').forEach(r=>r.hidden=!(r.textContent.toLowerCase().includes(f.value.toLowerCase())&&(!s.value||r.dataset.status===s.value)));} f.addEventListener('input',apply);s.addEventListener('change',apply);</script><?php page_end(); ?>
