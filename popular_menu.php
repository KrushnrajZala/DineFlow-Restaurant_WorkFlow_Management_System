<?php
include 'config.php';
session_start();

/* ---------- 1. Check who is logged in ---------- */
if(isset($_SESSION['admin_id'])){
   $role = 'admin';
} elseif(isset($_SESSION['waiter_id'])){
   $role = 'waiter';
} elseif(isset($_SESSION['cook_id'])){
   $role = 'cook';
} else {
   header('location:index.php'); exit;
}
$header_file = $role.'_header.php';

/* ---------- 2. Read filters (only allowed values) ---------- */
$filter = $_GET['filter'] ?? 'all';   // all / table / parcel
$period = $_GET['period'] ?? 'all';   // all / today / week / month
if(!in_array($filter, ['all','table','parcel']))        $filter = 'all';
if(!in_array($period, ['all','today','week','month']))  $period = 'all';

/* ---------- 3. Helper functions ---------- */

// Date condition for the given column
function dateCondition($period, $column){
   if($period == 'today') return "AND DATE($column) = CURDATE()";
   if($period == 'week')  return "AND $column >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
   if($period == 'month') return "AND $column >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
   return '';
}

// All order rows: active orders + billed history
function orderSource($filter, $period){
   $active = dateCondition($period, 'added_at');    // active orders
   $billed = dateCondition($period, 'billed_at');   // complete_orders
   $parts  = [];

   if($filter != 'parcel'){
      $parts[] = "SELECT menu_id, item_name, quantity, price*quantity AS revenue
                  FROM table_orders WHERE 1 $active";
   }
   if($filter != 'table'){
      $parts[] = "SELECT menu_id, item_name, quantity, price*quantity AS revenue
                  FROM parcel_orders WHERE 1 $active";
   }
   $type = $filter == 'all' ? '' : "AND order_type='$filter'";
   $parts[] = "SELECT menu_id, item_name, quantity, subtotal AS revenue
               FROM complete_orders WHERE 1 $type $billed";

   return implode(' UNION ALL ', $parts);
}

// Run a query and return all rows
function fetchRows($conn, $sql){
   return mysqli_fetch_all(mysqli_query($conn, $sql), MYSQLI_ASSOC);
}

/* ---------- 4. Get data ---------- */
$source = orderSource($filter, $period);

$items = fetchRows($conn,
   "SELECT menu_id, item_name, SUM(quantity) AS total_qty,
           COUNT(*) AS order_count, SUM(revenue) AS revenue
    FROM ($source) o
    GROUP BY menu_id, item_name
    ORDER BY total_qty DESC");

$cats = fetchRows($conn,
   "SELECT m.category, SUM(o.quantity) AS qty
    FROM ($source) o
    LEFT JOIN menu m ON o.menu_id = m.id
    GROUP BY m.category
    ORDER BY qty DESC");

/* ---------- 5. Totals and popular / less popular ---------- */
$total_items   = count($items);
$total_orders  = array_sum(array_column($items, 'total_qty'));
$total_revenue = array_sum(array_column($items, 'revenue'));

$mid          = max(1, (int)ceil($total_items / 2));
$popular      = array_slice($items, 0, $mid);
$less_popular = array_slice($items, $mid);

/* ---------- 6. Chart data ---------- */
$chart_top    = array_slice($items, 0, 8);
$chartLabels  = array_column($chart_top, 'item_name');
$chartQty     = array_map('intval', array_column($chart_top, 'total_qty'));
$chartRevenue = array_map('floatval', array_column($chart_top, 'revenue'));
$catLabels    = array_map(fn($c) => $c['category'] ?? 'Unknown', $cats);
$catQty       = array_map('intval', array_column($cats, 'qty'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Popular Menu - DineFlow</title>
   <link rel="icon" type="image/png" href="images/favicon.png">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
   </head>
<body>
<?php include $header_file; ?>

<section>
   <div class="page-head">
      <span class="page-kicker"><i class="fas fa-chart-bar"></i> Analytics</span>
      <h1><i class="fas fa-chart-bar"></i> Popular Menu Items</h1>
      <p class="page-date">Sales performance across your menu</p>
   </div>

   <!-- Summary -->
   <div class="bento-grid cols-3">
      <div class="bento-tile">
         <div class="b-icon"><i class="fas fa-utensils"></i></div>
         <div class="b-value"><?php echo $total_items; ?></div>
         <div class="b-label">Items Ordered</div>
      </div>
      <div class="bento-tile green">
         <div class="b-icon"><i class="fas fa-boxes"></i></div>
         <div class="b-value"><?php echo number_format($total_orders); ?></div>
         <div class="b-label">Total Qty Ordered</div>
      </div>
      <div class="bento-tile orange">
         <div class="b-icon"><i class="fas fa-rupee-sign"></i></div>
         <div class="b-value">₹<?php echo number_format($total_revenue, 2); ?></div>
         <div class="b-label">Total Revenue</div>
      </div>
   </div>

   <!-- Filters -->
   <div class="filter-row">
      <span class="flabel">Period:</span>
      <a href="?filter=<?php echo $filter; ?>&period=all"   class="<?php echo $period=='all'  ?'active':''; ?>">All Time</a>
      <a href="?filter=<?php echo $filter; ?>&period=today" class="<?php echo $period=='today'?'active':''; ?>">Today</a>
      <a href="?filter=<?php echo $filter; ?>&period=week"  class="<?php echo $period=='week' ?'active':''; ?>">Last 7 Days</a>
      <a href="?filter=<?php echo $filter; ?>&period=month" class="<?php echo $period=='month'?'active':''; ?>">Last 30 Days</a>
      &nbsp;|&nbsp;
      <span class="flabel">Source:</span>
      <a href="?filter=all&period=<?php echo $period; ?>"    class="<?php echo $filter=='all'   ?'active':''; ?>">All</a>
      <a href="?filter=table&period=<?php echo $period; ?>"  class="<?php echo $filter=='table' ?'active':''; ?>">Table Only</a>
      <a href="?filter=parcel&period=<?php echo $period; ?>" class="<?php echo $filter=='parcel'?'active':''; ?>">Parcel Only</a>
   </div>

   <?php if($total_items == 0): ?>
      <div class="empty"><i class="fas fa-chart-bar"></i> No order data found for the selected filters.</div>
   <?php else: ?>

   <!-- Charts -->
   <div class="chart-grid">
      <div class="chart-card">
         <div class="chart-card-head"><h3><i class="fas fa-fire c-o"></i> Top Sellers — Qty vs Revenue</h3></div>
         <canvas id="topItemsChart"></canvas>
      </div>
      <div class="chart-card">
         <div class="chart-card-head"><h3><i class="fas fa-tags"></i> Category Share</h3></div>
         <canvas id="categoryChart"></canvas>
      </div>
   </div>

   <!-- Most Popular -->
   <div class="zone-head">
      <div class="zone-icon"><i class="fas fa-fire"></i></div>
      <h2>Most Popular Items</h2>
      <div class="zone-rule"></div>
   </div>
   <div class="table-container">
      <table class="table">
         <thead>
            <tr><th>Rank</th><th>Item Name</th><th>Total Ordered (Qty)</th><th>Times Ordered</th><th>Revenue</th><th>Popularity</th></tr>
         </thead>
         <tbody>
         <?php
         $max_qty = $items[0]['total_qty'] ?? 1;
         foreach($popular as $i => $item){
            $rank = $i + 1;
            $rank_class = $rank == 1 ? 'top1' : ($rank == 2 ? 'top2' : ($rank == 3 ? 'top3' : ''));
            $pct = $max_qty > 0 ? ($item['total_qty'] / $max_qty * 100) : 0;
         ?>
         <tr>
            <td><span class="rank-pill <?php echo $rank_class; ?>"><?php echo $rank == 1 ? '🥇' : ($rank == 2 ? '🥈' : ($rank == 3 ? '🥉' : $rank)); ?></span></td>
            <td><strong><?php echo htmlspecialchars($item['item_name']); ?></strong></td>
            <td><strong class="fs4 c-o"><?php echo number_format($item['total_qty']); ?></strong></td>
            <td><?php echo number_format($item['order_count']); ?> orders</td>
            <td>₹<?php echo number_format($item['revenue'], 2); ?></td>
            <td>
               <div class="flex ai-c g2">
                  <div class="bar-wrap"><div class="bar-fill pop-bar" data-w="<?php echo $pct; ?>"></div></div>
                  <span class="fs1 c-mute"><?php echo round($pct); ?>%</span>
               </div>
            </td>
         </tr>
         <?php } ?>
         </tbody>
      </table>
   </div>

   <!-- Less Popular -->
   <?php if(!empty($less_popular)): ?>
   <div class="zone-head">
      <div class="zone-icon"><i class="fas fa-arrow-down"></i></div>
      <h2>Less Popular Items</h2>
      <div class="zone-rule"></div>
   </div>
   <div class="table-container">
      <table class="table">
         <thead>
            <tr><th>Rank</th><th>Item Name</th><th>Total Ordered (Qty)</th><th>Times Ordered</th><th>Revenue</th><th>Popularity</th></tr>
         </thead>
         <tbody>
         <?php
         foreach($less_popular as $i => $item){
            $rank = $mid + $i + 1;
            $pct  = $max_qty > 0 ? ($item['total_qty'] / $max_qty * 100) : 0;
         ?>
         <tr>
            <td><span class="rank-pill"><?php echo $rank; ?></span></td>
            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
            <td><strong class="fs4 c-soft"><?php echo number_format($item['total_qty']); ?></strong></td>
            <td><?php echo number_format($item['order_count']); ?> orders</td>
            <td>₹<?php echo number_format($item['revenue'], 2); ?></td>
            <td>
               <div class="flex ai-c g2">
                  <div class="bar-wrap"><div class="bar-fill less-bar" data-w="<?php echo $pct; ?>"></div></div>
                  <span class="fs1 c-mute"><?php echo round($pct); ?>%</span>
               </div>
            </td>
         </tr>
         <?php } ?>
         </tbody>
      </table>
   </div>
   <?php endif; ?>

   <!-- Category Breakdown tiles -->
   <?php if(!empty($cats)): ?>
   <div class="zone-head">
      <div class="zone-icon"><i class="fas fa-tags"></i></div>
      <h2>Category Breakdown</h2>
      <div class="zone-rule"></div>
   </div>
   <div class="bento-grid">
   <?php
   $max_cat = $cats[0]['qty'] ?? 1;
   $tileColors = ['orange','green','blue','red',''];
   foreach($cats as $ci => $cat){
      $cpct = $max_cat > 0 ? round($cat['qty'] / $max_cat * 100) : 0;
      $tc = $tileColors[$ci % count($tileColors)];
   ?>
   <div class="bento-tile <?php echo $tc; ?>">
      <div class="b-icon"><i class="fas fa-tag"></i></div>
      <div class="b-value"><?php echo number_format($cat['qty']); ?></div>
      <div class="b-label"><?php echo htmlspecialchars($cat['category'] ?? 'Unknown'); ?></div>
      <div class="bar-wrap mt2"><div class="bar-fill pop-bar" data-w="<?php echo $cpct; ?>"></div></div>
   </div>
   <?php } ?>
   </div>
   <?php endif; ?>

   <?php endif; ?>
</section>

<?php include 'footer.php'; ?>
<?php if($total_items > 0): ?>
<script>
new Chart(document.getElementById('topItemsChart'), {
   type: 'bar',
   data: {
      labels: <?php echo json_encode($chartLabels); ?>,
      datasets: [
         { label: 'Qty Sold', data: <?php echo json_encode($chartQty); ?>, backgroundColor: '#f2711c', borderRadius: 6, yAxisID: 'y' },
         { label: 'Revenue (₹)', data: <?php echo json_encode($chartRevenue); ?>, backgroundColor: '#5a9216', borderRadius: 6, yAxisID: 'y1' }
      ]
   },
   options: {
      responsive: true,
      plugins: { legend: { position: 'bottom' } },
      scales: {
         y:  { type:'linear', position:'left',  beginAtZero:true, ticks:{ precision:0 } },
         y1: { type:'linear', position:'right', beginAtZero:true, grid:{ drawOnChartArea:false } }
      }
   }
});
new Chart(document.getElementById('categoryChart'), {
   type: 'doughnut',
   data: {
      labels: <?php echo json_encode($catLabels); ?>,
      datasets: [{ data: <?php echo json_encode($catQty); ?>, backgroundColor: ['#f2711c','#5a9216','#3b82f6','#ef4444','#ffb27a','#8b5cf6','#06b6d4','#c2540f'], borderWidth: 0 }]
   },
   options: { responsive: true, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
});
</script>
<?php endif; ?>
</body>
</html>