<?php
include 'config.php';
session_start();
if(!isset($_SESSION['waiter_id'])){ header('location:waiter_login.php'); exit; }
$wid   = $_SESSION['waiter_id'];
$wname = $_SESSION['waiter_name'];
$today = date('Y-m-d');

$total_orders    = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `table_orders` WHERE waiter_id='$wid' AND DATE(added_at)='$today'"));
$total_parcels   = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `parcel_orders` WHERE waiter_id='$wid' AND DATE(added_at)='$today'"));
$total_delivered = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `table_orders` WHERE waiter_id='$wid' AND DATE(added_at)='$today' AND is_delivered=0"));
$earn_q          = mysqli_query($conn,"SELECT SUM(price*quantity) as total FROM `table_orders` WHERE waiter_id='$wid' AND DATE(added_at)='$today' AND payment_done=0");
$total_earning   = mysqli_fetch_assoc($earn_q)['total'] ?? 0;

$recent = mysqli_query($conn,"SELECT t.*, tb.table_number FROM `table_orders` t JOIN `tables` tb ON t.table_id=tb.id WHERE t.waiter_id='$wid' AND DATE(t.added_at)='$today' ORDER BY t.added_at DESC LIMIT 20");

$hour = (int)date('H');
$greeting = $hour < 12 ? 'Morning' : ($hour < 17 ? 'Afternoon' : 'Evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Waiter Dashboard - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   </head>
<body>
<?php include 'waiter_header.php'; ?>

<section class="wd-shell">

   <!-- Soft welcome bar -->
   <div class="wd-welcome no-print">
      <div class="wd-welcome-text">
         <h1>Good <?php echo $greeting; ?>, <?php echo htmlspecialchars($wname); ?></h1>
         <p>Hope you're having a great service!</p>
      </div>
      <div class="wd-welcome-meta">
         <div class="wd-date">
            <i class="fas fa-calendar-alt"></i>
            <?php echo date('l, d M Y'); ?>
            <span>·</span>
            <i class="fas fa-clock"></i>
            <?php echo date('h:i A'); ?>
         </div>
         <div class="wd-actions">
            <a href="waiter_tables.php" class="wd-btn wd-btn-primary"><i class="fas fa-chair"></i> Open Tables</a>
            <a href="waiter_parcel.php" class="wd-btn wd-btn-outline"><i class="fas fa-box"></i> Parcels</a>
            <button type="button" onclick="printReport()" class="wd-btn wd-btn-outline"><i class="fas fa-print"></i> Print</button>
         </div>
      </div>
   </div>

   <!-- Soft stats -->
   <div class="wd-stats">
      <div class="wd-stat">
         <div class="wd-stat-icon tables"><i class="fas fa-receipt"></i></div>
         <div>
            <div class="wd-stat-val"><?php echo $total_orders; ?></div>
            <div class="wd-stat-lbl">Table Orders</div>
         </div>
      </div>
      <div class="wd-stat">
         <div class="wd-stat-icon parcels"><i class="fas fa-box"></i></div>
         <div>
            <div class="wd-stat-val"><?php echo $total_parcels; ?></div>
            <div class="wd-stat-lbl">Parcel Orders</div>
         </div>
      </div>
      <div class="wd-stat">
         <div class="wd-stat-icon pending"><i class="fas fa-exclamation-circle"></i></div>
         <div>
            <div class="wd-stat-val"><?php echo $total_delivered; ?></div>
            <div class="wd-stat-lbl">Not Delivered</div>
         </div>
      </div>
      <div class="wd-stat">
         <div class="wd-stat-icon pay"><i class="fas fa-rupee-sign"></i></div>
         <div>
            <div class="wd-stat-val">₹<?php echo number_format((float)$total_earning, 0); ?></div>
            <div class="wd-stat-lbl">Pending Pay</div>
         </div>
      </div>
   </div>

   <!-- Orders section -->
   <div class="wd-section-head">
      <h2>Today's Orders</h2>
      <a href="waiter_tables.php" class="no-print">View All <i class="fas fa-arrow-right fs2"></i></a>
   </div>

   <div class="report-print-area" id="report-area">
      <h2 class="print-only">Today's Orders - <?php echo htmlspecialchars($wname); ?> · <?php echo date("d M Y"); ?></h2>
   <?php if(mysqli_num_rows($recent) > 0): ?>
      <div class="wd-orders">
      <?php while($r = mysqli_fetch_assoc($recent)):
         $status = strtolower($r['status'] ?? '');
         $badgeClass = 'info';
         if($status === 'complete' || $status === 'served') $badgeClass = 'ok';
         elseif($status === 'cooking' || $status === 'preparing') $badgeClass = 'warn';
         elseif($status === 'cancelled') $badgeClass = 'danger';
      ?>
         <div class="wd-order">
            <div class="wd-order-top">
               <span class="wd-order-table"><i class="fas fa-chair"></i> Table <?php echo htmlspecialchars($r['table_number']); ?></span>
               <span class="wd-order-time"><?php echo date('h:i A', strtotime($r['added_at'])); ?></span>
            </div>
            <h3 class="wd-order-item"><?php echo htmlspecialchars($r['item_name']); ?></h3>
            <div class="wd-order-meta">
               <span><i class="fas fa-hashtag"></i> ×<?php echo (int)$r['quantity']; ?></span>
               <span><i class="fas fa-rupee-sign"></i> <?php echo number_format($r['price'] * $r['quantity'], 2); ?></span>
            </div>
            <div class="wd-order-foot">
               <div class="flex wrap ai-c g1">
                  <span class="wd-badge <?php echo $badgeClass; ?>"><?php echo ucfirst($r['status']); ?></span>
                  <?php if($r['is_delivered']): ?>
                     <span class="wd-badge ok"><i class="fas fa-check"></i> Delivered</span>
                  <?php else: ?>
                     <span class="wd-badge danger"><i class="fas fa-times"></i> Not Delivered</span>
                  <?php endif; ?>
               </div>
               <span class="wd-pay"><?php echo ucfirst($r['payment_method'] ?? '—'); ?></span>
            </div>
         </div>
      <?php endwhile; ?>
      </div>
   <?php else: ?>
      <div class="wd-empty">
         <i class="fas fa-inbox"></i>
         <p>No orders today yet.</p>
         <a href="waiter_tables.php" class="wd-btn wd-btn-primary no-print"><i class="fas fa-plus"></i> Take First Order</a>
      </div>
   <?php endif; ?>
   </div>

</section>

<?php include 'footer.php'; ?>
<script>
function printReport(){ dfPrint('report-area'); }
</script>
</body>
</html>
