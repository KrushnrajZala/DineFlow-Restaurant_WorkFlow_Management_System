<?php
// notif_bell.php — included in all 3 headers
// Detects role from session, fetches unread notifications for that role

$_bell_role    = '';
$_bell_to_type = [];
if(isset($_SESSION['admin_id'])){
   $_bell_role    = 'admin';
   $_bell_id      = $_SESSION['admin_id'];
   $_bell_name    = $_SESSION['admin_name'];
   $_bell_to_type = ['admin','all'];
   $_bell_notif_page = 'admin_notifications.php';
} elseif(isset($_SESSION['waiter_id'])){
   $_bell_role    = 'waiter';
   $_bell_id      = $_SESSION['waiter_id'];
   $_bell_name    = $_SESSION['waiter_name'];
   $_bell_to_type = ['waiter','all'];
   $_bell_notif_page = 'waiter_notifications.php';
} elseif(isset($_SESSION['cook_id'])){
   $_bell_role    = 'cook';
   $_bell_id      = $_SESSION['cook_id'];
   $_bell_name    = $_SESSION['cook_name'];
   $_bell_to_type = ['cook','all'];
   $_bell_notif_page = 'cook_notifications.php';
}

if($_bell_role != ''){
   $in_list  = "'" . implode("','", $_bell_to_type) . "'";
   $_bell_unread = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `notifications` WHERE to_type IN($in_list) AND is_read=0"))['c'];
   $_bell_recent = mysqli_query($conn,"SELECT * FROM `notifications` WHERE to_type IN($in_list) ORDER BY is_read ASC, created_at DESC LIMIT 8");
}
?>
<?php if($_bell_role != ''): ?>
<div class="bell-wrap" id="bell-wrap">
   <button class="bell-btn" id="bell-btn" onclick="toggleBell()" title="Notifications">
      <i class="fas fa-bell"></i>
      <?php if($_bell_unread > 0): ?>
         <span class="bell-count"><?php echo $_bell_unread > 9 ? '9+' : $_bell_unread; ?></span>
      <?php endif; ?>
   </button>

   <div class="bell-dropdown" id="bell-dropdown">
      <div class="bd-header">
         <span><i class="fas fa-bell"></i> Notifications <?php if($_bell_unread > 0) echo '<span class="pill-red ml1">'.$_bell_unread.'</span>'; ?></span>
         <a href="<?php echo $_bell_notif_page; ?>?mark_read=1">Mark all read</a>
      </div>
      <div class="bd-list">
         <?php
         $icon_map  = ['admin'=>'fas fa-shield-alt','waiter'=>'fas fa-user','cook'=>'fas fa-fire'];
         $label_map = ['admin'=>'Admin','waiter'=>'Waiter','cook'=>'Cook'];
         $has_notif = false;
         if(isset($_bell_recent)){
            while($n = mysqli_fetch_assoc($_bell_recent)){
               $has_notif = true;
               $unread_class = !$n['is_read'] ? 'unread' : '';
               $icon_class   = $n['from_type'];

               // Time ago
               $diff = time() - strtotime($n['created_at']);
               if($diff < 60)       $time_ago = 'Just now';
               elseif($diff < 3600) $time_ago = floor($diff/60).' min ago';
               elseif($diff < 86400)$time_ago = floor($diff/3600).' hr ago';
               else                  $time_ago = date('d M', strtotime($n['created_at']));
         ?>
         <div class="bd-item <?php echo $unread_class; ?>">
            <div class="bd-icon <?php echo $icon_class; ?>">
               <i class="<?php echo $icon_map[$n['from_type']]; ?>"></i>
            </div>
            <div class="bd-body">
               <div class="bd-from">
                  <?php echo htmlspecialchars($n['from_name']); ?>
                  <span class="c-soft">(<?php echo $label_map[$n['from_type']]; ?>)</span>
               </div>
               <div class="bd-msg"><?php echo htmlspecialchars($n['message']); ?></div>
               <div class="bd-time"><i class="fas fa-clock"></i> <?php echo $time_ago; ?></div>
            </div>
         </div>
         <?php
            }
         }
         if(!$has_notif){
            echo '<div class="bd-empty"><i class="fas fa-bell-slash empty-ico"></i>No notifications</div>';
         }
         ?>
      </div>
      <div class="bd-footer">
         <a href="<?php echo $_bell_notif_page; ?>"><i class="fas fa-list"></i> View All Notifications →</a>
      </div>
   </div>
</div>

<?php endif; ?>
