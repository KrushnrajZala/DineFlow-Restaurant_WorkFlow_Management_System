<?php
include 'config.php';
session_start();
if(!isset($_SESSION['cook_id'])){ header('location:cook_login.php'); exit; }
$cid   = $_SESSION['cook_id'];
$cname = $_SESSION['cook_name'];

if(isset($_POST['submit_report'])){
   $subject = mysqli_real_escape_string($conn,$_POST['subject']);
   $msg     = mysqli_real_escape_string($conn,$_POST['message']);
   mysqli_query($conn,"INSERT INTO `reports`(sender_type,sender_id,sender_name,subject,message) VALUES('cook','$cid','$cname','$subject','$msg')");
   $message[] = 'Report submitted to admin!';
}

$my_reports = mysqli_query($conn,"SELECT * FROM `reports` WHERE sender_type='cook' AND sender_id='$cid' ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Report - Cook -  DineFlow</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include 'cook_header.php'; ?>
<?php if(isset($message)) foreach($message as $msg) echo '<div class="message"><span>'.$msg.'</span><i class="fas fa-times" onclick="this.parentElement.remove()"></i></div>'; ?>

<section>
   <h1 class="title">Report Issue</h1>

   <div class="form-container mb5">
      <h3><i class="fas fa-flag"></i> Submit New Report</h3>
      <form method="post">
         <div class="form-group">
            <label>Your Name (auto)</label>
            <input type="text" value="<?php echo $cname; ?>" readonly class="c-soft">
         </div>
         <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" placeholder="Brief subject of issue" required>
         </div>
         <div class="form-group">
            <label>Message</label>
            <textarea name="message" placeholder="Describe the issue..." required></textarea>
         </div>
         <button name="submit_report" class="btn"><i class="fas fa-paper-plane"></i> Submit Report</button>
      </form>
   </div>

   <h2 class="mb3 fs5 c-o">My Reports</h2>
   <?php if(mysqli_num_rows($my_reports)>0): while($r=mysqli_fetch_assoc($my_reports)): ?>
   <div class="report-card <?php echo $r['admin_reply'] ? 'has-reply' : ''; ?>">
      <div class="flex wrap ai-s jc-b g2 mb2">
         <div>
            <h4 class="fs4 c-o"><?php echo $r['subject']; ?></h4>
            <p class="mt0 fs2 c-soft"><?php echo date('d M Y h:i A',strtotime($r['created_at'])); ?></p>
         </div>
         <span class="item-status status-<?php echo $r['status']=='pending'?'waiting':($r['status']=='working'?'cooking':'complete'); ?>"><?php echo ucfirst($r['status']); ?></span>
      </div>
      <p class="mb2 fs3 c-ink"><?php echo $r['message']; ?></p>
      <?php if($r['admin_reply']): ?>
      <div class="reply">
         <p class="fw6 fs2 c-o"><i class="fas fa-reply"></i> Admin Reply:</p>
         <p class="mt1 fs2 c-ink"><?php echo $r['admin_reply']; ?></p>
      </div>
      <?php else: ?>
      <p class="fs2 c-soft"><i class="fas fa-clock"></i> Waiting for admin reply...</p>
      <?php endif; ?>
   </div>
   <?php endwhile; else: ?>
   <div class="empty"><i class="fas fa-inbox"></i> No reports submitted yet.</div>
   <?php endif; ?>
</section>

<?php include 'footer.php'; ?>
</body>
</html>
