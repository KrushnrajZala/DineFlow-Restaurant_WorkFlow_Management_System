<?php
include 'config.php';
session_start();
if(!isset($_SESSION['waiter_id'])){ header('location:waiter_login.php'); exit; }
$wid   = $_SESSION['waiter_id'];
$wname = $_SESSION['waiter_name'];

// Add item to table
if(isset($_POST['add_item'])){
   $tid        = intval($_POST['table_id']);
   $mid        = intval($_POST['menu_id']);
   $qty        = max(1, intval($_POST['quantity']));
   $delay_min  = max(0, intval($_POST['delay_minutes'] ?? 0));
   $mrow       = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM `menu` WHERE id='$mid'"));
   if($mrow){
      $iname = mysqli_real_escape_string($conn, $mrow['name']);
      $price = $mrow['price'];
      if($delay_min > 0){
         $show_after = date('Y-m-d H:i:s', strtotime("+$delay_min minutes"));
         mysqli_query($conn,"INSERT INTO `table_orders`(table_id,waiter_id,waiter_name,menu_id,item_name,price,quantity,delay_minutes,show_after) VALUES('$tid','$wid','$wname','$mid','$iname','$price','$qty','$delay_min','$show_after')");
         $message[] = "⏱️ '{$mrow['name']}' scheduled — will appear in cook's screen after $delay_min min!";
      } else {
         mysqli_query($conn,"INSERT INTO `table_orders`(table_id,waiter_id,waiter_name,menu_id,item_name,price,quantity) VALUES('$tid','$wid','$wname','$mid','$iname','$price','$qty')");
         $message[] = 'Item added successfully!';
      }
      mysqli_query($conn,"UPDATE `tables` SET is_available=0 WHERE id='$tid'");
   } else {
      $message[] = 'Menu item not found!';
   }
}

// Remove item
if(isset($_POST['remove_item'])){
   $oid = intval($_POST['order_id']);
   mysqli_query($conn,"DELETE FROM `table_orders` WHERE id='$oid'");
   $message[] = 'Item removed!';
}

// Remind cook for specific order item
if(isset($_POST['remind_cook'])){
   $oid = intval($_POST['order_id']);
   $o   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT o.*,tb.table_number FROM `table_orders` o JOIN `tables` tb ON o.table_id=tb.id WHERE o.id='$oid'"));
   if($o){
      $msg = mysqli_real_escape_string($conn,"⚡ Reminder from $wname (Waiter) — {$o['item_name']} x{$o['quantity']} — Table #{$o['table_number']} — Order #{$oid} — Please prepare fast!");
      mysqli_query($conn,"INSERT INTO `notifications`(from_type,from_id,from_name,to_type,message) VALUES('waiter','$wid','$wname','cook','$msg')");
      $message[] = "🔔 Cook reminded for {$o['item_name']}!";
   }
}

// Clear all items for table
if(isset($_POST['clear_table'])){
   $tid = intval($_POST['table_id']);
   mysqli_query($conn,"DELETE FROM `table_orders` WHERE table_id='$tid' and is_delivered = 0");
   mysqli_query($conn,"UPDATE `tables` SET is_available=1 WHERE id='$tid'");
   $message[] = 'Table cleared!';
}

// Update table status
if(isset($_POST['update_status'])){
   $tid  = intval($_POST['table_id']);
   $stat = intval($_POST['is_available']);
   mysqli_query($conn,"UPDATE `tables` SET is_available='$stat' WHERE id='$tid'");
   $message[] = 'Table status updated!';
}

// Mark item delivered
if(isset($_POST['mark_delivered'])){
   $oid = intval($_POST['order_id']);
   mysqli_query($conn,"UPDATE `table_orders` SET is_delivered=1 WHERE id='$oid'");
   $message[] = 'Item marked as delivered!';
}

// Update payment method
if(isset($_POST['update_payment'])){
   $tid    = intval($_POST['table_id']);
   $method = mysqli_real_escape_string($conn, $_POST['payment_method']);
   mysqli_query($conn,"UPDATE `table_orders` SET payment_method='$method', payment_done=1 WHERE table_id='$tid'");
   $message[] = 'Payment updated!';
}

// Print bill - clears table
if(isset($_POST['print_bill'])){
   $tid = intval($_POST['table_id']);
   $total_q = mysqli_query($conn,"SELECT SUM(price*quantity) as tot FROM `table_orders` WHERE table_id='$tid'");
   $total_r = mysqli_fetch_assoc($total_q);
   $total   = $total_r['tot'] ?? 0;
   $method  = mysqli_real_escape_string($conn, $_POST['bill_payment'] ?? 'cash');
   mysqli_query($conn,"INSERT INTO `bills`(type,ref_id,total_amount,payment_method) VALUES('table','$tid','$total','$method')");
   mysqli_query($conn,"UPDATE `table_orders` SET payment_done=1, payment_method='$method' WHERE table_id='$tid'");
   $items_q = mysqli_query($conn,"SELECT * FROM `table_orders` WHERE table_id='$tid'");
   $bill_items = [];
   while($r=mysqli_fetch_assoc($items_q)) $bill_items[] = $r;
   $_SESSION['bill_data'] = ['table_id'=>$tid,'items'=>$bill_items,'total'=>$total,'method'=>$method,'time'=>date('d M Y h:i A')];
   $save_items = mysqli_query($conn,"SELECT * FROM `table_orders` WHERE table_id='$tid'");
   while($si = mysqli_fetch_assoc($save_items)){
      $subtotal = $si['price'] * $si['quantity'];
      $safe_item = mysqli_real_escape_string($conn, $si['item_name']);
      $safe_wname = mysqli_real_escape_string($conn, $si['waiter_name']);
      $safe_method = mysqli_real_escape_string($conn, $method);
      mysqli_query($conn,"INSERT INTO `complete_orders`
         (order_type, ref_id, waiter_id, waiter_name, menu_id, item_name, price, quantity, subtotal, payment_method, bill_total, customer_name, customer_phone)
         VALUES('table','$tid','{$si['waiter_id']}','$safe_wname','{$si['menu_id']}','$safe_item','{$si['price']}','{$si['quantity']}','$subtotal','$safe_method','$total','','')");
   }
   mysqli_query($conn,"DELETE FROM `table_orders` WHERE table_id='$tid'");
   mysqli_query($conn,"UPDATE `tables` SET is_available=1 WHERE id='$tid'");
   mysqli_query($conn,"DELETE FROM `chats` WHERE ref_id='$tid'");
   header('location:waiter_tables.php?print=1'); exit;
}

$tables = mysqli_query($conn,"SELECT * FROM `tables` ORDER BY table_number");
$bill_data = isset($_GET['print']) ? ($_SESSION['bill_data'] ?? null) : null;
if($bill_data) unset($_SESSION['bill_data']);

// table to keep open after an action (form posts table_id, or ?t=ID)
$sel = intval($_POST['table_id'] ?? ($_GET['t'] ?? 0));

$avail_count = 0;
$occ_count = 0;
$tables_arr = [];
while($t = mysqli_fetch_assoc($tables)){
   $tables_arr[] = $t;
   if($t['is_available']) $avail_count++; else $occ_count++;
}
$total_rows = count($tables_arr);

// menu <option> list, built once and reused for every table
$menu_opts = '';
$menu_items = mysqli_query($conn,"SELECT * FROM `menu` WHERE is_available=1 ORDER BY category,name");
$cur_cat = '';
while($mi = mysqli_fetch_assoc($menu_items)){
   if($cur_cat != $mi['category']){
      if($cur_cat) $menu_opts .= '</optgroup>';
      $menu_opts .= '<optgroup label="'.htmlspecialchars($mi['category']).'">';
      $cur_cat = $mi['category'];
   }
   $menu_opts .= '<option value="'.$mi['id'].'">'.htmlspecialchars($mi['name']).' — ₹'.$mi['price'].' ('.$mi['cooking_time'].' min)</option>';
}
if($cur_cat) $menu_opts .= '</optgroup>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Tables - DINEFLOW Garden</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__.'/css/style.css'); ?>">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include 'waiter_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<?php if($bill_data): ?>
<section class="mw-l mx-auto">
   <div class="print-area" id="bill-print">
      <div class="bill-header">
         <h2><i class="fas fa-utensils"></i> DineFlow </h2>
         <p>Table #<?php echo $bill_data['table_id']; ?> — <?php echo $bill_data['time']; ?></p>
      </div>
      <table class="bill-items">
         <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
         <tbody>
         <?php foreach($bill_data['items'] as $bi): ?>
            <tr><td><?php echo $bi['item_name']; ?></td><td><?php echo $bi['quantity']; ?></td><td>₹<?php echo $bi['price']; ?></td><td>₹<?php echo $bi['price']*$bi['quantity']; ?></td></tr>
         <?php endforeach; ?>
         </tbody>
      </table>
      <div class="bill-total">Total: ₹<?php echo number_format($bill_data['total'],2); ?></div>
      <p class="mt2 fs2">Payment: <?php echo ucfirst($bill_data['method']); ?></p>
      <div class="bill-footer">Thank you for visiting DineFlow ! 🌶️</div>
   </div>
   <div class="no-print flex g3 mt5">
      <button onclick="dfPrint('bill-print')" class="btn"><i class="fas fa-print"></i> Print Bill</button>
      <a href="waiter_tables.php" class="white-btn"><i class="fas fa-arrow-left"></i> Back to Tables</a>
   </div>
</section>
<?php else: ?>

<section class="waiter-tables-page">
   <div class="page-head">
      <span class="page-kicker"><i class="fas fa-chair"></i> Floor</span>
      <h1>Table Orders</h1>
      <p class="page-date">Green = available · Terracotta = occupied · Select a table to manage orders</p>
   </div>

   <div class="tables-legend">
      <div class="legend-item legend-available">
         <span class="legend-dot"></span>
         <span>Available <strong><?php echo $avail_count; ?></strong></span>
      </div>
      <div class="legend-item legend-occupied">
         <span class="legend-dot"></span>
         <span>Occupied <strong><?php echo $occ_count; ?></strong></span>
      </div>
      <div class="legend-hint">
         <i class="fas fa-info-circle"></i> Click a table in the list to view &amp; manage its order
      </div>
   </div>

   <div class="chat-app" id="chatApp">

      <!-- LEFT: selected table's order -->
      <div class="chat-pane" id="chatPane">
         <div class="chat-empty">
            <i class="fas fa-utensils"></i>
            <h3>Select a table</h3>
            <p>Choose a table from the list to view and manage its order.</p>
         </div>

         <div class="chat-live">
            <div class="chat-top">
               <button type="button" class="chat-back" onclick="closeOrd()" aria-label="Back"><i class="fas fa-arrow-left"></i></button>
               <span class="chat-avatar" id="chatAvatar"></span>
               <div class="chat-title"><b id="chatName"></b><small id="chatSub"></small></div>
               <span class="badge" id="ordBadge"></span>
            </div>

            <div class="ord-body" id="ordBody">
            <?php foreach($tables_arr as $table):
               $tid = (int)$table['id'];
               $orders = mysqli_query($conn,"SELECT o.*, m.cooking_time FROM `table_orders` o LEFT JOIN `menu` m ON o.menu_id=m.id WHERE o.table_id='$tid' ORDER BY o.added_at");
               $total_r = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(price*quantity) as tot FROM `table_orders` WHERE table_id='$tid'"));
               $total   = $total_r['tot'] ?? 0;
               $item_count = mysqli_num_rows($orders);
               $is_avail = (int)$table['is_available'];
            ?>
               <div class="ord-panel" id="ord-<?php echo $tid; ?>">

                  <div class="ord-card">
                     <h4><i class="fas fa-utensils"></i> Order items</h4>
                     <?php if($item_count > 0): ?>
                     <div class="order-items">
                        <?php while($o = mysqli_fetch_assoc($orders)): ?>
                        <div class="item-row">
                           <div class="item-main">
                              <span class="item-name"><?php echo htmlspecialchars($o['item_name']); ?></span>
                              <span class="item-qty">×<?php echo (int)$o['quantity']; ?></span>
                           </div>
                           <span class="item-price">₹<?php echo number_format($o['price'] * $o['quantity'], 0); ?></span>
                           <span class="item-status status-<?php echo htmlspecialchars($o['status']); ?>"><?php echo ucfirst($o['status']); ?></span>
                           <?php if(!empty($o['show_after']) && strtotime($o['show_after']) > time()): ?>
                              <span class="delay-chip"><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($o['show_after'])); ?></span>
                           <?php endif; ?>
                           <div class="item-actions">
                              <?php if(!$o['is_delivered'] && $o['status']=='complete'): ?>
                              <form method="post" class="inline">
                                 <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                                 <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                 <button name="mark_delivered" class="btn btn-sm" title="Mark delivered"><i class="fas fa-check"></i></button>
                              </form>
                              <?php elseif($o['is_delivered']): ?>
                                 <span class="delivered-tag"><i class="fas fa-check-double"></i> Done</span>
                              <?php endif; ?>
                              <?php if($o['status'] != 'complete'): ?>
                              <form method="post" class="inline">
                                 <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                                 <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                 <button name="remind_cook" class="option-btn btn-sm" title="Remind cook"><i class="fas fa-bell"></i></button>
                              </form>
                              <?php endif; ?>
                              <?php if(!$o['is_delivered']): ?>
                              <form method="post" class="swal-confirm inline" data-msg="Remove this item?">
                                 <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                                 <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                 <button name="remove_item" class="delete-btn btn-sm" title="Remove"><i class="fas fa-trash"></i></button>
                              </form>
                              <?php endif; ?>
                           </div>
                        </div>
                        <?php endwhile; ?>
                     </div>
                     <div class="total-amount"><span>Total</span><span>₹<?php echo number_format($total, 2); ?></span></div>
                     <?php else: ?>
                        <div class="empty-orders">No items on this table yet</div>
                     <?php endif; ?>
                  </div>

                  <div class="ord-card ord-add">
                     <h4><i class="fas fa-plus"></i> Add item</h4>
                     <form method="post">
                        <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                        <input type="search" class="menu-filter-input" placeholder="Search dish..." id="ms-<?php echo $tid; ?>" oninput="filterSelectOptions('ms-<?php echo $tid; ?>', 'sel-<?php echo $tid; ?>')">
                        <div class="add-item-row">
                           <div class="form-group f2 m0">
                              <label>Menu Item</label>
                              <select name="menu_id" id="sel-<?php echo $tid; ?>" required><?php echo $menu_opts; ?></select>
                           </div>
                           <div class="form-group f0 m0">
                              <label>Qty</label>
                              <input type="number" name="quantity" value="1" min="1" max="20">
                           </div>
                           <button type="submit" name="add_item" class="btn as-e m0"><i class="fas fa-plus"></i> Add</button>
                        </div>
                     </form>
                  </div>

                  <div class="ord-card">
                     <div class="table-actions" style="margin-top:0">
                        <?php if($item_count > 0): ?>
                        <button type="button" class="option-btn" onclick="toggleForm('pay-<?php echo $tid; ?>')">
                           <i class="fas fa-money-bill-wave"></i> Payment
                        </button>
                        <form method="post" class="swal-confirm" data-msg="Clear all items from this table?">
                           <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                           <button name="clear_table" class="delete-btn"><i class="fas fa-broom"></i> Clear</button>
                        </form>
                        <?php else: ?>
                        <form method="post">
                           <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                           <input type="hidden" name="is_available" value="<?php echo $is_avail ? 0 : 1; ?>">
                           <button name="update_status" class="white-btn status-toggle-btn">
                              <?php if($is_avail): ?><i class="fas fa-lock"></i> Mark Occupied<?php else: ?><i class="fas fa-lock-open"></i> Mark Available<?php endif; ?>
                           </button>
                        </form>
                        <?php endif; ?>
                     </div>
                     <?php if($item_count > 0): ?>
                     <div class="pay-form" id="pay-<?php echo $tid; ?>">
                        <form method="post" class="pay-form-inner">
                           <input type="hidden" name="table_id" value="<?php echo $tid; ?>">
                           <select name="bill_payment">
                              <option value="cash">Cash</option>
                              <option value="upi">UPI</option>
                              <option value="credit_card">Credit Card</option>
                           </select>
                           <button name="print_bill" class="btn"><i class="fas fa-print"></i> Print Bill &amp; Clear</button>
                        </form>
                     </div>
                     <?php endif; ?>
                  </div>

               </div>
            <?php endforeach; ?>
            </div>
         </div>
      </div>

      <!-- RIGHT: table list -->
      <aside class="chat-list">
         <div class="chat-list-head">
            <h3>Tables <span><?php echo $total_rows; ?> total</span></h3>
            <div class="chat-search"><i class="fas fa-search"></i><input type="text" id="chatSearch" placeholder="Search table…" autocomplete="off"></div>
         </div>
         <div class="chat-items">
         <?php foreach($tables_arr as $tb):
            $ref  = (int)$tb['id'];
            $tnum = htmlspecialchars($tb['table_number']);
            $free = (int)$tb['is_available'];
            $status = $free ? 'Available' : 'Occupied';
            $cnt = (int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM `table_orders` WHERE table_id='$ref'"))['c'];
            $total = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(price*quantity) t FROM `table_orders` WHERE table_id='$ref'"))['t'] ?? 0;
            $names = [];
            $nq = mysqli_query($conn,"SELECT item_name, quantity FROM `table_orders` WHERE table_id='$ref' ORDER BY added_at LIMIT 3");
            while($n = mysqli_fetch_assoc($nq)) $names[] = $n['item_name'].' ×'.(int)$n['quantity'];
            $preview = $names ? htmlspecialchars(implode(', ', $names)) : 'No orders yet';
            $seats = (int)$tb['capacity'];
         ?>
            <button type="button" class="chat-item<?php echo $free ? '' : ' busy'; ?>" data-id="<?php echo $ref; ?>"
                    data-name="<?php echo 'Table '.$tnum; ?>" data-short="<?php echo $tnum; ?>" data-sub="<?php echo $seats.' seats'; ?>"
                    data-badge="<?php echo $status; ?>" data-badge-cls="<?php echo $free ? 'success' : 'warning'; ?>"
                    data-search="<?php echo strtolower('table '.$tnum.' '.$status); ?>" onclick="openOrd(<?php echo $ref; ?>)">
               <span class="chat-avatar"><?php echo $tnum; ?></span>
               <span class="ci-main">
                  <span class="ci-row"><b><?php echo 'Table '.$tnum; ?></b><small><?php echo $seats; ?> seats</small></span>
                  <span class="ci-last"><?php echo $preview; ?></span>
                  <span class="ci-meta"><span class="badge <?php echo $free?'success':'warning'; ?>"><?php echo $status; ?></span> · <?php echo $cnt; ?> items · <strong>₹<?php echo number_format($total,2); ?></strong></span>
               </span>
            </button>
         <?php endforeach; ?>
            <div class="chat-none" id="chatNone" style="display:<?php echo $total_rows ? 'none' : 'block'; ?>">No table found</div>
         </div>
      </aside>
   </div>
</section>
<?php endif; ?>

<?php include 'footer.php'; ?>
<script>window.ORD = { open: <?php echo (int)$sel; ?> };</script>
<script src="js/order_panel.js?v=<?php echo filemtime(__DIR__.'/js/order_panel.js'); ?>"></script>
</body>
</html>
