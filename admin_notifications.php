<?php
include 'config.php';
session_start();
if(!isset($_SESSION['admin_id'])){ header('location:admin_login.php'); exit; }
$admin_name = $_SESSION['admin_name'];
$admin_id   = $_SESSION['admin_id'];

// Send notification
if(isset($_POST['send_notif'])){
   $msg    = mysqli_real_escape_string($conn, trim($_POST['message']));
   $to     = $_POST['to_type']; // 'cook', 'waiter', 'all'
   if($msg != ''){
      mysqli_query($conn,"INSERT INTO `notifications`(from_type,from_id,from_name,to_type,message) VALUES('admin','$admin_id','$admin_name','$to','$msg')");
      $message[] = '✅ Notification sent!';
   }
}

// Mark all read for admin
if(isset($_GET['mark_read'])){
   mysqli_query($conn,"UPDATE `notifications` SET is_read=1 WHERE to_type IN('admin','all') AND is_read=0");
   header('location:admin_notifications.php'); exit;
}

// Delete notification
if(isset($_POST['delete_notif'])){
   $nid = intval($_POST['notif_id']);
   mysqli_query($conn,"DELETE FROM `notifications` WHERE id='$nid'");
   $message[] = '🗑️ Notification deleted.';
}

// Fetch notifications for admin (sent to admin or all)
$notifs = mysqli_query($conn,"SELECT * FROM `notifications` WHERE to_type IN('admin','all') ORDER BY is_read ASC, created_at DESC");
$unread = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `notifications` WHERE to_type IN('admin','all') AND is_read=0"))['c'];

// Fetch sent by admin
$sent = mysqli_query($conn,"SELECT * FROM `notifications` WHERE from_type='admin' AND from_id='$admin_id' ORDER BY created_at DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Notifications - Admin - DineFlow</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   </head>
<body>
<?php include 'admin_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<section>
   <h1 class="title"><i class="fas fa-bell"></i> Notifications
      <?php if($unread > 0): ?>
         <span class="pill-red ml1"><?php echo $unread; ?> New</span>
      <?php endif; ?>
   </h1>

   <div class="stats-container cols-2">
      <div class="stat-box">
         <i class="fas fa-bell"></i>
         <h3><?php echo $unread; ?></h3>
         <p>Unread Notifications</p>
      </div>
      <div class="flex wrap ai-c g2">
         <?php if($unread > 0): ?>
            <a href="admin_notifications.php?mark_read=1" class="btn mt0"><i class="fas fa-check-double"></i> Mark All Read</a>
         <?php endif; ?>
         <button class="btn mt0" onclick="toggleForm('send-form')"><i class="fas fa-paper-plane"></i> Send Notification</button>
      </div>
   </div>

   <!-- Send Form -->
   <div id="send-form" class="toggle-box mb4">
      <div class="form-container">
         <h3><i class="fas fa-paper-plane"></i> Send Notification</h3>
         <form method="post" class="mt3">
            <div class="g-12">
               <div class="form-group">
                  <label>Send To</label>
                  <select name="to_type">
                     <option value="cook">👨‍🍳 Cook</option>
                     <option value="waiter">🧑‍🍽️ All Waiters</option>
                     <option value="all">📢 Everyone</option>
                  </select>
               </div>
               <div class="form-group">
                  <label>Message</label>
                  <input type="text" name="message" required placeholder="Type your message here..." maxlength="300"
                    >
               </div>
            </div>
            <div class="flex g2 mt2">
               <button type="submit" name="send_notif" class="btn"><i class="fas fa-paper-plane"></i> Send</button>
               <button type="button" class="option-btn" onclick="toggleForm('send-form')"><i class="fas fa-times"></i> Cancel</button>
            </div>
         </form>
      </div>
   </div>

   <!-- Quick message buttons -->
   <div class="flex wrap g1 mb4">
      <span class="as-c fw6 fs2 c-mute">Quick Send:</span>
      <?php
      $quick = [
         ['to'=>'cook',   'msg'=>'⚠️ Please speed up the orders!',                        'label'=>'Speed Up Cook'],
         ['to'=>'cook',   'msg'=>'🍽️ Table order is waiting too long, please prioritise!', 'label'=>'Order Reminder'],
         ['to'=>'cook',   'msg'=>'📦 Parcel order is urgent, please prepare immediately!', 'label'=>'Urgent Parcel'],
         ['to'=>'cook',   'msg'=>'🔥 Please start cooking for Table — customer is waiting!','label'=>'Start Cooking'],
         ['to'=>'cook',   'msg'=>'🧂 Please check food quality before serving!',           'label'=>'Quality Check'],
         ['to'=>'waiter', 'msg'=>'📢 Please check your pending orders!',                   'label'=>'Alert Waiters'],
         ['to'=>'waiter', 'msg'=>'🍽️ Food is ready in kitchen, please pick up!',          'label'=>'Pick Up Food'],
         ['to'=>'all',    'msg'=>'✅ All orders cleared. Good job team!',                  'label'=>'All Clear'],
      ];
      foreach($quick as $q){
      ?>
      <form method="post" class="inline">
         <input type="hidden" name="to_type" value="<?php echo $q['to']; ?>">
         <input type="hidden" name="message" value="<?php echo htmlspecialchars($q['msg']); ?>">
         <button type="submit" name="send_notif" class="option-btn mt0 fs2">
            <?php echo $q['label']; ?>
         </button>
      </form>
      <?php } ?>
   </div>

   <!-- Inbox -->
   <h2 class="sec-heading"><i class="fas fa-inbox"></i> Inbox</h2>
   <div class="flex col">
   <?php
   $has = false;
   while($n = mysqli_fetch_assoc($notifs)){
      $has = true;
      $unread_class = !$n['is_read'] ? 'unread' : '';
      $icon_class   = $n['from_type'];
      $icon_map     = ['admin'=>'fas fa-shield-alt','waiter'=>'fas fa-user','cook'=>'fas fa-fire'];
      $label_map    = ['admin'=>'Admin','waiter'=>'Waiter','cook'=>'Cook'];
   ?>
   <div class="notif-card <?php echo $unread_class; ?>">
      <?php if(!$n['is_read']): ?><div class="unread-dot"></div><?php endif; ?>
      <div class="notif-icon <?php echo $icon_class; ?>"><i class="<?php echo $icon_map[$n['from_type']]; ?>"></i></div>
      <div class="notif-body">
         <div class="from"><?php echo htmlspecialchars($n['from_name']); ?> <span class="c-soft">(<?php echo ucfirst($n['from_type']); ?>)</span>
            <span class="ml1 fw5 fs1 c-mute">→ To: <?php echo ucfirst($n['to_type']); ?></span>
         </div>
         <div class="msg"><?php echo htmlspecialchars($n['message']); ?></div>
         <div class="time"><i class="fas fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?></div>
      </div>
      <form method="post" class="inline">
         <input type="hidden" name="notif_id" value="<?php echo $n['id']; ?>">
         <button type="submit" name="delete_notif" title="Delete" class="fs3 c-soft">
            <i class="fas fa-trash-alt"></i>
         </button>
      </form>
   </div>
   <?php } ?>
   <?php if(!$has): ?>
      <div class="tc c-soft fs3 pad4"><i class="fas fa-bell-slash empty-ico"></i>No notifications yet.</div>
   <?php endif; ?>
   </div>
</section>

<?php include 'footer.php'; ?>
<script>
// Auto-refresh every 30 seconds
setTimeout(function(){ location.reload(); }, 30000);
</script>
</body>
</html>
