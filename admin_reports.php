<?php
include 'config.php';
session_start();
if(!isset($_SESSION['admin_id'])){ header('location:admin_login.php'); exit; }

if(isset($_POST['reply_report'])){
   $id     = intval($_POST['report_id']);
   $reply  = mysqli_real_escape_string($conn,$_POST['admin_reply']);
   $status = mysqli_real_escape_string($conn,$_POST['status']);
   mysqli_query($conn,"UPDATE `reports` SET admin_reply='$reply', status='$status' WHERE id='$id'");
   $message[] = 'Reply sent!';
}

$filter = $_GET['filter'] ?? 'all';
$where  = '';
if($filter == 'waiter') $where = "WHERE sender_type='waiter'";
elseif($filter == 'cook') $where = "WHERE sender_type='cook'";

// Only show unreplied in the top count
$unreplied = mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `reports` WHERE admin_reply IS NULL"));
$reports   = mysqli_query($conn,"SELECT * FROM `reports` $where ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Reports - Admin -DineFlow</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php include 'admin_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<section>
   <div class="page-head"><span class="page-kicker"><i class="fas fa-layer-group"></i> Admin</span><h1>Staff Reports</h1></div>

   <div class="bento-grid cols-3">
      <div class="stat-box bc-red">
         <i class="fas fa-flag c-red"></i>
         <h3 class="c-red"><?php echo $unreplied; ?></h3>
         <p>Unreplied Reports</p>
      </div>
      <div class="stat-box">
         <i class="fas fa-list"></i>
         <h3><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT id FROM `reports`")); ?></h3>
         <p>Total Reports</p>
      </div>
   </div>

   <!-- Filter -->
   <div class="flex wrap ai-c g2 mb4">
      <span class="fs3 c-o">Filter:</span>
      <a href="?filter=all"    class="<?php echo $filter=='all'?'btn':'option-btn'; ?> m0"><i class="fas fa-list"></i> All</a>
      <a href="?filter=waiter" class="<?php echo $filter=='waiter'?'btn':'option-btn'; ?> m0"><i class="fas fa-user"></i> Waiter</a>
      <a href="?filter=cook"   class="<?php echo $filter=='cook'?'btn':'option-btn'; ?> m0"><i class="fas fa-fire"></i> Cook</a>
   </div>

   <?php if(mysqli_num_rows($reports) > 0): while($r=mysqli_fetch_assoc($reports)): ?>
   <div class="report-card <?php echo $r['admin_reply'] ? 'is-done' : 'is-open'; ?>">
      <div class="flex wrap ai-s jc-b g2 mb2">
         <div>
            <h4 class="fs4 c-o"><?php echo $r['subject']; ?></h4>
            <p class="mt0 fs2 c-soft">
               <span class="<?php echo $r['sender_type']=='waiter'?'c-o':'c-amber'; ?>">
                  <i class="fas fa-<?php echo $r['sender_type']=='waiter'?'user':'fire'; ?>"></i>
                  <?php echo ucfirst($r['sender_type']); ?>: <?php echo $r['sender_name']; ?>
               </span>
               &nbsp;|&nbsp; <?php echo date('d M Y h:i A',strtotime($r['created_at'])); ?>
            </p>
         </div>
         <span class="item-status status-<?php echo $r['status']=='pending'?'waiting':($r['status']=='working'?'cooking':'complete'); ?>"><?php echo ucfirst($r['status']); ?></span>
      </div>

      <p class="note"><?php echo $r['message']; ?></p>

      <?php if($r['admin_reply']): ?>
      <div class="reply ok mb3">
         <p class="fw6 fs2 c-green"><i class="fas fa-reply"></i> Your Reply:</p>
         <p class="mt1 fs2 c-ink"><?php echo $r['admin_reply']; ?></p>
      </div>
      <?php endif; ?>

      <!-- Reply Form -->
      <button class="option-btn mb2" onclick="toggleForm('reply-<?php echo $r['id']; ?>')">
         <i class="fas fa-reply"></i> <?php echo $r['admin_reply'] ? 'Edit Reply' : 'Reply'; ?>
      </button>
      <div id="reply-<?php echo $r['id']; ?>" class="toggle-box">
         <form method="post">
            <input type="hidden" name="report_id" value="<?php echo $r['id']; ?>">
            <div class="flex wrap ai-e g2 mt2">
               <textarea name="admin_reply" placeholder="Write your reply..." class="f3 mw-in"><?php echo $r['admin_reply']; ?></textarea>
               <div class="f1 mw-in">
                  <label class="block mb1 fs2 c-mute">Update Status</label>
                  <select name="status" class="mb1">
                     <option value="pending"  <?php echo $r['status']=='pending'?'selected':''; ?>>Pending</option>
                     <option value="working"  <?php echo $r['status']=='working'?'selected':''; ?>>Working</option>
                     <option value="complete" <?php echo $r['status']=='complete'?'selected':''; ?>>Complete</option>
                  </select>
                  <button name="reply_report" class="btn m0 w100"><i class="fas fa-paper-plane"></i> Send Reply</button>
               </div>
            </div>
         </form>
      </div>
   </div>
   <?php endwhile; else: ?>
   <div class="empty"><i class="fas fa-inbox"></i> No reports found.</div>
   <?php endif; ?>
</section>

<?php include 'footer.php'; ?>
</body>
</html>
