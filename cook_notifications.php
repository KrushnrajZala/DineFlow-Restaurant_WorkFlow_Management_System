<?php
include 'config.php';
session_start();
if(!isset($_SESSION['cook_id'])){ header('location:cook_login.php'); exit; }
$cook_name = $_SESSION['cook_name'];
$cook_id   = $_SESSION['cook_id'];

// Send notification
if(isset($_POST['send_notif'])){
   $msg = mysqli_real_escape_string($conn, trim($_POST['message']));
   $to  = $_POST['to_type'];
   if($msg != ''){
      mysqli_query($conn,"INSERT INTO `notifications`(from_type,from_id,from_name,to_type,message) VALUES('cook','$cook_id','$cook_name','$to','$msg')");
      $message[] = '✅ Notification sent!';
   }
}

// Mark all read
if(isset($_GET['mark_read'])){
   mysqli_query($conn,"UPDATE `notifications` SET is_read=1 WHERE to_type IN('cook','all') AND is_read=0");
   header('location:cook_notifications.php'); exit;
}

// Delete
if(isset($_POST['delete_notif'])){
   $nid = intval($_POST['notif_id']);
   mysqli_query($conn,"DELETE FROM `notifications` WHERE id='$nid'");
}

// Fetch inbox
$notifs = mysqli_query($conn,"SELECT * FROM `notifications` WHERE to_type IN('cook','all') ORDER BY is_read ASC, created_at DESC");
$unread = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as c FROM `notifications` WHERE to_type IN('cook','all') AND is_read=0"))['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Notifications - Cook -DineFlow</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   </head>
<body>
<?php include 'cook_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<section>
   <h1 class="title"><i class="fas fa-bell"></i> Notifications
      <?php if($unread > 0): ?>
         <span class="pill-red ml1"><?php echo $unread; ?> New</span>
      <?php endif; ?>
   </h1>

   <div class="flex wrap g2 mb4">
      <?php if($unread > 0): ?>
         <a href="cook_notifications.php?mark_read=1" class="btn"><i class="fas fa-check-double"></i> Mark All Read</a>
      <?php endif; ?>
      <button class="btn" onclick="toggleForm('send-form')"><i class="fas fa-paper-plane"></i> Send Notification</button>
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
                     <option value="waiter">🧑‍🍽️ All Waiters</option>
                     <option value="admin">🛡️ Admin</option>
                     <option value="all">📢 Everyone</option>
                  </select>
               </div>
               <div class="form-group">
                  <label>Message</label>
                  <input type="text" name="message" required placeholder="Type your message..." maxlength="300"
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

   <!-- Quick Buttons — Cook → Waiter (food ready alerts) -->
   <div class="flex wrap g1 mb4">
      <span class="as-c fw6 fs2 c-mute">Quick Alert Waiters:</span>
      <?php
      $quick = [
         ['to'=>'waiter','msg'=>'🍽️ Food is ready! Please pick up from kitchen.',       'label'=>'Food Ready!'],
         ['to'=>'waiter','msg'=>'⚡ Parcel order is ready for pickup!',                  'label'=>'Parcel Ready!'],
         ['to'=>'waiter','msg'=>'📢 Please pick up the order from kitchen immediately!', 'label'=>'Urgent Pickup!'],
         ['to'=>'admin', 'msg'=>'⚠️ Kitchen needs attention, please check!',             'label'=>'Call Admin'],
      ];
      foreach($quick as $q){
      ?>
      <form method="post" class="inline">
         <input type="hidden" name="to_type" value="<?php echo $q['to']; ?>">
         <input type="hidden" name="message" value="<?php echo htmlspecialchars($q['msg']); ?>">
         <button type="submit" name="send_notif" class="option-btn mt0 fs2"><?php echo $q['label']; ?></button>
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
      $icon_map = ['admin'=>'fas fa-shield-alt','waiter'=>'fas fa-user','cook'=>'fas fa-fire'];
   ?>
   <div class="notif-card <?php echo $unread_class; ?>">
      <?php if(!$n['is_read']): ?><div class="unread-dot"></div><?php endif; ?>
      <div class="notif-icon <?php echo $n['from_type']; ?>"><i class="<?php echo $icon_map[$n['from_type']]; ?>"></i></div>
      <div class="notif-body f1">
         <div class="from"><?php echo htmlspecialchars($n['from_name']); ?> <span class="c-soft">(<?php echo ucfirst($n['from_type']); ?>)</span></div>
         <div class="msg"><?php echo htmlspecialchars($n['message']); ?></div>
         <div class="time"><i class="fas fa-clock"></i> <?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?></div>
      </div>
      <form method="post">
         <input type="hidden" name="notif_id" value="<?php echo $n['id']; ?>">
         <button type="submit" name="delete_notif" class="fs3 c-soft"><i class="fas fa-trash-alt"></i></button>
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
setTimeout(function(){ location.reload(); }, 30000);
</script>
</body>
</html>
