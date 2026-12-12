<?php
include 'config.php';
session_start();
if(!isset($_SESSION['waiter_id'])){ header('location:waiter_login.php'); exit; }
$wid   = $_SESSION['waiter_id'];
$wname = $_SESSION['waiter_name'];
$today = date('Y-m-d');

// ── STEP 1: Create new parcel box ──
if(isset($_POST['add_parcel'])){
   $cname  = mysqli_real_escape_string($conn, $_POST['customer_name'] ?? '');
   $cphone = mysqli_real_escape_string($conn, $_POST['customer_phone'] ?? '');
   $last   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MAX(parcel_number) as mx FROM `parcels`"));
   $pnum   = ($last['mx'] ?? 0) + 1;
   mysqli_query($conn,"INSERT INTO `parcels`(parcel_number,customer_name,customer_phone) VALUES('$pnum','$cname','$cphone')");
   $message[] = "Parcel #$pnum created! Now add items to it below.";
   $highlight = $pnum;
}

// ── STEP 2: Add item to an existing parcel ──
if(isset($_POST['add_parcel_item'])){
   $pnum = intval($_POST['parcel_number']);
   $mid  = intval($_POST['menu_id']);
   $qty  = intval($_POST['quantity']);
   $mrow = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM `menu` WHERE id='$mid'"));
   if($mrow){
      mysqli_query($conn,"INSERT INTO `parcel_orders`(parcel_number,waiter_id,waiter_name,menu_id,item_name,price,quantity) VALUES('$pnum','$wid','$wname','$mid','{$mrow['name']}','{$mrow['price']}','$qty')");
      $message[] = "'{$mrow['name']}' added to Parcel #$pnum!";
      $highlight = $pnum;
   }
}

// ── Remove item ──
if(isset($_POST['remove_parcel_item'])){
   $oid  = intval($_POST['order_id']);
   $pnum = intval($_POST['parcel_number']);
   mysqli_query($conn,"DELETE FROM `parcel_orders` WHERE id='$oid'");
   $message[] = 'Item removed!';
   $highlight = $pnum;
}

// ── Mark delivered ──
if(isset($_POST['mark_delivered'])){
   $oid  = intval($_POST['order_id']);
   $pnum = intval($_POST['parcel_number']);
   mysqli_query($conn,"UPDATE `parcel_orders` SET is_delivered=1 WHERE id='$oid'");
   $message[] = 'Item marked as delivered!';
   $highlight = $pnum;
}

// ── Print bill & close parcel ──
if(isset($_POST['print_parcel_bill'])){
   $pnum    = intval($_POST['parcel_number']);
   $total_q = mysqli_query($conn,"SELECT SUM(price*quantity) as tot FROM `parcel_orders` WHERE parcel_number='$pnum'");
   $tot_r   = mysqli_fetch_assoc($total_q);
   $total   = $tot_r['tot'] ?? 0;
   $method  = mysqli_real_escape_string($conn, $_POST['bill_payment'] ?? 'cash');
   mysqli_query($conn,"INSERT INTO `bills`(type,ref_id,total_amount,payment_method) VALUES('parcel','$pnum','$total','$method')");
   mysqli_query($conn,"UPDATE `parcel_orders` SET payment_method='$method', payment_done=1 WHERE parcel_number='$pnum'");
   $items_q = mysqli_query($conn,"SELECT * FROM `parcel_orders` WHERE parcel_number='$pnum'");
   $bill_items = [];
   while($r = mysqli_fetch_assoc($items_q)) $bill_items[] = $r;
   $prow = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM `parcels` WHERE parcel_number='$pnum' LIMIT 1"));
   $_SESSION['parcel_bill'] = [
      'pnum'   => $pnum,
      'items'  => $bill_items,
      'total'  => $total,
      'method' => $method,
      'time'   => date('d M Y h:i A'),
      'cname'  => $prow['customer_name'] ?? '',
      'cphone' => $prow['customer_phone'] ?? '',
   ];
   $save_items = mysqli_query($conn,"SELECT * FROM `parcel_orders` WHERE parcel_number='$pnum'");
   $cname  = mysqli_real_escape_string($conn, $prow['customer_name']  ?? '');
   $cphone = mysqli_real_escape_string($conn, $prow['customer_phone'] ?? '');
   while($si = mysqli_fetch_assoc($save_items)){
      $subtotal = $si['price'] * $si['quantity'];
      $safe_item  = mysqli_real_escape_string($conn, $si['item_name']);
      $safe_wname = mysqli_real_escape_string($conn, $si['waiter_name']);
      $safe_method2 = mysqli_real_escape_string($conn, $method);
      mysqli_query($conn,"INSERT INTO `complete_orders`
         (order_type, ref_id, waiter_id, waiter_name, menu_id, item_name, price, quantity, subtotal, payment_method, bill_total, customer_name, customer_phone)
         VALUES('parcel','$pnum','{$si['waiter_id']}','$safe_wname','{$si['menu_id']}','$safe_item','{$si['price']}','{$si['quantity']}','$subtotal','$safe_method2','$total','$cname','$cphone')");
   }
   mysqli_query($conn,"DELETE FROM `parcel_orders` WHERE parcel_number='$pnum'");
   mysqli_query($conn,"UPDATE `parcels` SET is_active=0 WHERE parcel_number='$pnum'");
   header('location:waiter_parcel.php?print=1'); exit;
}

// ── Reset / cancel parcel ──
if(isset($_POST['reset_parcel'])){
   $pnum = intval($_POST['parcel_number']);
   mysqli_query($conn,"DELETE FROM `parcel_orders` WHERE parcel_number='$pnum'");
   mysqli_query($conn,"UPDATE `parcels` SET is_active=0 WHERE parcel_number='$pnum'");
   $message[] = "Parcel #$pnum cancelled!";
}

// ── Data ──
$parcels       = mysqli_query($conn,"SELECT * FROM `parcels` WHERE is_active=1 ORDER BY parcel_number");
$total_active  = mysqli_num_rows($parcels);
$total_deliver = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `complete_orders` WHERE order_type='parcel' AND DATE(billed_date)='$today' AND waiter_id = $wid"));
$total_pending = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `parcel_orders` WHERE is_delivered=0 AND DATE(added_at)='$today'"));
$bill_data     = isset($_GET['print']) ? ($_SESSION['parcel_bill'] ?? null) : null;
if($bill_data) unset($_SESSION['parcel_bill']);
$highlight     = $highlight ?? 0;

$parcels_arr = [];
while($p = mysqli_fetch_assoc($parcels)) $parcels_arr[] = $p;

// parcel to keep open after an action
$sel = $highlight ?: intval($_GET['p'] ?? 0);

$menu_opts = '';
$menu_items = mysqli_query($conn,"SELECT * FROM `menu` WHERE is_available=1 ORDER BY category,name");
$cur = '';
while($mi = mysqli_fetch_assoc($menu_items)){
   if($cur != $mi['category']){ if($cur) $menu_opts .= '</optgroup>'; $menu_opts .= '<optgroup label="'.htmlspecialchars($mi['category']).'">'; $cur = $mi['category']; }
   $menu_opts .= '<option value="'.$mi['id'].'">'.htmlspecialchars($mi['name']).' — ₹'.$mi['price'].'</option>';
}
if($cur) $menu_opts .= '</optgroup>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Parcels - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css?v=<?php echo filemtime(__DIR__.'/css/style.css'); ?>">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include 'waiter_header.php'; ?>

<?php if(isset($message)){ foreach($message as $msg){ echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove();"></i></div>'; } } ?>

<?php if($bill_data): ?>
<section>
   <div class="page-head">
      <span class="page-kicker"><i class="fas fa-receipt"></i> Parcel Bill</span>
      <h1>Parcel #<?php echo (int)$bill_data['pnum']; ?></h1>
   </div>
   <div class="box mx-auto mw-m" id="parcel-bill-print">
      <h3 class="mb1 tc">DineFlow · Parcel Bill</h3>
      <p class="tc fs2 c-mute">
         <?php echo htmlspecialchars($bill_data['time']); ?><br>
         <?php if(!empty($bill_data['cname'])): ?>Customer: <?php echo htmlspecialchars($bill_data['cname']); ?><?php endif; ?>
         <?php if(!empty($bill_data['cphone'])): ?> · <?php echo htmlspecialchars($bill_data['cphone']); ?><?php endif; ?>
      </p>
      <table class="mt3">
         <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
         <tbody>
         <?php foreach($bill_data['items'] as $bi): ?>
            <tr>
               <td><?php echo htmlspecialchars($bi['item_name']); ?></td>
               <td><?php echo (int)$bi['quantity']; ?></td>
               <td>₹<?php echo number_format($bi['price'],2); ?></td>
               <td>₹<?php echo number_format($bi['price']*$bi['quantity'],2); ?></td>
            </tr>
         <?php endforeach; ?>
         </tbody>
      </table>
      <div class="total-amount tr">Total: ₹<?php echo number_format($bill_data['total'],2); ?></div>
      <p class="mt2 tc fs2">Payment: <?php echo ucfirst($bill_data['method']); ?></p>
   </div>
   <div class="no-print flex jc-c g2 mt4">
      <button onclick="window.print()" class="btn"><i class="fas fa-print"></i> Print Bill</button>
      <a href="waiter_parcel.php" class="white-btn"><i class="fas fa-arrow-left"></i> Back</a>
   </div>
</section>
<?php else: ?>

<section class="waiter-tables-page waiter-parcel-page">
   <div class="page-head">
      <span class="page-kicker"><i class="fas fa-box"></i> Takeaway</span>
      <h1>Parcel Orders</h1>
      <p class="page-date">Empty = green · With items = terracotta · Select a parcel to manage its order</p>
   </div>

   <div class="bento-grid cols-3">
      <div class="bento-tile">
         <div class="b-icon"><i class="fas fa-box-open"></i></div>
         <div class="b-value"><?php echo $total_active; ?></div>
         <div class="b-label">Active Parcels</div>
      </div>
      <div class="bento-tile green">
         <div class="b-icon"><i class="fas fa-truck"></i></div>
         <div class="b-value"><?php echo $total_deliver; ?></div>
         <div class="b-label">Delivered Today</div>
      </div>
      <div class="bento-tile orange">
         <div class="b-icon"><i class="fas fa-hourglass-half"></i></div>
         <div class="b-value"><?php echo $total_pending; ?></div>
         <div class="b-label">Pending Items</div>
      </div>
   </div>

   <!-- Create new parcel -->
   <div class="box new-parcel-box">
      <h3><i class="fas fa-plus-circle c-o"></i> New Parcel</h3>
      <form method="post" class="new-parcel-form">
         <div class="form-group f1 mw-in m0">
            <label>Customer name</label>
            <input type="text" name="customer_name" placeholder="Optional">
         </div>
         <div class="form-group f1 mw-in m0">
            <label>Phone</label>
            <input type="text" name="customer_phone" placeholder="Optional">
         </div>
         <button type="submit" name="add_parcel" class="btn"><i class="fas fa-box"></i> Create Parcel</button>
      </form>
   </div>

   <div class="chat-app" id="chatApp">

      <!-- LEFT: selected parcel's order -->
      <div class="chat-pane" id="chatPane">
         <div class="chat-empty">
            <i class="fas fa-box-open"></i>
            <h3>Select a parcel</h3>
            <p>Choose a parcel from the list to view and manage its order, or create a new one.</p>
         </div>

         <div class="chat-live">
            <div class="chat-top">
               <button type="button" class="chat-back" onclick="closeOrd()" aria-label="Back"><i class="fas fa-arrow-left"></i></button>
               <span class="chat-avatar" id="chatAvatar"></span>
               <div class="chat-title"><b id="chatName"></b><small id="chatSub"></small></div>
               <span class="badge" id="ordBadge"></span>
            </div>

            <div class="ord-body" id="ordBody">
            <?php foreach($parcels_arr as $p):
               $pnum = (int)$p['parcel_number'];
               $orders = mysqli_query($conn,"SELECT * FROM `parcel_orders` WHERE parcel_number='$pnum' ORDER BY added_at");
               $total = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(price*quantity) as tot FROM `parcel_orders` WHERE parcel_number='$pnum'"))['tot'] ?? 0;
               $item_count = mysqli_num_rows($orders);
            ?>
               <div class="ord-panel" id="ord-<?php echo $pnum; ?>">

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
                           <span class="item-price">₹<?php echo number_format($o['price']*$o['quantity'], 0); ?></span>
                           <div class="item-actions">
                              <?php if(!$o['is_delivered']): ?>
                              <form method="post" class="inline">
                                 <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                 <input type="hidden" name="parcel_number" value="<?php echo $pnum; ?>">
                                 <button type="submit" name="mark_delivered" class="btn btn-sm" title="Mark delivered"><i class="fas fa-check"></i></button>
                              </form>
                              <form method="post" class="swal-confirm inline" data-msg="Remove this item?">
                                 <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                                 <input type="hidden" name="parcel_number" value="<?php echo $pnum; ?>">
                                 <button type="submit" name="remove_parcel_item" class="delete-btn btn-sm" title="Remove"><i class="fas fa-trash"></i></button>
                              </form>
                              <?php else: ?>
                              <span class="delivered-tag"><i class="fas fa-check-double"></i> Done</span>
                              <?php endif; ?>
                           </div>
                        </div>
                        <?php endwhile; ?>
                     </div>
                     <div class="total-amount"><span>Total</span><span>₹<?php echo number_format($total, 2); ?></span></div>
                     <?php else: ?>
                     <div class="empty-orders">No items on this parcel yet</div>
                     <?php endif; ?>
                  </div>

                  <div class="ord-card ord-add">
                     <h4><i class="fas fa-plus"></i> Add item</h4>
                     <form method="post">
                        <input type="hidden" name="parcel_number" value="<?php echo $pnum; ?>">
                        <input type="search" class="menu-filter-input" placeholder="Search dish..." id="pms-<?php echo $pnum; ?>" oninput="filterSelectOptions('pms-<?php echo $pnum; ?>', 'psel-<?php echo $pnum; ?>')">
                        <div class="add-item-row">
                           <div class="form-group f2 m0">
                              <label>Menu item</label>
                              <select name="menu_id" id="psel-<?php echo $pnum; ?>" required><?php echo $menu_opts; ?></select>
                           </div>
                           <div class="form-group f0 m0">
                              <label>Qty</label>
                              <input type="number" name="quantity" value="1" min="1" max="30">
                           </div>
                           <button type="submit" name="add_parcel_item" class="btn as-e m0"><i class="fas fa-plus"></i> Add</button>
                        </div>
                     </form>
                  </div>

                  <div class="ord-card">
                     <div class="table-actions" style="margin-top:0">
                        <?php if($item_count > 0): ?>
                        <button type="button" class="option-btn" onclick="toggleForm('ppay-<?php echo $pnum; ?>')">
                           <i class="fas fa-money-bill-wave"></i> Payment
                        </button>
                        <?php endif; ?>
                        <form method="post" class="swal-confirm" data-msg="Cancel Parcel #<?php echo $pnum; ?> and remove all items?">
                           <input type="hidden" name="parcel_number" value="<?php echo $pnum; ?>">
                           <button type="submit" name="reset_parcel" class="delete-btn"><i class="fas fa-times"></i> Cancel</button>
                        </form>
                     </div>
                     <?php if($item_count > 0): ?>
                     <div class="pay-form" id="ppay-<?php echo $pnum; ?>">
                        <form method="post" class="pay-form-inner">
                           <input type="hidden" name="parcel_number" value="<?php echo $pnum; ?>">
                           <select name="bill_payment">
                              <option value="cash">Cash</option>
                              <option value="upi">UPI</option>
                              <option value="credit_card">Card</option>
                           </select>
                           <button type="submit" name="print_parcel_bill" class="btn"><i class="fas fa-print"></i> Bill &amp; Close</button>
                        </form>
                     </div>
                     <?php endif; ?>
                  </div>

               </div>
            <?php endforeach; ?>
            </div>
         </div>
      </div>

      <!-- RIGHT: parcel list -->
      <aside class="chat-list">
         <div class="chat-list-head">
            <h3>Parcels <span><?php echo $total_active; ?> total</span></h3>
            <div class="chat-search"><i class="fas fa-search"></i><input type="text" id="chatSearch" placeholder="Search parcel…" autocomplete="off"></div>
         </div>
         <div class="chat-items">
         <?php foreach($parcels_arr as $p):
            $ref  = (int)$p['parcel_number'];
            $cust = trim($p['customer_name'] ?? '');
            $phone = trim($p['customer_phone'] ?? '');
            $cnt = (int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM `parcel_orders` WHERE parcel_number='$ref'"))['c'];
            $total = mysqli_fetch_assoc(mysqli_query($conn,"SELECT SUM(price*quantity) t FROM `parcel_orders` WHERE parcel_number='$ref'"))['t'] ?? 0;
            $names = [];
            $nq = mysqli_query($conn,"SELECT item_name, quantity FROM `parcel_orders` WHERE parcel_number='$ref' ORDER BY added_at LIMIT 3");
            while($n = mysqli_fetch_assoc($nq)) $names[] = $n['item_name'].' ×'.(int)$n['quantity'];
            $preview = $names ? htmlspecialchars(implode(', ', $names)) : 'No orders yet';
            $has = $cnt > 0;
            $sub = $cust !== '' ? $cust : 'Takeaway order';
            if($phone !== '') $sub .= ' · '.$phone;
         ?>
            <button type="button" class="chat-item<?php echo $has ? ' busy' : ''; ?>" data-id="<?php echo $ref; ?>"
                    data-name="<?php echo 'Parcel #'.$ref; ?>" data-short="<?php echo '#'.$ref; ?>" data-sub="<?php echo htmlspecialchars($sub); ?>"
                    data-badge="<?php echo $has ? $cnt.' item'.($cnt!=1?'s':'') : 'Empty'; ?>" data-badge-cls="<?php echo $has ? 'warning' : 'success'; ?>"
                    data-search="<?php echo htmlspecialchars('parcel '.$ref.' '.strtolower($cust).' '.$phone); ?>" onclick="openOrd(<?php echo $ref; ?>)">
               <span class="chat-avatar"><?php echo '#'.$ref; ?></span>
               <span class="ci-main">
                  <span class="ci-row"><b><?php echo 'Parcel #'.$ref; ?></b><small><?php echo $cust !== '' ? htmlspecialchars($cust) : ''; ?></small></span>
                  <span class="ci-last"><?php echo $preview; ?></span>
                  <span class="ci-meta"><span class="badge <?php echo $has?'warning':'success'; ?>"><?php echo $has ? 'In progress' : 'Empty'; ?></span> · <?php echo $cnt; ?> items · <strong>₹<?php echo number_format($total,2); ?></strong></span>
               </span>
            </button>
         <?php endforeach; ?>
            <div class="chat-none" id="chatNone" style="display:<?php echo $total_active ? 'none' : 'block'; ?>">No active parcels — tap “New parcel”</div>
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
